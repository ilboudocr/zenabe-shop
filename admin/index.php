<?php
/** Tableau de bord de l'administration. */
require_once __DIR__ . '/_bootstrap.php';

use App\Models\Order;
use App\Services\Database;
use App\Services\Stats;
use App\Services\StockService;

$admin = current_admin();
$stats = Stats::dashboard();
$sales = Stats::salesByDay(14);
$lastOrders = Database::fetchAll(
    'SELECT * FROM orders ORDER BY created_at DESC LIMIT 8'
);
$lowStock = StockService::lowStock();
$chartLabels = array_column($sales, 'label');
$chartValues = array_column($sales, 'total');

admin_page('admin/dashboard', [
    'stats' => $stats, 'sales' => $sales, 'lastOrders' => $lastOrders, 'lowStock' => $lowStock,
    'chartLabels' => $chartLabels, 'chartValues' => $chartValues,
], ['title' => 'Tableau de bord', 'active' => 'dashboard']);
