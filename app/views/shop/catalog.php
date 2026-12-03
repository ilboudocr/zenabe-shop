<?php
/** @var array $result @var array $params @var array $categories @var ?array $category @var array $sizes @var array $colors */
$activeFilters = array_filter([
    'q' => $params['q'] ?? '', 'categorie' => $params['categorie'] ?? '',
    'taille' => $params['taille'] ?? '', 'couleur' => $params['couleur'] ?? '',
    'min' => $params['min'] ?? '', 'max' => $params['max'] ?? '',
    'new' => $params['new'] ?? '', 'sale' => $params['sale'] ?? '',
]);
?>
<section class="page-head">
    <div class="container">
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <a href="<?= url() ?>">Accueil</a><span>/</span>
            <?php if ($category): ?>
                <a href="<?= url('produits.php') ?>">Boutique</a><span>/</span><?= e($category['name']) ?>
            <?php else: ?>Boutique<?php endif; ?>
        </nav>
        <h1 style="margin-bottom:6px"><?= $category ? e($category['name']) : (!empty($params['q']) ? 'Recherche : ' . e($params['q']) : 'Toute la boutique') ?></h1>
        <p class="muted mb-0">
            <?php if ($category && $category['description']): ?>
                <?= e($category['description']) ?>
            <?php else: ?>
                <?= (int) $result['total'] ?> article<?= (int) $result['total'] > 1 ? 's' : '' ?> disponible<?= (int) $result['total'] > 1 ? 's' : '' ?>
            <?php endif; ?>
        </p>
    </div>
</section>

<section class="section" style="padding-top:34px">
    <div class="container">
        <div class="catalog-layout">
            <aside>
                <form class="filters" method="get" action="<?= url('produits.php') ?>" id="filterForm">
                    <?php if ($category): ?><input type="hidden" name="categorie" value="<?= e($category['slug']) ?>"><?php endif; ?>
                    <div class="filters__group">
                        <h4>Recherche</h4>
                        <input type="search" name="q" value="<?= e($params['q'] ?? '') ?>" placeholder="Nom ou référence">
                    </div>
                    <div class="filters__group">
                        <h4>Catégories</h4>
                        <ul style="display:grid;gap:8px">
                            <li><a class="small" style="<?= empty($params['categorie']) ? 'color:var(--bordeaux);font-weight:600' : '' ?>" href="<?= url('produits.php') ?>">Toutes les catégories</a></li>
                            <?php foreach ($categories as $cat): ?>
                                <li>
                                    <a class="small" style="<?= (($params['categorie'] ?? '') === $cat['slug']) ? 'color:var(--bordeaux);font-weight:600' : '' ?>"
                                       href="<?= url('categorie.php?slug=' . urlencode($cat['slug'])) ?>"><?= e($cat['name']) ?> <span class="muted">(<?= (int) $cat['product_count'] ?>)</span></a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <?php if ($sizes): ?>
                    <div class="filters__group">
                        <h4>Tailles</h4>
                        <div class="chip-row">
                            <?php foreach ($sizes as $size): ?>
                                <label class="chip <?= (($params['taille'] ?? '') === $size) ? 'is-active' : '' ?>">
                                    <input type="radio" name="taille" value="<?= e($size) ?>" class="sr-only" <?= (($params['taille'] ?? '') === $size) ? 'checked' : '' ?>>
                                    <?= e($size) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php if ($colors): ?>
                    <div class="filters__group">
                        <h4>Couleurs</h4>
                        <div class="chip-row">
                            <?php foreach ($colors as $color): ?>
                                <label class="chip <?= (($params['couleur'] ?? '') === $color['color_name']) ? 'is-active' : '' ?>" title="<?= e($color['color_name']) ?>">
                                    <input type="radio" name="couleur" value="<?= e($color['color_name']) ?>" class="sr-only" <?= (($params['couleur'] ?? '') === $color['color_name']) ? 'checked' : '' ?>>
                                    <span class="color-dot" style="background:<?= e($color['color_hex'] ?: '#ccc') ?>"></span>
                                    <?= e($color['color_name']) ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="filters__group">
                        <h4>Prix (FCFA)</h4>
                        <div style="display:flex;gap:8px">
                            <input type="number" name="min" min="0" step="500" placeholder="Min" value="<?= e($params['min'] ?? '') ?>">
                            <input type="number" name="max" min="0" step="500" placeholder="Max" value="<?= e($params['max'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="filters__group">
                        <h4>Filtres rapides</h4>
                        <label class="checkbox mb-2"><input type="checkbox" name="new" value="1" <?= !empty($params['new']) ? 'checked' : '' ?>> Nouveautés uniquement</label>
                        <label class="checkbox"><input type="checkbox" name="sale" value="1" <?= !empty($params['sale']) ? 'checked' : '' ?>> En promotion</label>
                    </div>
                    <button class="btn btn--primary btn--block mt-2" type="submit">Appliquer les filtres</button>
                    <?php if ($activeFilters): ?>
                        <a class="btn btn--ghost btn--block mt-2" href="<?= url('produits.php') ?>">Réinitialiser</a>
                    <?php endif; ?>
                </form>
            </aside>

            <div>
                <div class="catalog-toolbar">
                    <span class="small muted"><?= (int) $result['total'] ?> résultat<?= (int) $result['total'] > 1 ? 's' : '' ?></span>
                    <form method="get" action="<?= url('produits.php') ?>" style="display:flex;gap:8px;align-items:center">
                        <?php foreach ($params as $key => $value): ?>
                            <?php if ($key !== 'sort' && $key !== 'page' && $value !== '' && $value !== null): ?>
                                <input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <label class="small muted" for="sort">Trier</label>
                        <select id="sort" name="sort" onchange="this.form.submit()" style="width:auto">
                            <?php foreach (\App\Models\Product::SORTS as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= ($params['sort'] ?? 'recent') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>

                <?php if ($result['items']): ?>
                    <div class="product-grid">
                        <?php foreach ($result['items'] as $product): ?>
                            <?php require BASE_PATH . '/app/views/partials/product_card.php'; ?>
                        <?php endforeach; ?>
                    </div>
                    <?php require BASE_PATH . '/app/views/partials/pagination.php'; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>Aucun article ne correspond</h3>
                        <p>Essayez d'élargir votre recherche ou de retirer certains filtres.</p>
                        <a class="btn btn--primary mt-2" href="<?= url('produits.php') ?>">Voir tout le catalogue</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
