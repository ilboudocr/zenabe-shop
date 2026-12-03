<?php
/** Vérification et validation des paiements Mobile Money. */
require_once __DIR__ . '/_bootstrap.php';

use App\Models\Order;
use App\Services\PaymentService;

$admin = current_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $paymentId = (int) post('payment_id');
    try {
        if (post('action') === 'confirm') {
            PaymentService::confirm($paymentId, (int) $admin['id'], post('note') ?: null);
            flash('success', 'Paiement confirmé.');
        } else {
            PaymentService::reject($paymentId, (int) $admin['id'], (string) post('reason', 'Référence non retrouvée'));
            flash('success', 'Paiement rejeté.');
        }
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect('admin/paiements.php');
}

$status = (string) ($_GET['statut'] ?? 'awaiting_confirmation');
$allowed = ['awaiting_confirmation', 'pending', 'confirmed', 'rejected', 'all'];
if (!in_array($status, $allowed, true)) {
    $status = 'awaiting_confirmation';
}

$sql = "SELECT pay.*, o.order_number, o.customer_name, o.phone, o.payment_method, o.total_amount, o.status AS order_status
        FROM payments pay JOIN orders o ON o.id = pay.order_id";
$params = [];
if ($status !== 'all') {
    $sql .= ' WHERE pay.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY pay.created_at DESC LIMIT 200';

admin_page('admin/payments', [
    'payments' => \App\Services\Database::fetchAll($sql, $params),
    'status' => $status,
    'awaiting' => (int) \App\Services\Database::value("SELECT COUNT(*) FROM payments WHERE status = 'awaiting_confirmation'"),
], ['title' => 'Paiements', 'active' => 'paiements']);
