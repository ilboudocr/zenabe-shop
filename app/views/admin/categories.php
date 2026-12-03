<?php /** @var array $categories @var ?array $editing @var array $errors */ ?>
<div class="split split--2">
    <div class="panel">
        <div class="panel__head"><h2><?= count($categories) ?> catégorie(s)</h2></div>
        <div class="panel__body panel__body--flush">
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Nom</th><th>Produits</th><th>État</th><th class="right">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td>
                                <strong><?= e($category['name']) ?></strong><br>
                                <span class="small muted">/<?= e($category['slug']) ?></span>
                            </td>
                            <td><?= (int) $category['product_count'] ?></td>
                            <td>
                                <span class="badge <?= (int) $category['is_active'] ? 'badge--success' : 'badge--warning' ?>">
                                    <?= (int) $category['is_active'] ? 'Active' : 'Masquée' ?>
                                </span>
                            </td>
                            <td class="right">
                                <div class="row-actions" style="justify-content:flex-end">
                                    <a class="btn btn--ghost btn--sm" href="<?= admin_url('categories.php?edit=' . (int) $category['id']) ?>">Modifier</a>
                                    <form method="post" style="display:inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                        <button class="btn btn--sm" style="color:var(--danger);border-color:#E8C4C9" type="submit"
                                                data-confirm="Supprimer cette catégorie ?">Suppr.</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$categories): ?>
                        <tr><td colspan="4" class="empty">Aucune catégorie enregistrée.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel__head"><h2><?= $editing ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?></h2></div>
        <div class="panel__body">
            <form method="post" enctype="multipart/form-data" action="<?= admin_url('categories.php') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
                <div class="field">
                    <label for="name">Nom *</label>
                    <input id="name" type="text" name="name" required maxlength="120" value="<?= e(old('name', $editing['name'] ?? '')) ?>">
                    <?= error_for($errors, 'name') ?>
                </div>
                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3"><?= e(old('description', $editing['description'] ?? '')) ?></textarea>
                </div>
                <div class="form-grid form-grid--2">
                    <div class="field">
                        <label for="position">Position</label>
                        <input id="position" type="number" name="position" value="<?= e(old('position', $editing['position'] ?? 0)) ?>">
                    </div>
                    <div class="field">
                        <label for="image">Image</label>
                        <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
                        <?= error_for($errors, 'image') ?>
                    </div>
                </div>
                <?php if (!empty($editing['image'])): ?>
                    <img src="<?= e(product_image($editing['image'])) ?>" alt="" style="width:100%;max-width:220px;border-radius:6px;margin-bottom:12px">
                <?php endif; ?>
                <label style="text-transform:none;font-weight:400;color:var(--ink);display:flex;gap:8px;align-items:center;margin-bottom:14px">
                    <input type="checkbox" name="is_active" value="1" style="width:18px;height:18px"
                        <?= (!$editing || (int) $editing['is_active']) ? 'checked' : '' ?>> Catégorie visible en boutique
                </label>
                <button class="btn btn--primary btn--block" type="submit"><?= $editing ? 'Enregistrer' : 'Créer la catégorie' ?></button>
                <?php if ($editing): ?>
                    <a class="btn btn--ghost btn--block" style="margin-top:8px" href="<?= admin_url('categories.php') ?>">Annuler</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>
