<?php
/** Détail d'une commande : articles, paiement, livraison, statuts. */
require_once __DIR__ . '/_bootstrap.php';

use App\Models\Order;
use App\Services\Database;
use App\Services\DeliveryService;
use App\Services\OrderService;
use App\Services\PaymentService;

$admin = current_admin();
$id = (int) ($_GET['id'] ?? 0);
$order = $id ? Order::find($id) : null;

if (!$order) {
    flash('error', 'Commande introuvable.');
    redirect('admin/commandes.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action');
    try {
        switch ($action) {
            case 'status':
                OrderService::updateStatus($id, (string) post('status'), (int) $admin['id'], post('note') ?: null);
                flash('success', 'Statut mis à jour.');
                break;

            case 'payment_confirm':
                PaymentService::confirm((int) post('payment_id'), (int) $admin['id'], post('note') ?: null);
                flash('success', 'Paiement confirmé. Le client a été notifié.');
                break;

            case 'payment_reject':
                PaymentService::reject((int) post('payment_id'), (int) $admin['id'], (string) post('reason', 'Référence non retrouvée'));
                flash('success', 'Paiement rejeté. Le client a été notifié.');
                break;

            case 'delivery':
                DeliveryService::assignCourier($id, (string) post('courier_name'), (string) post('courier_phone'),
                    post('tracking_note') ?: null, post('estimated_date') ?: null);
                Database::insert('order_status_history', [
                    'order_id' => $id, 'status' => $order['status'],
                    'note' => 'Livreur assigné : ' . post('courier_name'), 'admin_id' => (int) $admin['id'],
                ]);
                flash('success', 'Livraison mise à jour.');
                break;

            case 'delivery_status':
                DeliveryService::updateStatus($id, (string) post('delivery_status'), post('tracking_note') ?: null);
                flash('success', 'Statut de livraison mis à jour.');
                break;
        }
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect('admin/commande.php?id=' . $id);
}

admin_page('admin/order_detail', [
    'order'    => $order,
    'items'    => Order::items($id),
    'history'  => Order::history($id),
    'payment'  => PaymentService::forOrder($id),
    'delivery' => DeliveryService::forOrder($id),
    'zone'     => $order['delivery_zone_id'] ? DeliveryService::zone((int) $order['delivery_zone_id']) : null,
    'customer' => $order['customer_id'] ? Database::fetch('SELECT * FROM customers WHERE id = ?', [(int) $order['customer_id']]) : null,
], ['title' => 'Commande ' . $order['order_number'], 'active' => 'commandes']);
