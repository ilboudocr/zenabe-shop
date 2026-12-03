<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

final class Order
{
    public const STATUSES = ['pending', 'confirmed', 'preparing', 'shipped', 'out_for_delivery', 'delivered', 'cancelled'];
    public const PAYMENT_METHODS = ['cod', 'orange_money', 'moov_money'];

    public static function findByNumber(string $number): ?array
    {
        return Database::fetch('SELECT * FROM orders WHERE order_number = ?', [$number]);
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM orders WHERE id = ?', [$id]);
    }

    public static function items(int $orderId): array
    {
        return Database::fetchAll('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC', [$orderId]);
    }

    public static function history(int $orderId): array
    {
        return Database::fetchAll(
            'SELECT h.*, a.full_name AS admin_name FROM order_status_history h
             LEFT JOIN admins a ON a.id = h.admin_id
             WHERE h.order_id = ? ORDER BY h.created_at ASC, h.id ASC',
            [$orderId]
        );
    }

    public static function forCustomer(int $customerId): array
    {
        return Database::fetchAll(
            'SELECT o.*, d.status AS delivery_status FROM orders o
             LEFT JOIN deliveries d ON d.order_id = o.id
             WHERE o.customer_id = ? ORDER BY o.created_at DESC',
            [$customerId]
        );
    }

    /** Commande retrouvée par numéro + téléphone (suivi sans compte). */
    public static function track(string $number, string $phone): ?array
    {
        $digits = preg_replace('/\D+/', '', $phone);
        return Database::fetch(
            'SELECT * FROM orders WHERE order_number = ? AND REPLACE(REPLACE(phone, " ", ""), "+", "") LIKE ?',
            [strtoupper(trim($number)), '%' . $digits]
        );
    }

    public static function generateNumber(): string
    {
        do {
            $number = 'ZS-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        } while (Database::value('SELECT id FROM orders WHERE order_number = ?', [$number]));
        return $number;
    }

    /** Liste paginée pour l'administration. */
    public static function adminList(array $filters = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = 'o.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['payment_status'])) {
            $where[] = 'o.payment_status = ?';
            $params[] = $filters['payment_status'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(o.order_number LIKE ? OR o.customer_name LIKE ? OR o.phone LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like);
        }
        if (!empty($filters['from'])) {
            $where[] = 'o.created_at >= ?';
            $params[] = $filters['from'] . ' 00:00:00';
        }
        if (!empty($filters['to'])) {
            $where[] = 'o.created_at <= ?';
            $params[] = $filters['to'] . ' 23:59:59';
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $perPage = max(1, (int) ($filters['per_page'] ?? 20));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $offset = ($page - 1) * $perPage;

        $total = (int) Database::value("SELECT COUNT(*) FROM orders o {$whereSql}", $params);
        $items = Database::fetchAll(
            "SELECT o.*, d.status AS delivery_status FROM orders o
             LEFT JOIN deliveries d ON d.order_id = o.id
             {$whereSql}
             ORDER BY o.created_at DESC LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage,
            'last_page' => max(1, (int) ceil($total / $perPage))];
    }
}
