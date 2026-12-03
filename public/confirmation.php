<?php
/** Confirmation de commande + déclaration de paiement Mobile Money. */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Models\Order;
use App\Services\DeliveryService;
use App\Services\PaymentService;

$number = strtoupper(trim((string) ($_GET['numero'] ?? '')));
$order = $number !== '' ? Order::findByNumber($number) : null;

// Accès : soit la commande vient d'être passée (session), soit le numéro de téléphone est fourni.
$sessionOrder = $_SESSION['last_order'] ?? null;
$canView = $order && ($sessionOrder === $order['order_number']
    || (isset($_GET['tel']) && preg_replace('/\D+/', '', (string) $_GET['tel']) === preg_replace('/\D+/', '', (string) $order['phone'])));

if (!$order || !$canView) {
    error_page(404, 'Commande introuvable',
        'Nous ne trouvons pas cette commande. Utilisez la page « Suivre ma commande » avec votre numéro de téléphone.');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'declarer') {
    csrf_check();
    try {
        $result = PaymentService::declareReference($order['order_number'], post('payer_phone'), post('reference'), post('note'));
        flash('success', $result['message']);
    } catch (Throwable $e) {
        flash('error', $e->getMessage());
    }
    redirect('confirmation.php?numero=' . urlencode($order['order_number']));
}

$payment = PaymentService::forOrder((int) $order['id']);
$delivery = DeliveryService::forOrder((int) $order['id']);
$items = Order::items((int) $order['id']);

page('shop/confirmation', [
    'order'      => $order,
    'items'      => $items,
    'payment'    => $payment,
    'delivery'   => $delivery,
    'canDeclare' => $order['payment_method'] !== 'cod' && $order['payment_status'] !== 'paid',
], [
    'title'       => 'Commande ' . $order['order_number'] . ' — ' . setting('shop_name', 'ZENABE SHOP'),
    'description' => 'Confirmation de votre commande.',
    'body_class'  => 'page-confirmation',
]);
