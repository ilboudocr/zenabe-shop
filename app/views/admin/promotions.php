<?php
/** @var array $coupons @var ?array $editing @var array $errors @var array $saleProducts */
?>
<?php if ($errors): ?>
    <div class="alert alert--error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="split split--2">
    <div class="panel">
        <div class="panel__head"><h2>Codes promotionnels</h2></div>
        <div class="panel__body panel__body--flush">
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Code</th><th>Remise</th><th>Conditions</th><th>Validité</th><th>Usage</th><th>État</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($coupons as $coupon): ?>
                        <tr>
                            <td><strong><?= e($coupon['code']) ?></strong><br><span class="small muted"><?= e($coupon['description'] ?: '') ?></span></td>
                            <td class="nowrap"><?= $coupon['type'] === 'percent'
                                ? (float) $coupon['value'] . ' %' : money((float) $coupon['value']) ?></td>
                            <td class="small">Min. <?= money((float) $coupon['min_order_amount']) ?></td>
                            <td class="small muted">
                                <?= $coupon['starts_at'] ? e(fr_date($coupon['starts_at'])) : '—' ?> →
                                <?= $coupon['ends_at'] ? e(fr_date($coupon['ends_at'])) : '∞' ?>
                            </td>
                            <td class="small"><?= (int) $coupon['used_count'] ?><?= $coupon['max_uses'] ? ' / ' . (int) $coupon['max_uses'] : '' ?></td>
                            <td><span class="badge <?= (int) $coupon['is_active'] ? 'badge--success' : 'badge--muted' ?>">
                                <?= (int) $coupon['is_active'] ? 'Actif' : 'Inactif' ?></span></td>
                            <td class="right">
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn--ghost btn--sm" href="<?= admin_url('promotions.php?edit=' . (int) $coupon['id']) ?>">Modifier</a>
                                    <form method="post"><?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= (int) $coupon['id'] ?>">
                                        <button class="btn btn--ghost btn--sm" type="submit"><?= (int) $coupon['is_active'] ? 'Désactiver' : 'Activer' ?></button>
                                    </form>
                                    <form method="post"><?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $coupon['id'] ?>">
                                        <button class="btn btn--sm" style="color:var(--danger);border-color:#E8C4C9" type="submit"
                                                data-confirm="Supprimer ce code ?">Suppr.</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$coupons): ?>
                        <tr><td colspan="7" class="empty">Aucun code promotionnel.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel__head"><h2><?= $editing ? 'Modifier le code' : 'Nouveau code' ?></h2></div>
        <div class="panel__body">
            <form method="post" action="<?= admin_url('promotions.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
                <div class="form-grid form-grid--2">
                    <div class="field">
                        <label for="code">Code *</label>
                        <input id="code" type="text" name="code" required maxlength="40" style="text-transform:uppercase"
                               value="<?= e($editing['code'] ?? '') ?>" placeholder="ZENABE10">
                    </div>
                    <div class="field">
                        <label for="type">Type *</label>
                        <select id="type" name="type">
                            <option value="percent" <?= ($editing['type'] ?? '') === 'percent' ? 'selected' : '' ?>>Pourcentage</option>
                            <option value="fixed" <?= ($editing['type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Montant fixe (FCFA)</option>
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label for="description">Description</label>
                    <input id="description" type="text" name="description" maxlength="255" value="<?= e($editing['description'] ?? '') ?>">
                </div>
                <div class="form-grid form-grid--2">
                    <div class="field">
                        <label for="value">Valeur *</label>
                        <input id="value" type="number" name="value" min="0" step="1" required value="<?= e($editing['value'] ?? '10') ?>">
                    </div>
                    <div class="field">
                        <label for="min_order_amount">Panier minimum</label>
                        <input id="min_order_amount" type="number" name="min_order_amount" min="0" step="500" value="<?= e($editing['min_order_amount'] ?? '0') ?>">
                    </div>
                </div>
                <div class="form-grid form-grid--2">
                    <div class="field">
                        <label for="starts_at">Début</label>
                        <input id="starts_at" type="date" name="starts_at" value="<?= e($editing['starts_at'] ? date('Y-m-d', strtotime($editing['starts_at'])) : '') ?>">
                    </div>
                    <div class="field">
                        <label for="ends_at">Fin</label>
                        <input id="ends_at" type="date" name="ends_at" value="<?= e($editing['ends_at'] ? date('Y-m-d', strtotime($editing['ends_at'])) : '') ?>">
                    </div>
                </div>
                <div class="field">
                    <label for="max_uses">Nombre maximum d'utilisations</label>
                    <input id="max_uses" type="number" name="max_uses" min="1" value="<?= e($editing['max_uses'] ?? '') ?>" placeholder="Illimité si vide">
                </div>
                <label style="text-transform:none;font-weight:400;color:var(--ink);display:flex;gap:8px;align-items:center;margin-bottom:14px">
                    <input type="checkbox" name="is_active" value="1" style="width:18px;height:18px"
                        <?= (!$editing || (int) $editing['is_active']) ? 'checked' : '' ?>> Code actif
                </label>
                <button class="btn btn--primary btn--block" type="submit"><?= $editing ? 'Enregistrer' : 'Créer le code' ?></button>
                <?php if ($editing): ?>
                    <a class="btn btn--ghost btn--block" style="margin-top:8px" href="<?= admin_url('promotions.php') ?>">Annuler</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel__head">
        <h2>Produits en promotion</h2>
        <span class="small muted">Les prix promotionnels se modifient depuis la fiche produit</span>
    </div>
    <div class="panel__body panel__body--flush">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Produit</th><th>Prix normal</th><th>Prix promo</th><th>Remise</th><th>Stock</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($saleProducts as $product): ?>
                    <?php $percent = discount_percent($product); ?>
                    <tr>
                        <td><strong><?= e($product['name']) ?></strong></td>
                        <td class="nowrap"><?= money((float) $product['price']) ?></td>
                        <td class="nowrap"><strong><?= money((float) $product['sale_price']) ?></strong></td>
                        <td><span class="badge badge--danger">-<?= $percent ?>%</span></td>
                        <td><?= (int) $product['stock_quantity'] ?></td>
                        <td><a class="btn btn--ghost btn--sm" href="<?= admin_url('produit-edit.php?id=' . (int) $product['id']) ?>">Modifier</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$saleProducts): ?>
                    <tr><td colspan="6" class="empty">Aucun produit en promotion actuellement.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
