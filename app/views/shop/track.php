<?php
/** @var ?array $order @var array $items @var ?array $payment @var ?array $delivery @var array $history @var array $errors */
?>
<section class="page-head">
    <div class="container">
        <nav class="breadcrumb"><a href="<?= url() ?>">Accueil</a><span>/</span>Suivi de commande</nav>
        <h1 style="margin:0">Suivre ma commande</h1>
    </div>
</section>

<section class="section" style="padding-top:34px">
    <div class="container" style="max-width:900px">
        <?php if (!empty($errors['global'])): ?>
            <div class="alert alert--error"><?= e($errors['global']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= url('suivi.php') ?>" style="background:var(--cream);padding:22px;border-radius:var(--radius-lg);margin-bottom:28px">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field">
                    <label for="numero">Numéro de commande</label>
                    <input id="numero" type="text" name="numero" required placeholder="ZS-20261130-A1B2C" value="<?= e($number ?? '') ?>">
                </div>
                <div class="field">
                    <label for="tel">Téléphone utilisé</label>
                    <input id="tel" type="tel" name="tel" required placeholder="+226 70 00 00 00" value="<?= e($phone ?? '') ?>">
                </div>
            </div>
            <button class="btn btn--primary" type="submit">Rechercher ma commande</button>
        </form>

        <?php if ($order): ?>
            <div class="order-box">
                <div class="order-box__head">
                    <div>
                        <strong><?= e($order['order_number']) ?></strong><br>
                        <span class="small muted">Passée le <?= e(fr_datetime($order['created_at'])) ?></span>
                    </div>
                    <span class="<?= e(order_status_badge($order['status'])) ?>"><?= e(order_status_label($order['status'])) ?></span>
                </div>

                <?php foreach ($items as $item): ?>
                    <div class="order-line">
                        <span><?= (int) $item['quantity'] ?> × <?= e($item['product_name']) ?></span>
                        <span><?= money((float) $item['line_total']) ?></span>
                    </div>
                <?php endforeach; ?>

                <div class="order-line" style="font-weight:700;color:var(--bordeaux);border-top:1px solid var(--line);margin-top:10px;padding-top:10px">
                    <span>Total</span><span><?= money((float) $order['total_amount']) ?></span>
                </div>
                <div class="order-line small">
                    <span>Paiement</span>
                    <span><?= e(payment_method_label($order['payment_method'])) ?> —
                        <span class="<?= e(payment_status_badge($order['payment_status'])) ?>"><?= e(payment_status_label($order['payment_status'])) ?></span></span>
                </div>
                <?php if ($delivery): ?>
                    <div class="order-line small"><span>Livraison</span><span><?= e(delivery_status_label($delivery['status'])) ?>
                        <?= $delivery['courier_name'] ? ' · ' . e($delivery['courier_name']) : '' ?></span></div>
                <?php endif; ?>
            </div>

            <?php if ($history): ?>
                <h3 class="mt-3">Historique</h3>
                <ul style="display:grid;gap:10px">
                    <?php foreach (array_reverse($history) as $step): ?>
                        <li style="border-left:2px solid var(--gold);padding-left:14px">
                            <strong class="small"><?= e(order_status_label($step['status'])) ?></strong>
                            <span class="small muted"> — <?= e(fr_datetime($step['created_at'])) ?></span>
                            <?php if ($step['note']): ?><div class="small muted"><?= e($step['note']) ?></div><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($payment && $payment['status'] === 'awaiting_confirmation'): ?>
                <p class="alert alert--info mt-2">Votre paiement (réf. <?= e($payment['transaction_reference']) ?>) est en cours de vérification.</p>
            <?php elseif ($order['payment_method'] !== 'cod' && $order['payment_status'] !== 'paid'): ?>
                <p class="alert alert--warning mt-2">Paiement non encore confirmé.
                    <a href="<?= url('confirmation.php?numero=' . urlencode($order['order_number']) . '&tel=' . urlencode($order['phone'])) ?>">Déclarer mon paiement</a>.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
