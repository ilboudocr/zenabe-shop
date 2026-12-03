<?php
/** Facture imprimable (HTML optimisé impression / PDF via navigateur). */
require_once __DIR__ . '/_bootstrap.php';

use App\Models\Order;
use App\Services\DeliveryService;
use App\Services\PaymentService;

$admin = current_admin();
$id = (int) ($_GET['id'] ?? 0);
$order = $id ? Order::find($id) : null;

if (!$order) {
    http_response_code(404);
    exit('Commande introuvable.');
}

$items = Order::items($id);
$payment = PaymentService::forOrder($id);
$zone = $order['delivery_zone_id'] ? DeliveryService::zone((int) $order['delivery_zone_id']) : null;
$shop = [
    'name' => setting('shop_name', 'ZENABE SHOP'),
    'address' => setting('shop_address', 'Ouagadougou, Burkina Faso'),
    'phone' => setting('phone', ''),
    'email' => setting('email', ''),
    'ifu' => setting('ifu', ''),
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Facture <?= e($order['order_number']) ?></title>
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
    <style>
        body { background: #fff; padding: 30px; }
        .invoice { max-width: 820px; margin: 0 auto; }
        .invoice__head { display: flex; justify-content: space-between; gap: 20px; border-bottom: 2px solid #511F32; padding-bottom: 16px; margin-bottom: 22px; }
        .invoice__brand strong { font-family: var(--font-display); font-size: 1.5rem; letter-spacing: .1em; color: #511F32; display: block; }
        .invoice__meta { text-align: right; font-size: .85rem; }
        .invoice__grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 22px; font-size: .88rem; }
        .invoice table { width: 100%; border-collapse: collapse; font-size: .88rem; }
        .invoice th { background: #F7F0E7; text-align: left; padding: 9px; border-bottom: 1px solid #E3D8CA; }
        .invoice td { padding: 9px; border-bottom: 1px solid #EFE7DC; }
        .totals { margin-left: auto; width: min(100%, 320px); margin-top: 16px; font-size: .9rem; }
        .totals div { display: flex; justify-content: space-between; padding: 5px 0; }
        .totals .grand { border-top: 2px solid #511F32; font-weight: 700; color: #511F32; font-size: 1.05rem; margin-top: 6px; padding-top: 8px; }
        .invoice__foot { margin-top: 34px; font-size: .74rem; color: #7A6E71; border-top: 1px solid #E3D8CA; padding-top: 12px; text-align: center; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body class="admin-body">
<div class="invoice">
    <div class="no-print" style="text-align:right;margin-bottom:16px">
        <button class="btn btn--primary btn--sm" onclick="window.print()">Imprimer / Enregistrer en PDF</button>
    </div>

    <div class="invoice__head">
        <div class="invoice__brand">
            <strong><?= e($shop['name']) ?></strong>
            <span class="small"><?= e(setting('shop_slogan', '')) ?></span>
            <div class="small" style="margin-top:8px">
                <?= e($shop['address']) ?><br>
                <?= $shop['phone'] ? 'Tél. ' . e($shop['phone']) . '<br>' : '' ?>
                <?= $shop['email'] ? e($shop['email']) . '<br>' : '' ?>
                <?= $shop['ifu'] ? 'IFU : ' . e($shop['ifu']) : '' ?>
            </div>
        </div>
        <div class="invoice__meta">
            <h1 style="font-size:1.2rem;margin-bottom:4px">FACTURE</h1>
            <div><strong><?= e($order['order_number']) ?></strong></div>
            <div><?= e(fr_date($order['created_at'])) ?></div>
            <div style="margin-top:8px">
                <span class="badge <?= str_replace('badge ', '', order_status_badge($order['status'])) ?>"><?= e(order_status_label($order['status'])) ?></span>
            </div>
        </div>
    </div>

    <div class="invoice__grid">
        <div>
            <span class="label">Client</span>
            <strong><?= e($order['customer_name']) ?></strong><br>
            <?= e($order['phone']) ?><br>
            <?= $order['email'] ? e($order['email']) . '<br>' : '' ?>
            <?= e($order['address']) ?><br>
            <?= e(trim(($order['quartier'] ? $order['quartier'] . ', ' : '') . $order['city'])) ?>
        </div>
        <div>
            <span class="label">Livraison</span>
            <?= $zone ? e($zone['name']) . '<br>' . e($zone['estimated_days'] ?: '') : 'Zone non précisée' ?><br>
            <span class="label" style="margin-top:8px">Paiement</span>
            <?= e(payment_method_label($order['payment_method'])) ?> —
            <?= e(payment_status_label($order['payment_status'])) ?>
            <?php if ($payment && $payment['transaction_reference']): ?>
                <br><span class="small">Réf. <?= e($payment['transaction_reference']) ?></span>
            <?php endif; ?>
        </div>
    </div>

    <table>
        <thead><tr><th>Désignation</th><th>Réf.</th><th>Taille</th><th>Qté</th><th style="text-align:right">P.U.</th><th style="text-align:right">Total</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= e($item['product_name']) ?><?= $item['color'] ? '<br><span class="small muted">' . e($item['color']) . '</span>' : '' ?></td>
                <td class="small"><?= e($item['product_reference'] ?: '—') ?></td>
                <td><?= e($item['size'] ?: '—') ?></td>
                <td><?= (int) $item['quantity'] ?></td>
                <td style="text-align:right" class="nowrap"><?= money((float) $item['unit_price']) ?></td>
                <td style="text-align:right" class="nowrap"><?= money((float) $item['line_total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="totals">
        <div><span>Sous-total</span><span><?= money((float) $order['subtotal']) ?></span></div>
        <?php if ((float) $order['discount_amount'] > 0): ?>
            <div><span>Remise<?= $order['coupon_code'] ? ' (' . e($order['coupon_code']) . ')' : '' ?></span><span>-<?= money((float) $order['discount_amount']) ?></span></div>
        <?php endif; ?>
        <div><span>Livraison</span><span><?= money((float) $order['delivery_fee']) ?></span></div>
        <div class="grand"><span>Total</span><span><?= money((float) $order['total_amount']) ?></span></div>
    </div>

    <div class="invoice__foot">
        <?= e($shop['name']) ?> — Merci pour votre confiance.<br>
        Facture générée le <?= e(fr_datetime(date('Y-m-d H:i:s'))) ?> · Document non fiscal tant que la boutique n'a pas communiqué son numéro d'identification.
    </div>
</div>
</body>
</html>
