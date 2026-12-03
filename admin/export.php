<?php
/** Export CSV des commandes (compatible Excel, séparateur point-virgule). */
require_once __DIR__ . '/_bootstrap.php';

use App\Models\Order;
use App\Services\Logger;

$admin = current_admin();
$type = (string) ($_GET['type'] ?? 'commandes');

if ($type !== 'commandes') {
    http_response_code(404);
    exit('Export inconnu.');
}

$filters = [
    'status' => (string) ($_GET['statut'] ?? ''),
    'payment_status' => (string) ($_GET['paiement'] ?? ''),
    'q' => trim((string) ($_GET['q'] ?? '')),
    'from' => (string) ($_GET['du'] ?? ''),
    'to' => (string) ($_GET['au'] ?? ''),
    'page' => 1,
    'per_page' => 5000,
];
$result = Order::adminList($filters);

$filename = 'zenabe-commandes-' . date('Y-m-d-His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8 pour Excel
fputcsv($out, ['Numéro', 'Date', 'Client', 'Téléphone', 'E-mail', 'Ville', 'Quartier', 'Adresse',
    'Sous-total', 'Remise', 'Livraison', 'Total', 'Mode de paiement', 'Statut paiement',
    'Statut commande', 'Livraison'], ';');

foreach ($result['items'] as $order) {
    fputcsv($out, [
        $order['order_number'], $order['created_at'], $order['customer_name'], $order['phone'],
        $order['email'], $order['city'], $order['quartier'], $order['address'],
        number_format((float) $order['subtotal'], 2, ',', ''),
        number_format((float) $order['discount_amount'], 2, ',', ''),
        number_format((float) $order['delivery_fee'], 2, ',', ''),
        number_format((float) $order['total_amount'], 2, ',', ''),
        payment_method_label($order['payment_method']),
        payment_status_label($order['payment_status']),
        order_status_label($order['status']),
        delivery_status_label($order['delivery_status'] ?? 'pending'),
    ], ';');
}
fclose($out);

Logger::admin('orders.export', 'order', null, count($result['items']) . ' commandes exportées');
