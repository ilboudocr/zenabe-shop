<?php
/** Rapports : ventes, encaissements, produits les plus vendus, méthodes de paiement. */
require_once __DIR__ . '/_bootstrap.php';

use App\Services\Database;
use App\Services\Stats;

$admin = current_admin();

$from = (string) ($_GET['du'] ?? date('Y-m-01'));
$to = (string) ($_GET['au'] ?? date('Y-m-d'));
$year = (int) ($_GET['annee'] ?? date('Y'));

foreach (['from' => $from, 'to' => $to] as $key => $date) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $date = date('Y-m-d');
    }
}
if ($from > $to) {
    [$from, $to] = [$to, $from];
}

$finance = Stats::financeSummary($from, $to);

$dailyRows = Database::fetchAll(
    "SELECT DATE(created_at) AS day, COUNT(*) AS orders, COALESCE(SUM(total_amount),0) AS total
     FROM orders WHERE status <> 'cancelled' AND created_at BETWEEN ? AND ?
     GROUP BY DATE(created_at) ORDER BY day ASC",
    [$from . ' 00:00:00', $to . ' 23:59:59']
);

$methods = Database::fetchAll(
    "SELECT payment_method, COUNT(*) AS orders, COALESCE(SUM(total_amount),0) AS total
     FROM orders WHERE status <> 'cancelled' AND created_at BETWEEN ? AND ?
     GROUP BY payment_method",
    [$from . ' 00:00:00', $to . ' 23:59:59']
);

$statuses = Database::fetchAll(
    "SELECT status, COUNT(*) AS total FROM orders WHERE created_at BETWEEN ? AND ? GROUP BY status",
    [$from . ' 00:00:00', $to . ' 23:59:59']
);

admin_page('admin/stats', [
    'finance' => $finance,
    'from' => $from,
    'to' => $to,
    'year' => $year,
    'daily' => $dailyRows,
    'monthly' => Stats::salesByMonth($year),
    'topProducts' => Stats::topProducts(10),
    'methods' => $methods,
    'statuses' => $statuses,
], ['title' => 'Statistiques', 'active' => 'statistiques']);
