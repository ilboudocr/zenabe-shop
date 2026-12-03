<?php
/** Suivi de commande sans compte : numéro de commande + téléphone. */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Models\Order;
use App\Services\DeliveryService;
use App\Services\PaymentService;

$errors = [];
$order = null;
$items = [];
$payment = null;
$delivery = null;
$history = [];

$number = trim((string) ($_GET['numero'] ?? ''));
$phone = trim((string) ($_GET['tel'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $number = post('numero');
    $phone = post('tel');
}

if ($number !== '' && $phone !== '') {
    $order = Order::track($number, $phone);
    if (!$order) {
        $errors['global'] = 'Aucune commande ne correspond à ce numéro et ce téléphone.';
    } else {
        $items = Order::items((int) $order['id']);
        $payment = PaymentService::forOrder((int) $order['id']);
        $delivery = DeliveryService::forOrder((int) $order['id']);
        $history = Order::history((int) $order['id']);
    }
}

page('shop/track', [
    'order' => $order, 'items' => $items, 'payment' => $payment,
    'delivery' => $delivery, 'history' => $history,
    'errors' => $errors, 'number' => $number, 'phone' => $phone,
], [
    'title'       => 'Suivre ma commande — ' . setting('shop_name', 'ZENABE SHOP'),
    'description' => 'Consultez l\'état de votre commande avec votre numéro de commande.',
    'body_class'  => 'page-track',
]);
