<?php /** @var array $payments @var string $status @var int $awaiting */ ?>
<div class="panel">
    <div class="panel__head">
        <h2>Paiements <?= $awaiting > 0 ? '— ' . $awaiting . ' à vérifier' : '' ?></h2>
        <div class="filters-inline">
            <?php foreach (['awaiting_confirmation' => 'À vérifier', 'pending' => 'En attente', 'confirmed' => 'Confirmés',
                            'rejected' => 'Rejetés', 'all' => 'Tous'] as $value => $label): ?>
                <a class="btn btn--sm <?= $status === $value ? 'btn--primary' : 'btn--ghost' ?>"
                   href="<?= e(admin_url('paiements.php?statut=' . $value)) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="panel__body panel__body--flush">
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr><th>Commande</th><th>Client</th><th>Méthode</th><th>Montant</th><th>Référence déclarée</th><th>Statut</th><th class="right">Vérification</th></tr>
                </thead>
                <tbody>
                <?php foreach ($payments as $payment): ?>
                    <tr>
                        <td><a href="<?= admin_url('commande.php?id=' . (int) $payment['order_id']) ?>"><strong><?= e($payment['order_number']) ?></strong></a><br>
                            <span class="small muted"><?= e(fr_datetime($payment['created_at'])) ?></span></td>
                        <td class="small"><?= e($payment['customer_name']) ?><br><span class="muted"><?= e($payment['phone']) ?></span></td>
                        <td class="small"><?= e(payment_method_label($payment['method'])) ?></td>
                        <td class="nowrap"><strong><?= money((float) $payment['amount']) ?></strong></td>
                        <td class="small">
                            <?php if ($payment['transaction_reference']): ?>
                                <strong><?= e($payment['transaction_reference']) ?></strong><br>
                                <span class="muted">Payeur : <?= e($payment['payer_phone'] ?: '—') ?></span>
                                <?php if ($payment['customer_note']): ?><br><span class="muted">« <?= e($payment['customer_note']) ?> »</span><?php endif; ?>
                            <?php else: ?>
                                <span class="muted">Aucune référence déclarée</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= str_replace('badge ', '', payment_status_badge($payment['status'])) ?>">
                                <?= e(ucfirst(str_replace('_', ' ', $payment['status']))) ?></span>
                            <?php if ($payment['confirmed_at']): ?><br><span class="small muted"><?= e(fr_date($payment['confirmed_at'])) ?></span><?php endif; ?>
                        </td>
                        <td class="right">
                            <?php if ($payment['status'] === 'awaiting_confirmation' || $payment['status'] === 'pending'): ?>
                                <div class="row-actions" style="justify-content:flex-end">
                                    <form method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="payment_id" value="<?= (int) $payment['id'] ?>">
                                        <input type="hidden" name="action" value="confirm">
                                        <button class="btn btn--primary btn--sm" type="submit"
                                                data-confirm="Confirmer ce paiement après vérification auprès de l'opérateur ?">Confirmer</button>
                                    </form>
                                    <form method="post" style="display:flex;gap:4px">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="payment_id" value="<?= (int) $payment['id'] ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <input type="text" name="reason" placeholder="Motif" style="width:120px;padding:5px 8px;font-size:.78rem">
                                        <button class="btn btn--sm" style="border:1px solid #E8C4C9;color:var(--danger)" type="submit">Rejeter</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="small muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$payments): ?>
                    <tr><td colspan="7" class="empty">Aucun paiement dans cette catégorie.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div class="alert alert--info">
    Rappel : un paiement ne doit être confirmé qu'après vérification réelle du transfert (relevé marchand ou SMS opérateur).
    Le système n'invente jamais de confirmation automatique.
</div>
