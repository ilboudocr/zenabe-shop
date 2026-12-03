<?php
/** @var ?array $product @var array $images @var array $sizes @var array $colors @var array $categories @var array $errors */
$value = static fn (string $key, mixed $default = '') => old($key, $product[$key] ?? $default);
?>
<?php if (!empty($errors['global'])): ?>
    <div class="alert alert--error"><?= e($errors['global']) ?></div>
<?php endif; ?>
<?php if ($errors && empty($errors['global'])): ?>
    <div class="alert alert--error">
        <strong>Merci de corriger :</strong>
        <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" action="<?= admin_url('produit-edit.php' . ($product ? '?id=' . (int) $product['id'] : '')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">

    <div class="split split--2">
        <div>
            <div class="panel">
                <div class="panel__head"><h2>Informations produit</h2></div>
                <div class="panel__body">
                    <div class="field">
                        <label for="name">Nom du produit *</label>
                        <input id="name" type="text" name="name" required maxlength="200" value="<?= e($value('name')) ?>">
                        <?= error_for($errors, 'name') ?>
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="reference">Référence</label>
                            <input id="reference" type="text" name="reference" maxlength="60" value="<?= e($value('reference')) ?>"
                                   placeholder="Laisser vide pour générer (ZS-XXXXXX)">
                            <?= error_for($errors, 'reference') ?>
                        </div>
                        <div class="field">
                            <label for="category_id">Catégorie</label>
                            <select id="category_id" name="category_id">
                                <option value="">— Aucune —</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= (int) $category['id'] ?>"
                                        <?= (string) $value('category_id') === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="field">
                        <label for="short_description">Accroche courte</label>
                        <input id="short_description" type="text" name="short_description" maxlength="500" value="<?= e($value('short_description')) ?>">
                    </div>
                    <div class="field">
                        <label for="description">Description complète</label>
                        <textarea id="description" name="description" rows="8"><?= e($value('description')) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel__head">
                    <h2>Tailles disponibles</h2>
                    <span class="small muted">Le stock par taille est facultatif</span>
                </div>
                <div class="panel__body">
                    <div class="table-wrap">
                        <table class="data">
                            <thead><tr><th>Taille</th><th style="width:120px">Stock</th><th style="width:90px">Suppr.</th></tr></thead>
                            <tbody>
                            <?php foreach ($sizes as $size): ?>
                                <tr>
                                    <td><input type="hidden" name="size_id[]" value="<?= (int) $size['id'] ?>">
                                        <input type="text" name="size_name[]" value="<?= e($size['size']) ?>" maxlength="20"></td>
                                    <td><input type="number" name="size_stock[]" value="<?= (int) $size['stock_quantity'] ?>" min="0"></td>
                                    <td><input type="checkbox" name="size_delete[<?= (int) $size['id'] ?>]" value="1" style="width:18px;height:18px"></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php for ($i = 0; $i < 3; $i++): ?>
                                <tr>
                                    <td><input type="text" name="size_name[]" placeholder="ex : M" maxlength="20"></td>
                                    <td><input type="number" name="size_stock[]" value="0" min="0"></td>
                                    <td></td>
                                </tr>
                            <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                    <p class="hint">Laissez les nouvelles lignes vides si vous n'ajoutez pas de taille.</p>
                </div>
            </div>

            <div class="panel">
                <div class="panel__head"><h2>Couleurs disponibles</h2></div>
                <div class="panel__body">
                    <div class="table-wrap">
                        <table class="data">
                            <thead><tr><th>Couleur</th><th style="width:130px">Code</th><th style="width:90px">Suppr.</th></tr></thead>
                            <tbody>
                            <?php foreach ($colors as $color): ?>
                                <tr>
                                    <td><input type="hidden" name="color_id[]" value="<?= (int) $color['id'] ?>">
                                        <input type="text" name="color_name[]" value="<?= e($color['color_name']) ?>" maxlength="60"></td>
                                    <td><input type="color" name="color_hex[]" value="<?= e($color['color_hex'] ?: '#C6A56A') ?>"></td>
                                    <td><input type="checkbox" name="color_delete[<?= (int) $color['id'] ?>]" value="1" style="width:18px;height:18px"></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php for ($i = 0; $i < 3; $i++): ?>
                                <tr>
                                    <td><input type="text" name="color_name[]" placeholder="ex : Bordeaux" maxlength="60"></td>
                                    <td><input type="color" name="color_hex[]" value="#511F32"></td>
                                    <td></td>
                                </tr>
                            <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="panel">
                <div class="panel__head"><h2>Prix &amp; stock</h2></div>
                <div class="panel__body">
                    <div class="field">
                        <label for="price">Prix normal (FCFA) *</label>
                        <input id="price" type="number" name="price" min="0" step="50" required value="<?= e($value('price', '0')) ?>">
                        <?= error_for($errors, 'price') ?>
                    </div>
                    <div class="field">
                        <label for="sale_price">Prix promotionnel (FCFA)</label>
                        <input id="sale_price" type="number" name="sale_price" min="0" step="50" value="<?= e($value('sale_price', '')) ?>">
                        <p class="hint">Laisser vide si le produit n'est pas en promotion.</p>
                        <?= error_for($errors, 'sale_price') ?>
                    </div>
                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label for="stock_quantity">Stock total</label>
                            <input id="stock_quantity" type="number" name="stock_quantity" min="0" value="<?= e($value('stock_quantity', '0')) ?>">
                        </div>
                        <div class="field">
                            <label for="low_stock_threshold">Seuil d'alerte</label>
                            <input id="low_stock_threshold" type="number" name="low_stock_threshold" min="0" value="<?= e($value('low_stock_threshold', '5')) ?>">
                        </div>
                    </div>
                    <div class="field">
                        <label>Visibilité</label>
                        <label style="text-transform:none;font-weight:400;color:var(--ink);display:flex;gap:8px;align-items:center;margin-bottom:8px">
                            <input type="checkbox" name="is_active" value="1" style="width:18px;height:18px"
                                <?= ($product ? (int) $product['is_active'] : 1) ? 'checked' : '' ?>> Produit visible en boutique
                        </label>
                        <label style="text-transform:none;font-weight:400;color:var(--ink);display:flex;gap:8px;align-items:center;margin-bottom:8px">
                            <input type="checkbox" name="is_featured" value="1" style="width:18px;height:18px"
                                <?= ($product && (int) $product['is_featured']) ? 'checked' : '' ?>> Mettre en avant sur l'accueil
                        </label>
                        <label style="text-transform:none;font-weight:400;color:var(--ink);display:flex;gap:8px;align-items:center">
                            <input type="checkbox" name="is_new" value="1" style="width:18px;height:18px"
                                <?= ($product ? (int) $product['is_new'] : 1) ? 'checked' : '' ?>> Badge « Nouveau »
                        </label>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel__head"><h2>Photos</h2></div>
                <div class="panel__body">
                    <div class="field">
                        <label for="images">Ajouter des photos</label>
                        <input id="images" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple>
                        <p class="hint">JPG, PNG ou WEBP · 3 Mo max par image · 8 images maximum par envoi.</p>
                    </div>
                    <?php if ($images): ?>
                        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:12px">
                            <?php foreach ($images as $image): ?>
                                <div style="border:1px solid var(--line);border-radius:6px;padding:8px;text-align:center">
                                    <img src="<?= e(product_image($image['file_path'])) ?>" alt="" style="width:100%;height:90px;object-fit:cover;border-radius:4px">
                                    <?php if ((int) $image['is_primary']): ?>
                                        <div class="badge badge--gold" style="margin-top:6px">Principale</div>
                                    <?php else: ?>
                                        <button class="btn btn--ghost btn--sm" style="margin-top:6px;width:100%"
                                                type="submit" form="primary-<?= (int) $image['id'] ?>">Définir</button>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="hint">Aucune photo : l'image « photo à venir » est utilisée.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="panel">
                <div class="panel__head"><h2>Référencement (SEO)</h2></div>
                <div class="panel__body">
                    <div class="field">
                        <label for="meta_title">Titre SEO</label>
                        <input id="meta_title" type="text" name="meta_title" maxlength="200" value="<?= e($value('meta_title')) ?>">
                    </div>
                    <div class="field mb-0">
                        <label for="meta_description">Description SEO</label>
                        <textarea id="meta_description" name="meta_description" maxlength="300" rows="3"><?= e($value('meta_description')) ?></textarea>
                    </div>
                </div>
            </div>

            <button class="btn btn--primary btn--block" type="submit">Enregistrer le produit</button>
            <a class="btn btn--ghost btn--block" style="margin-top:8px" href="<?= admin_url('produits.php') ?>">Retour à la liste</a>
        </div>
    </div>
</form>

<?php foreach ($images as $image): ?>
    <?php if (!(int) $image['is_primary']): ?>
        <form id="primary-<?= (int) $image['id'] ?>" method="post" action="<?= admin_url('produit-edit.php?id=' . (int) $product['id']) ?>" class="hidden">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="set_primary">
            <input type="hidden" name="image_id" value="<?= (int) $image['id'] ?>">
        </form>
    <?php endif; ?>
    <form id="del-<?= (int) $image['id'] ?>" method="post" action="<?= admin_url('produit-edit.php?id=' . (int) $product['id']) ?>" class="hidden">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete_image">
        <input type="hidden" name="image_id" value="<?= (int) $image['id'] ?>">
    </form>
<?php endforeach; ?>

<?php if ($images): ?>
    <div class="panel">
        <div class="panel__head"><h2>Supprimer une photo</h2></div>
        <div class="panel__body">
            <div class="row-actions">
                <?php foreach ($images as $image): ?>
                    <button class="btn btn--ghost btn--sm" type="submit" form="del-<?= (int) $image['id'] ?>"
                            data-confirm="Supprimer cette photo ?">Supprimer <?= e(basename((string) $image['file_path'])) ?></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
