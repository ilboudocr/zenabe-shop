<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Indicateurs de gestion.
 *
 * ATTENTION : le chiffre d'affaires n'est PAS un bénéfice.
 * Aucun calcul de marge n'est effectué sans connaître les coûts d'achat.
 */
final class Stats
{
    public static function dashboard(): array
    {
        $revenue = (float) Database::value(
            "SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status <> 'cancelled'"
        );
        $collected = (float) Database::value(
            "SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE payment_status = 'paid' AND status <> 'cancelled'"
        );
        $pendingPayment = (float) Database::value(
            "SELECT COALESCE(SUM(total_amount),0) FROM orders
             WHERE payment_status IN ('unpaid','pending') AND status <> 'cancelled'"
        );
        $deliveryFees = (float) Database::value(
            "SELECT COALESCE(SUM(delivery_fee),0) FROM orders WHERE status <> 'cancelled'"
        );

        return [
            'revenue'          => $revenue,
            'collected'        => $collected,
            'pending_payment'  => $pendingPayment,
            'delivery_fees'    => $deliveryFees,
            'orders_total'     => (int) Database::value('SELECT COUNT(*) FROM orders'),
            'orders_pending'   => (int) Database::value("SELECT COUNT(*) FROM orders WHERE status = 'pending'"),
            'orders_confirmed' => (int) Database::value("SELECT COUNT(*) FROM orders WHERE status IN ('confirmed','preparing','shipped','out_for_delivery')"),
            'orders_delivered' => (int) Database::value("SELECT COUNT(*) FROM orders WHERE status = 'delivered'"),
            'orders_cancelled' => (int) Database::value("SELECT COUNT(*) FROM orders WHERE status = 'cancelled'"),
            'products_active'  => (int) Database::value('SELECT COUNT(*) FROM products WHERE is_active = 1 AND archived_at IS NULL'),
            'products_out'     => (int) Database::value('SELECT COUNT(*) FROM products WHERE archived_at IS NULL AND stock_quantity <= 0'),
            'products_low'     => (int) Database::value('SELECT COUNT(*) FROM products WHERE archived_at IS NULL AND stock_quantity > 0 AND stock_quantity <= low_stock_threshold'),
            'customers'        => (int) Database::value('SELECT COUNT(*) FROM customers'),
            'payments_awaiting'=> (int) Database::value("SELECT COUNT(*) FROM payments WHERE status = 'awaiting_confirmation'"),
            'today_revenue'    => (float) Database::value("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE DATE(created_at) = CURDATE() AND status <> 'cancelled'"),
            'month_revenue'    => (float) Database::value("SELECT COALESCE(SUM(total_amount),0) FROM orders
                                    WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())
                                      AND status <> 'cancelled'"),
        ];
    }

    /** Ventes quotidiennes sur N jours (pour le graphique). */
    public static function salesByDay(int $days = 14): array
    {
        $rows = Database::fetchAll(
            "SELECT DATE(created_at) AS day, COUNT(*) AS orders, COALESCE(SUM(total_amount),0) AS total
             FROM orders
             WHERE status <> 'cancelled' AND created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
             GROUP BY DATE(created_at) ORDER BY day ASC",
            [$days]
        );
        $map = [];
        foreach ($rows as $row) {
            $map[$row['day']] = $row;
        }

        $out = [];
        for ($i = $days; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $out[] = [
                'day'    => $day,
                'label'  => date('d/m', strtotime($day)),
                'orders' => (int) ($map[$day]['orders'] ?? 0),
                'total'  => (float) ($map[$day]['total'] ?? 0),
            ];
        }
        return $out;
    }

    /** Répartition par mois sur une année. */
    public static function salesByMonth(int $year): array
    {
        $rows = Database::fetchAll(
            "SELECT MONTH(created_at) AS month, COUNT(*) AS orders, COALESCE(SUM(total_amount),0) AS total
             FROM orders WHERE YEAR(created_at) = ? AND status <> 'cancelled'
             GROUP BY MONTH(created_at) ORDER BY month ASC",
            [$year]
        );
        $map = array_column($rows, null, 'month');
        $months = ['', 'Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Juin', 'Juil', 'Août', 'Sep', 'Oct', 'Nov', 'Déc'];
        $out = [];
        for ($m = 1; $m <= 12; $m++) {
            $out[] = [
                'label'  => $months[$m],
                'orders' => (int) ($map[$m]['orders'] ?? 0),
                'total'  => (float) ($map[$m]['total'] ?? 0),
            ];
        }
        return $out;
    }

    /** Bilan financier sur une période. */
    public static function financeSummary(string $from, string $to): array
    {
        $params = [$from . ' 00:00:00', $to . ' 23:59:59'];
        return [
            'orders'          => (int) Database::value('SELECT COUNT(*) FROM orders WHERE created_at BETWEEN ? AND ?', $params),
            'revenue'         => (float) Database::value("SELECT COALESCE(SUM(total_amount),0) FROM orders
                                    WHERE created_at BETWEEN ? AND ? AND status <> 'cancelled'", $params),
            'collected'       => (float) Database::value("SELECT COALESCE(SUM(total_amount),0) FROM orders
                                    WHERE created_at BETWEEN ? AND ? AND payment_status = 'paid' AND status <> 'cancelled'", $params),
            'pending'         => (float) Database::value("SELECT COALESCE(SUM(total_amount),0) FROM orders
                                    WHERE created_at BETWEEN ? AND ? AND payment_status IN ('unpaid','pending') AND status <> 'cancelled'", $params),
            'delivery_fees'   => (float) Database::value("SELECT COALESCE(SUM(delivery_fee),0) FROM orders
                                    WHERE created_at BETWEEN ? AND ? AND status <> 'cancelled'", $params),
            'discounts'       => (float) Database::value("SELECT COALESCE(SUM(discount_amount),0) FROM orders
                                    WHERE created_at BETWEEN ? AND ? AND status <> 'cancelled'", $params),
            'paid_orders'     => (int) Database::value("SELECT COUNT(*) FROM orders WHERE created_at BETWEEN ? AND ? AND payment_status = 'paid'", $params),
            'unpaid_orders'   => (int) Database::value("SELECT COUNT(*) FROM orders WHERE created_at BETWEEN ? AND ? AND payment_status <> 'paid'", $params),
        ];
    }

    /** Produits les plus vendus. */
    public static function topProducts(int $limit = 8): array
    {
        return Database::fetchAll(
            "SELECT oi.product_name, oi.product_reference, SUM(oi.quantity) AS qty, SUM(oi.line_total) AS total
             FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE o.status <> 'cancelled'
             GROUP BY oi.product_name, oi.product_reference
             ORDER BY qty DESC LIMIT " . (int) $limit
        );
    }
}
