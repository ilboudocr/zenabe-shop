<?php
/** @var array $order @var array $items @var ?array $payment @var ?array $delivery @var bool $canDeclare */
$orange = setting('orange_money_number', '');
$moov = setting('moov_money_number', '');
$merchant = $order['payment_method'] === 'orange_money' ? $orange : ($order['payment_method'] === 'moov_money' ? $moov : '');
?>
<section class="section">
    <div class="container">
        <div class="confirmation">
            <div class="confirmation__icon">
                <svg viewBox="0 0 24 24" width="30" height="30" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 13 4 4L19 7"/></svg>
            </div>
            <h1 style="margin-bottom:6px">Merci pour votre commande !</h1>
            <p class="muted">Votre commande <strong><?= e($order['order_number']) ?></strong> a bien été enregistrée le <?= e(fr_datetime($order['created_at'])) ?>.</p>
            <p>Un membre de la boutique vous contactera au <strong><?= e($order['phone']) ?></strong> pour confirmer la livraison.</p>

            <div class="order-box">
                <div class="order-box__head">
                    <div>
                        <strong>Commande <?= e($order['order_number']) ?></strong><br>
                        <span class="small muted"><?= e(fr_datetime($order['created_at'])) ?></span>
                    </div>
                    <span class="<?= e(order_status_badge($order['status'])) ?>"><?= e(order_status_label($order['status'])) ?></span>
                </div>

                <?php foreach ($items as $item): ?>
                    <div class="order-line">
                        <span><?= (int) $item['quantity'] ?> × <?= e($item['product_name']) ?>
                            <?php if ($item['size']): ?><span class="muted small">(<?= e($item['size']) ?><?= $item['color'] ? ' / ' . e($item['color']) : '' ?>)</span><?php endif; ?>
                        </span>
                        <span><?= money((float) $item['line_total']) ?></span>
                    </div>
                <?php endforeach; ?>

                <div style="border-top:1px solid var(--line);margin-top:12px;padding-top:12px">
                    <div class="order-line"><span>Sous-total</span><span><?= money((float) $order['subtotal']) ?></span></div>
                    <?php if ((float) $order['discount_amount'] > 0): ?>
                        <div class="order-line" style="color:var(--success)"><span>Remise</span><span>-<?= money((float) $order['discount_amount']) ?></span></div>
                    <?php endif; ?>
                    <div class="order-line"><span>Livraison</span><span><?= money((float) $order['delivery_fee']) ?></span></div>
                    <div class="order-line" style="font-weight:700;color:var(--bordeaux);font-size:1.05rem;padding-top:8px">
                        <span>Total</span><span><?= money((float) $order['total_amount']) ?></span>
                    </div>
                </div>

                <div style="border-top:1px solid var(--line);margin-top:14px;padding-top:14px" class="small">
                    <div class="order-line"><span>Livraison à</span><span><?= e($order['address']) ?>, <?= e($order['quartier'] ? $order['quartier'] . ', ' : '') ?><?= e($order['city']) ?></span></div>
                    <div class="order-line"><span>Mode de paiement</span><span><?= e(payment_method_label($order['payment_method'])) ?></span></div>
                    <div class="order-line"><span>Statut du paiement</span><span class="<?= e(payment_status_badge($order['payment_status'])) ?>"><?= e(payment_status_label($order['payment_status'])) ?></span></div>
                    <?php if ($delivery && $delivery['estimated_date']): ?>
                        <div class="order-line"><span>Livraison estimée</span><span><?= e(fr_date($delivery['estimated_date'])) ?></span></div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($order['payment_method'] !== 'cod'): ?>
                <div class="order-box" style="background:#fff;border:1px solid var(--line)">
                    <h3 style="margin-top:0">Paiement <?= e(payment_method_label($order['payment_method'])) ?></h3>
                    <?php if ($payment && $payment['status'] === 'awaiting_confirmation'): ?>
                        <p class="alert alert--info" style="text-align:left">Votre paiement est en attente de vérification. Référence déclarée : <strong><?= e($payment['transaction_reference']) ?></strong>.</p>
                    <?php elseif ($order['payment_status'] === 'paid'): ?>
                        <p class="alert alert--success" style="text-align:left">Paiement confirmé. Merci !</p>
                    <?php else: ?>
                        <ol class="small" style="text-align:left;display:grid;gap:8px;padding-left:18px;list-style:decimal">
                            <li>Envoyez le montant de <strong><?= money((float) $order['total_amount']) ?></strong> au numéro marchand
                                <strong><?= $merchant ? e($merchant) : 'communiqué par la boutique' ?></strong>.</li>
                            <li>Conservez la référence de transaction reçue par SMS.</li>
                            <li>Saisissez cette référence ci-dessous : la boutique vérifiera le paiement avant de préparer votre colis.</li>
                        </ol>
                        <?php if ($canDeclare): ?>
                            <form method="post" action="<?= url('confirmation.php?numero=' . urlencode($order['order_number']) . '&action=declarer') ?>" class="mt-2" style="text-align:left">
                                <?= csrf_field() ?>
                                <div class="form-grid">
                                    <div class="field">
                                        <label for="payer_phone">Numéro utilisé pour le paiement</label>
                                        <input id="payer_phone" type="tel" name="payer_phone" required value="<?= e($order['phone']) ?>">
                                    </div>
                                    <div class="field">
                                        <label for="reference">Référence de transaction</label>
                                        <input id="reference" type="text" name="reference" required minlength="4" maxlength="120" placeholder="Ex : MP260130.1432.A12345">
                                    </div>
                                </div>
                                <div class="field">
                                    <label for="note">Précision (facultatif)</label>
                                    <input id="note" type="text" name="note" maxlength="255">
                                </div>
                                <button class="btn btn--primary" type="submit">J'ai effectué le paiement</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                    <p class="summary__note" style="text-align:left">Aucun paiement n'est déclaré réussi sans vérification réelle par la boutique.</p>
                </div>
            <?php else: ?>
                <p class="alert alert--info">Vous réglerez <strong><?= money((float) $order['total_amount']) ?></strong> en espèces à la réception de votre commande.</p>
            <?php endif; ?>

            <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:20px">
                <a class="btn btn--primary" href="<?= url('produits.php') ?>">Continuer mes achats</a>
                <a class="btn btn--ghost" href="<?= url('suivi.php?numero=' . urlencode($order['order_number'])) ?>">Suivre ma commande</a>
                <?php if (setting('whatsapp', '')): ?>
                    <a class="btn btn--outline" href="https://wa.me/<?= e(preg_replace('/\D+/', '', setting('whatsapp', ''))) ?>?text=<?= rawurlencode('Bonjour, je souhaite des informations sur ma commande ' . $order['order_number']) ?>" target="_blank" rel="noopener">Écrire sur WhatsApp</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
