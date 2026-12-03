<?php
/** Liste des commandes + changement rapide de statut + export. */
require_once __DIR__ . '/_bootstrap.php';

use App\Models\Order;
use App\Services\OrderService;

$admin = current_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $orderId = (int) post('order_id');
    $status = (string) post('status');
    try {
        OrderService::updateStatus($orderId, $status, (int) $admin['id'], 'Mise à jour depuis la liste des commandes');
        flash('success', 'Statut de la commande mis à jour.');
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect('admin/commandes.php?' . http_build_query(array_intersect_key($_GET, array_flip(['statut', 'paiement', 'q', 'du', 'au', 'page']))));
}

$filters = [
    'status'         => (string) ($_GET['statut'] ?? ''),
    'payment_status' => (string) ($_GET['paiement'] ?? ''),
    'q'              => trim((string) ($_GET['q'] ?? '')),
    'from'           => (string) ($_GET['du'] ?? ''),
    'to'             => (string) ($_GET['au'] ?? ''),
    'page'           => max(1, (int) ($_GET['page'] ?? 1)),
    'per_page'       => 20,
];

$result = Order::adminList($filters);

admin_page('admin/orders', ['result' => $result, 'filters' => $filters], ['title' => 'Commandes', 'active' => 'commandes']);
