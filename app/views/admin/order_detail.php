<?php
/** @var array $order @var array $items @var array $history @var ?array $payment @var ?array $delivery @var ?array $zone @var ?array $customer */
?>
<div class="row-actions no-print" style="margin-bottom:16px">
    <a class="btn btn--ghost btn--sm" href="<?= admin_url('commandes.php') ?>">← Commandes</a>
    <a class="btn btn--ghost btn--sm" href="<?= admin_url('facture.php?id=' . (int) $order['id']) ?>" target="_blank">Facture / imprimer</a>
    <?php if ($order['phone']): ?>
        <a class="btn btn--ghost btn--sm" href="tel:<?= e(preg_replace('/\s+/', '', $order['phone'])) ?>">Appeler le client</a>
        <a class="btn btn--ghost btn--sm" href="https://wa.me/<?= e(preg_replace('/\D+/', '', $order['phone'])) ?>?text=<?= rawurlencode('Bonjour ' . $order['customer_name'] . ', votre commande ' . $order['order_number']) ?>" target="_blank" rel="noopener">WhatsApp</a>
    <?php endif; ?>
</div>

<div class="split split--2">
    <div>
        <div class="panel">
            <div class="panel__head">
                <div>
                    <h2><?= e($order['order_number']) ?></h2>
                    <span class="small muted"><?= e(fr_datetime($order['created_at'])) ?> · <?= e($order['ip_address'] ?: '') ?></span>
                </div>
                <div style="display:flex;gap:6px;flex-wrap:wrap">
                    <span class="badge <?= str_replace('badge ', '', order_status_badge($order['status'])) ?>"><?= e(order_status_label($order['status'])) ?></span>
                    <span class="badge <?= str_replace('badge ', '', payment_status_badge($order['payment_status'])) ?>"><?= e(payment_status_label($order['payment_status'])) ?></span>
                </div>
            </div>
            <div class="panel__body panel__body--flush">
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Article</th><th>Réf.</th><th>Taille/Couleur</th><th>Qté</th><th>Prix unitaire</th><th class="right">Total</th></tr></thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= e($item['product_name']) ?></td>
                                <td class="small muted"><?= e($item['product_reference'] ?: '—') ?></td>
                                <td class="small"><?= e($item['size'] ?: '—') ?><?= $item['color'] ? ' / ' . e($item['color']) : '' ?></td>
                                <td><?= (int) $item['quantity'] ?></td>
                                <td class="nowrap"><?= money((float) $item['unit_price']) ?></td>
                                <td class="right nowrap"><?= money((float) $item['line_total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="panel__body" style="border-top:1px solid var(--line)">
                    <div style="display:flex;justify-content:space-between;gap:12px"><span>Sous-total</span><span><?= money((float) $order['subtotal']) ?></span></div>
                    <?php if ((float) $order['discount_amount'] > 0): ?>
                        <div style="display:flex;justify-content:space-between;gap:12px;color:var(--success)">
                            <span>Remise <?= $order['coupon_code'] ? '(' . e($order['coupon_code']) . ')' : '' ?></span><span>-<?= money((float) $order['discount_amount']) ?></span></div>
                    <?php endif; ?>
                    <div style="display:flex;justify-content:space-between;gap:12px"><span>Frais de livraison</span><span><?= money((float) $order['delivery_fee']) ?></span></div>
                    <div style="display:flex;justify-content:space-between;gap:12px;font-weight:700;color:var(--bordeaux);border-top:1px solid var(--line);margin-top:8px;padding-top:8px">
                        <span>Total</span><span><?= money((float) $order['total_amount']) ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel__head"><h2>Historique</h2></div>
            <div class="panel__body">
                <ul style="display:grid;gap:10px">
                    <?php foreach (array_reverse($history) as $step): ?>
                        <li style="border-left:2px solid var(--gold);padding-left:12px">
                            <strong class="small"><?= e(order_status_label($step['status'])) ?></strong>
                            <span class="small muted">— <?= e(fr_datetime($step['created_at'])) ?><?= $step['admin_name'] ? ' · ' . e($step['admin_name']) : '' ?></span>
                            <?php if ($step['note']): ?><div class="small muted"><?= e($step['note']) ?></div><?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <div>
        <div class="panel">
            <div class="panel__head"><h2>Client</h2></div>
            <div class="panel__body small">
                <p style="margin-bottom:6px"><strong><?= e($order['customer_name']) ?></strong></p>
                <p style="margin-bottom:6px"><?= e($order['phone']) ?><?= $order['email'] ? '<br>' . e($order['email']) : '' ?></p>
                <p style="margin-bottom:6px"><?= e($order['address']) ?><br><?= e($order['quartier'] ? $order['quartier'] . ', ' : '') ?><?= e($order['city']) ?></p>
                <?php if ($order['notes']): ?>
                    <p class="alert alert--info" style="margin-top:10px"><?= nl2br(e($order['notes'])) ?></p>
                <?php endif; ?>
                <?php if ($customer): ?>
                    <a class="btn btn--ghost btn--sm" href="<?= admin_url('clients.php?id=' . (int) $customer['id']) ?>">Fiche client</a>
                <?php else: ?>
                    <span class="badge badge--muted">Commande invitée</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel__head"><h2>Paiement</h2></div>
            <div class="panel__body small">
                <p><strong><?= e(payment_method_label($order['payment_method'])) ?></strong><br>
                    Montant : <?= money((float) $order['total_amount']) ?></p>
                <?php if ($payment): ?>
                    <p>Statut : <span class="badge <?= str_replace('badge ', '', payment_status_badge($payment['status'])) ?>"><?= e(ucfirst(str_replace('_', ' ', $payment['status']))) ?></span></p>
                    <?php if ($payment['transaction_reference']): ?>
                        <p>Référence déclarée : <strong><?= e($payment['transaction_reference']) ?></strong><br>
                            <span class="muted">Numéro payeur : <?= e($payment['payer_phone'] ?: '—') ?></span></p>
                    <?php endif; ?>
                    <?php if ($payment['merchant_number']): ?>
                        <p class="muted">Numéro marchand communiqué : <?= e($payment['merchant_number']) ?></p>
                    <?php endif; ?>
                    <?php if ($payment['rejection_reason']): ?>
                        <p class="field-error">Motif du rejet : <?= e($payment['rejection_reason']) ?></p>
                    <?php endif; ?>

                    <?php if ($payment['status'] !== 'confirmed' && $order['payment_method'] !== 'cod'): ?>
                        <form method="post" class="no-print" style="margin-top:12px">
                            <?= csrf_field() ?>
                            <input type="hidden" name="payment_id" value="<?= (int) $payment['id'] ?>">
                            <div class="field">
                                <label for="note">Note de vérification</label>
                                <input id="note" type="text" name="note" maxlength="255" placeholder="Vérifié sur le relevé marchand">
                            </div>
                            <div class="row-actions">
                                <button class="btn btn--primary btn--sm" type="submit" name="action" value="payment_confirm"
                                        data-confirm="Confirmer ce paiement après vérification réelle auprès de l'opérateur ?">Confirmer le paiement</button>
                                <button class="btn btn--sm" style="border:1px solid #E8C4C9;color:var(--danger)" type="submit"
                                        name="action" value="payment_reject" data-confirm="Rejeter ce paiement ?">Rejeter</button>
                            </div>
                        </form>
                        <p class="hint" style="margin-top:8px">Ne confirmez qu'après vérification du transfert dans votre compte marchand.</p>
                    <?php elseif ($payment['status'] === 'confirmed'): ?>
                        <p class="badge badge--success">Paiement confirmé le <?= e(fr_datetime($payment['confirmed_at'])) ?></p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel__head"><h2>Livraison</h2></div>
            <div class="panel__body small">
                <?php if ($zone): ?>
                    <p><strong><?= e($zone['name']) ?></strong><br><?= e($zone['estimated_days'] ?: '') ?> · <?= money((float) $zone['fee']) ?></p>
                <?php endif; ?>
                <form method="post" class="no-print">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delivery">
                    <div class="field">
                        <label for="courier_name">Livreur</label>
                        <input id="courier_name" type="text" name="courier_name" maxlength="120" value="<?= e($delivery['courier_name'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="courier_phone">Téléphone du livreur</label>
                        <input id="courier_phone" type="tel" name="courier_phone" maxlength="30" value="<?= e($delivery['courier_phone'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="estimated_date">Date estimée</label>
                        <input id="estimated_date" type="date" name="estimated_date" value="<?= e($delivery['estimated_date'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="tracking_note">Note de suivi</label>
                        <input id="tracking_note" type="text" name="tracking_note" maxlength="255" value="<?= e($delivery['tracking_note'] ?? '') ?>">
                    </div>
                    <button class="btn btn--ghost btn--sm" type="submit">Enregistrer la livraison</button>
                </form>

                <?php if ($delivery): ?>
                    <form method="post" class="no-print" style="margin-top:12px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delivery_status">
                        <div class="field">
                            <label for="delivery_status">Statut de livraison</label>
                            <select id="delivery_status" name="delivery_status">
                                <?php foreach (['pending', 'assigned', 'picked_up', 'in_transit', 'delivered', 'failed'] as $status): ?>
                                    <option value="<?= e($status) ?>" <?= $delivery['status'] === $status ? 'selected' : '' ?>><?= e(delivery_status_label($status)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button class="btn btn--ghost btn--sm" type="submit">Mettre à jour</button>
                    </form>
                    <p style="margin-top:10px">Statut actuel :
                        <span class="badge badge--info"><?= e(delivery_status_label($delivery['status'])) ?></span>
                        <?php if ($delivery['delivered_at']): ?><br>Livré le <?= e(fr_datetime($delivery['delivered_at'])) ?><?php endif; ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel__head"><h2>Changer le statut</h2></div>
            <div class="panel__body">
                <form method="post" class="no-print">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="status">
                    <div class="field">
                        <label for="status">Nouveau statut</label>
                        <select id="status" name="status">
                            <?php foreach (\App\Models\Order::STATUSES as $status): ?>
                                <option value="<?= e($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= e(order_status_label($status)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="note-status">Note (facultatif)</label>
                        <input id="note-status" type="text" name="note" maxlength="255">
                    </div>
                    <button class="btn btn--primary btn--sm" type="submit"
                            data-confirm="Appliquer ce nouveau statut ? Une annulation réintègre le stock.">Appliquer</button>
                </form>
            </div>
        </div>
    </div>
</div>
