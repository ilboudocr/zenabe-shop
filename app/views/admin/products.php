<?php
/** @var array $products @var int $total @var int $page @var int $perPage @var array $categories @var array $pendingReviews */
$lastPage = max(1, (int) ceil($total / $perPage));
?>
<div class="panel">
    <div class="panel__head">
        <h2><?= (int) $total ?> produit(s)</h2>
        <a class="btn btn--primary" href="<?= admin_url('produit-edit.php') ?>">+ Ajouter un produit</a>
    </div>
    <div class="panel__body">
        <form class="toolbar" method="get" action="<?= admin_url('produits.php') ?>">
            <div class="field" style="flex:1;min-width:220px">
                <label for="q">Recherche</label>
                <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Nom ou référence">
            </div>
            <div class="field">
                <label for="categorie">Catégorie</label>
                <select id="categorie" name="categorie">
                    <option value="">Toutes</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= (int) $category['id'] ?>" <?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="etat">État</label>
                <select id="etat" name="etat">
                    <?php foreach (['' => 'Tous', 'actifs' => 'Actifs', 'inactifs' => 'Désactivés', 'rupture' => 'En rupture', 'archives' => 'Archivés'] as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $state === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn--ghost" type="submit">Filtrer</button>
            <a class="btn btn--ghost" href="<?= admin_url('produits.php') ?>">Réinitialiser</a>
        </form>
    </div>
    <div class="panel__body panel__body--flush">
        <?php if (!$products): ?>
            <p class="empty">Aucun produit ne correspond à cette recherche.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                    <tr><th></th><th>Produit</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th>État</th><th class="right">Actions</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($products as $product): ?>
                        <?php $stock = stock_label((int) $product['stock_quantity']); ?>
                        <tr>
                            <td><img class="thumb" src="<?= e(product_image($product['image'])) ?>" alt=""></td>
                            <td>
                                <a href="<?= admin_url('produit-edit.php?id=' . (int) $product['id']) ?>"><strong><?= e($product['name']) ?></strong></a><br>
                                <span class="small muted"><?= e($product['reference']) ?><?= !empty($product['is_featured']) ? ' · mis en avant' : '' ?></span>
                            </td>
                            <td class="small"><?= e($product['category_name'] ?? '—') ?></td>
                            <td class="nowrap">
                                <?php if ((float) ($product['sale_price'] ?? 0) > 0): ?>
                                    <strong><?= money((float) $product['sale_price']) ?></strong><br>
                                    <span class="small muted" style="text-decoration:line-through"><?= money((float) $product['price']) ?></span>
                                <?php else: ?>
                                    <strong><?= money((float) $product['price']) ?></strong>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge badge--<?= str_contains($stock[1], 'danger') ? 'danger' : (str_contains($stock[1], 'warning') ? 'warning' : 'success') ?>"><?= (int) $product['stock_quantity'] ?></span></td>
                            <td>
                                <?php if ($product['archived_at']): ?>
                                    <span class="badge badge--muted">Archivé</span>
                                <?php elseif ((int) $product['is_active']): ?>
                                    <span class="badge badge--success">En ligne</span>
                                <?php else: ?>
                                    <span class="badge badge--warning">Désactivé</span>
                                <?php endif; ?>
                            </td>
                            <td class="right">
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn--ghost btn--sm" href="<?= admin_url('produit-edit.php?id=' . (int) $product['id']) ?>">Modifier</a>
                                    <form method="post" style="display:inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                        <input type="hidden" name="action" value="toggle">
                                        <button class="btn btn--ghost btn--sm" type="submit"><?= (int) $product['is_active'] ? 'Désactiver' : 'Activer' ?></button>
                                    </form>
                                    <?php if ($product['archived_at']): ?>
                                        <form method="post" style="display:inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                            <input type="hidden" name="action" value="restore">
                                            <button class="btn btn--ghost btn--sm" type="submit">Restaurer</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" style="display:inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                            <input type="hidden" name="action" value="archive">
                                            <button class="btn btn--ghost btn--sm" type="submit" data-confirm="Archiver ce produit ? Il ne sera plus visible en boutique.">Archiver</button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="post" style="display:inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button class="btn btn--sm" style="color:var(--danger);border-color:#E8C4C9" type="submit"
                                                data-confirm="Supprimer définitivement ce produit ?">Suppr.</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($lastPage > 1): ?>
                <nav class="pagination">
                    <?php for ($i = 1; $i <= $lastPage; $i++): ?>
                        <?php if ($i === $page): ?><span class="is-current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="<?= e(admin_url('produits.php?' . http_build_query(['q' => $q, 'categorie' => $categoryId, 'etat' => $state, 'page' => $i]))) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<div class="panel" id="avis">
    <div class="panel__head">
        <h2>Avis clients</h2>
        <span class="small muted">Un avis non publié n'apparaît pas sur la boutique</span>
    </div>
    <div class="panel__body panel__body--flush">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Produit</th><th>Auteur</th><th>Note</th><th>Commentaire</th><th>Date</th><th>État</th><th class="right">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($pendingReviews as $review): ?>
                    <tr>
                        <td class="small"><a href="<?= admin_url('produit-edit.php?id=' . (int) $review['product_id']) ?>"><?= e($review['product_name']) ?></a></td>
                        <td class="small"><?= e($review['author_name']) ?></td>
                        <td class="small nowrap"><?= str_repeat('★', (int) $review['rating']) ?></td>
                        <td class="small"><?= e(excerpt($review['comment'], 80)) ?></td>
                        <td class="small muted nowrap"><?= e(fr_date($review['created_at'])) ?></td>
                        <td>
                            <span class="badge <?= (int) $review['is_approved'] ? 'badge--success' : 'badge--warning' ?>">
                                <?= (int) $review['is_approved'] ? 'Publié' : 'À modérer' ?>
                            </span>
                        </td>
                        <td class="right">
                            <div class="row-actions" style="justify-content:flex-end">
                                <?php if (!(int) $review['is_approved']): ?>
                                    <form method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="review_approve">
                                        <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                        <button class="btn btn--primary btn--sm" type="submit">Publier</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="review_delete">
                                    <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                    <button class="btn btn--sm" style="color:var(--danger);border-color:#E8C4C9" type="submit"
                                            data-confirm="Supprimer cet avis ?">Suppr.</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$pendingReviews): ?>
                    <tr><td colspan="7" class="empty">Aucun avis client enregistré.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
