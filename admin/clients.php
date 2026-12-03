<?php
/** Liste des clients, historique et coordonnées. */
require_once __DIR__ . '/_bootstrap.php';

use App\Models\Order;
use App\Services\Database;

$admin = current_admin();
$q = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(c.first_name LIKE ? OR c.last_name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$total = (int) Database::value("SELECT COUNT(*) FROM customers c {$whereSql}", $params);
$customers = Database::fetchAll(
    "SELECT c.*,
            (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS orders_count,
            (SELECT COALESCE(SUM(o.total_amount),0) FROM orders o WHERE o.customer_id = c.id AND o.status <> 'cancelled') AS spent
     FROM customers c {$whereSql}
     ORDER BY c.created_at DESC LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage),
    $params
);

$detail = null;
$detailOrders = [];
$detailId = (int) ($_GET['id'] ?? 0);
if ($detailId) {
    $detail = Database::fetch('SELECT * FROM customers WHERE id = ?', [$detailId]);
    if ($detail) {
        $detailOrders = Order::forCustomer($detailId);
    }
}

admin_page('admin/customers', [
    'customers' => $customers, 'total' => $total, 'page' => $page, 'perPage' => $perPage, 'q' => $q,
    'detail' => $detail, 'detailOrders' => $detailOrders,
], ['title' => 'Clients', 'active' => 'clients']);
