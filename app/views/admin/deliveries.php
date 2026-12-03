<?php
/** @var array $zones @var ?array $editingZone @var array $deliveries @var array $errors */
?>
<?php if (!empty($errors['global'])): ?><div class="alert alert--error"><?= e($errors['global']) ?></div><?php endif; ?>
<?php if ($errors && empty($errors['global'])): ?>
    <div class="alert alert--error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="panel">
    <div class="panel__head">
        <h2>Livraisons à traiter (<?= count($deliveries) ?>)</h2>
        <a class="btn btn--ghost btn--sm" href="<?= admin_url('commandes.php') ?>">Toutes les commandes</a>
    </div>
    <div class="panel__body panel__body--flush">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Commande</th><th>Client &amp; adresse</th><th>Zone</th><th>Livreur</th><th>Statut</th><th class="right">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($deliveries as $delivery): ?>
                    <tr>
                        <td><a href="<?= admin_url('commande.php?id=' . (int) $delivery['order_id']) ?>"><strong><?= e($delivery['order_number']) ?></strong></a><br>
                            <span class="small muted"><?= e(fr_date($delivery['created_at'])) ?></span></td>
                        <td class="small">
                            <?= e($delivery['customer_name']) ?><br>
                            <span class="muted"><?= e($delivery['address']) ?>, <?= e($delivery['quartier'] ?: '') ?> <?= e($delivery['city']) ?><br>
                            Tél. <?= e($delivery['phone']) ?></span>
                        </td>
                        <td class="small"><?= e($delivery['zone_name'] ?: '—') ?></td>
                        <td class="small">
                            <?php if ($delivery['courier_name']): ?>
                                <strong><?= e($delivery['courier_name']) ?></strong><br>
                                <span class="muted"><?= e($delivery['courier_phone'] ?: '') ?></span>
                            <?php else: ?><span class="muted">Non assigné</span><?php endif; ?>
                            <?php if ($delivery['estimated_date']): ?><br><span class="muted">Prévu : <?= e(fr_date($delivery['estimated_date'])) ?></span><?php endif; ?>
                        </td>
                        <td><span class="badge badge--info"><?= e(delivery_status_label($delivery['status'])) ?></span></td>
                        <td class="right">
                            <div class="row-actions" style="justify-content:flex-end">
                                <form method="post" style="display:flex;gap:4px;flex-wrap:wrap;justify-content:flex-end">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="assign">
                                    <input type="hidden" name="order_id" value="<?= (int) $delivery['order_id'] ?>">
                                    <input type="text" name="courier_name" placeholder="Livreur" value="<?= e($delivery['courier_name'] ?? '') ?>" style="width:110px;padding:5px 8px;font-size:.78rem">
                                    <input type="tel" name="courier_phone" placeholder="Téléphone" value="<?= e($delivery['courier_phone'] ?? '') ?>" style="width:110px;padding:5px 8px;font-size:.78rem">
                                    <button class="btn btn--sm btn--ghost" type="submit">Assigner</button>
                                </form>
                                <form method="post" style="display:flex;gap:4px">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="status">
                                    <input type="hidden" name="order_id" value="<?= (int) $delivery['order_id'] ?>">
                                    <select name="delivery_status" style="width:auto;padding:5px 8px;font-size:.78rem">
                                        <?php foreach (['pending', 'assigned', 'picked_up', 'in_transit', 'delivered', 'failed'] as $status): ?>
                                            <option value="<?= e($status) ?>" <?= $delivery['status'] === $status ? 'selected' : '' ?>><?= e(delivery_status_label($status)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn--sm btn--primary" type="submit">OK</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$deliveries): ?>
                    <tr><td colspan="6" class="empty">Aucune livraison en cours.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="split split--2">
    <div class="panel">
        <div class="panel__head"><h2>Zones de livraison</h2></div>
        <div class="panel__body panel__body--flush">
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Zone</th><th>Ville</th><th>Frais</th><th>Délai</th><th>État</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($zones as $zone): ?>
                        <tr>
                            <td><strong><?= e($zone['name']) ?></strong></td>
                            <td class="small"><?= e($zone['city']) ?></td>
                            <td class="nowrap"><?= money((float) $zone['fee']) ?></td>
                            <td class="small"><?= e($zone['estimated_days'] ?: '—') ?></td>
                            <td><span class="badge <?= (int) $zone['is_active'] ? 'badge--success' : 'badge--muted' ?>">
                                <?= (int) $zone['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td class="right">
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn--ghost btn--sm" href="<?= admin_url('livraisons.php?zone=' . (int) $zone['id']) ?>">Modifier</a>
                                    <form method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="zone_delete">
                                        <input type="hidden" name="zone_id" value="<?= (int) $zone['id'] ?>">
                                        <button class="btn btn--sm" style="color:var(--danger);border-color:#E8C4C9" type="submit"
                                                data-confirm="Supprimer cette zone ?">Suppr.</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$zones): ?>
                        <tr><td colspan="6" class="empty">Aucune zone : ajoutez au moins une zone pour permettre les commandes.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel__head"><h2><?= $editingZone ? 'Modifier la zone' : 'Nouvelle zone' ?></h2></div>
        <div class="panel__body">
            <form method="post" action="<?= admin_url('livraisons.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="zone_save">
                <input type="hidden" name="zone_id" value="<?= (int) ($editingZone['id'] ?? 0) ?>">
                <div class="field">
                    <label for="name">Nom de la zone *</label>
                    <input id="name" type="text" name="name" required maxlength="120"
                           value="<?= e($editingZone['name'] ?? '') ?>" placeholder="Ouagadougou centre">
                </div>
                <div class="form-grid form-grid--2">
                    <div class="field">
                        <label for="city">Ville *</label>
                        <input id="city" type="text" name="city" required maxlength="80" value="<?= e($editingZone['city'] ?? 'Ouagadougou') ?>">
                    </div>
                    <div class="field">
                        <label for="fee">Frais (FCFA) *</label>
                        <input id="fee" type="number" name="fee" min="0" step="100" required value="<?= e($editingZone['fee'] ?? '1000') ?>">
                    </div>
                </div>
                <div class="form-grid form-grid--2">
                    <div class="field">
                        <label for="estimated_days">Délai estimé</label>
                        <input id="estimated_days" type="text" name="estimated_days" maxlength="60"
                               value="<?= e($editingZone['estimated_days'] ?? '24 à 48h') ?>">
                    </div>
                    <div class="field">
                        <label for="position">Position</label>
                        <input id="position" type="number" name="position" value="<?= e($editingZone['position'] ?? 0) ?>">
                    </div>
                </div>
                <label style="text-transform:none;font-weight:400;color:var(--ink);display:flex;gap:8px;align-items:center;margin-bottom:14px">
                    <input type="checkbox" name="is_active" value="1" style="width:18px;height:18px"
                        <?= (!$editingZone || (int) $editingZone['is_active']) ? 'checked' : '' ?>> Zone ouverte aux commandes
                </label>
                <button class="btn btn--primary btn--block" type="submit"><?= $editingZone ? 'Enregistrer' : 'Créer la zone' ?></button>
                <?php if ($editingZone): ?>
                    <a class="btn btn--ghost btn--block" style="margin-top:8px" href="<?= admin_url('livraisons.php') ?>">Annuler</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>
