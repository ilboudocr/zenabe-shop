<?php
/** @var array $products @var array $lowStock @var array $outOfStock @var array $movements @var string $q @var array $errors */
?>
<?php if (!empty($errors['global'])): ?><div class="alert alert--error"><?= e($errors['global']) ?></div><?php endif; ?>
<?php if ($errors && empty($errors['global'])): ?>
    <div class="alert alert--error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="cards">
    <div class="stat-card stat-card--alert">
        <div class="stat-card__label">Ruptures</div>
        <div class="stat-card__value"><?= count($outOfStock) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-card__label">Stocks faibles</div>
        <div class="stat-card__value"><?= count($lowStock) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-card__label">Produits suivis</div>
        <div class="stat-card__value"><?= count($products) ?></div>
    </div>
</div>

<div class="split split--2">
    <div>
        <div class="panel">
            <div class="panel__head">
                <h2>Enregistrer un mouvement</h2>
            </div>
            <div class="panel__body">
                <form method="post" action="<?= admin_url('stocks.php') ?>">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="product_id">Produit *</label>
                        <select id="product_id" name="product_id" required>
                            <option value="">Choisir un produit…</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= (int) $product['id'] ?>">
                                    <?= e($product['name']) ?> (<?= e($product['reference']) ?>) — stock : <?= (int) $product['stock_quantity'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label for="type">Type *</label>
                            <select id="type" name="type" required>
                                <option value="in">Entrée (réapprovisionnement)</option>
                                <option value="out">Sortie (perte, casse, don)</option>
                                <option value="adjustment">Ajustement (inventaire)</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="quantity">Quantité *</label>
                            <input id="quantity" type="number" name="quantity" min="1" required value="1">
                            <p class="hint">Pour un ajustement, saisissez le stock réel constaté.</p>
                        </div>
                    </div>
                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label for="size">Taille concernée</label>
                            <input id="size" type="text" name="size" maxlength="20" placeholder="facultatif">
                        </div>
                        <div class="field">
                            <label for="reason">Motif *</label>
                            <input id="reason" type="text" name="reason" maxlength="255" required placeholder="Livraison fournisseur du 30/11">
                        </div>
                    </div>
                    <button class="btn btn--primary" type="submit">Enregistrer le mouvement</button>
                </form>
            </div>
        </div>

        <div class="panel">
            <div class="panel__head">
                <h2>Niveaux de stock</h2>
                <form method="get" style="display:flex;gap:8px">
                    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher">
                    <button class="btn btn--ghost btn--sm" type="submit">OK</button>
                </form>
            </div>
            <div class="panel__body panel__body--flush">
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Produit</th><th>Stock</th><th>Seuil</th><th>Tailles</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td><strong><?= e($product['name']) ?></strong><br><span class="small muted"><?= e($product['reference']) ?></span></td>
                                <td><span class="badge <?= (int) $product['stock_quantity'] <= 0 ? 'badge--danger' : ((int) $product['stock_quantity'] <= (int) $product['low_stock_threshold'] ? 'badge--warning' : 'badge--success') ?>">
                                    <?= (int) $product['stock_quantity'] ?></span></td>
                                <td class="small muted"><?= (int) $product['low_stock_threshold'] ?></td>
                                <td class="small muted"><?= e($product['sizes'] ?: '—') ?></td>
                                <td><a class="btn btn--ghost btn--sm" href="<?= admin_url('produit-edit.php?id=' . (int) $product['id']) ?>">Fiche</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div>
        <div class="panel">
            <div class="panel__head"><h2>Alertes de rupture</h2></div>
            <div class="panel__body panel__body--flush">
                <?php if (!$outOfStock && !$lowStock): ?>
                    <p class="empty">Aucune alerte : tous les stocks sont suffisants.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="data">
                            <thead><tr><th>Produit</th><th>Restant</th></tr></thead>
                            <tbody>
                            <?php foreach ($outOfStock as $product): ?>
                                <tr><td><?= e($product['name']) ?><br><span class="small muted"><?= e($product['reference']) ?></span></td>
                                    <td><span class="badge badge--danger">Rupture</span></td></tr>
                            <?php endforeach; ?>
                            <?php foreach ($lowStock as $product): ?>
                                <?php if ((int) $product['stock_quantity'] > 0): ?>
                                    <tr><td><?= e($product['name']) ?><br><span class="small muted"><?= e($product['reference']) ?></span></td>
                                        <td><span class="badge badge--warning"><?= (int) $product['stock_quantity'] ?></span></td></tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel__head"><h2>Derniers mouvements</h2></div>
            <div class="panel__body panel__body--flush">
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Date</th><th>Produit</th><th>Type</th><th>Qté</th><th>Motif</th></tr></thead>
                        <tbody>
                        <?php foreach ($movements as $movement): ?>
                            <tr>
                                <td class="small muted nowrap"><?= e(fr_datetime($movement['created_at'])) ?></td>
                                <td class="small"><?= e($movement['product_name']) ?><br><span class="muted"><?= e($movement['reference']) ?></span></td>
                                <td class="small"><?= e(['in' => 'Entrée', 'out' => 'Sortie', 'adjustment' => 'Ajustement',
                                        'reservation' => 'Réservation', 'release' => 'Libération'][$movement['type']] ?? $movement['type']) ?></td>
                                <td class="small"><strong><?= (int) $movement['quantity'] > 0 ? '+' : '' ?><?= (int) $movement['quantity'] ?></strong></td>
                                <td class="small muted"><?= e(excerpt($movement['reason'], 40)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$movements): ?>
                            <tr><td colspan="5" class="empty">Aucun mouvement enregistré.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
