<?php
/** @var array $product @var array $images @var array $sizes @var array $colors @var array $related @var array $reviews */
$price = effective_price($product);
$discount = discount_percent($product);
$inStock = (int) $product['stock_quantity'] > 0;
$mainImage = $images[0]['file_path'] ?? null;
$totalReviews = count($reviews);
$avgRating = $totalReviews ? round(array_sum(array_column($reviews, 'rating')) / $totalReviews, 1) : 0;
?>
<section class="page-head">
    <div class="container">
        <nav class="breadcrumb" aria-label="Fil d'Ariane">
            <a href="<?= url() ?>">Accueil</a><span>/</span>
            <?php if (!empty($product['category_slug'])): ?>
                <a href="<?= url('categorie.php?slug=' . urlencode($product['category_slug'])) ?>"><?= e($product['category_name']) ?></a><span>/</span>
            <?php endif; ?>
            <?= e($product['name']) ?>
        </nav>
    </div>
</section>

<section class="section" style="padding-top:34px">
    <div class="container">
        <div class="product-detail">
            <div>
                <div class="gallery__main">
                    <img id="galleryMain" src="<?= e(product_image($mainImage)) ?>" alt="<?= e($product['name']) ?>" width="800" height="920">
                </div>
                <?php if (count($images) > 1): ?>
                    <div class="gallery__thumbs">
                        <?php foreach ($images as $index => $image): ?>
                            <button type="button" class="<?= $index === 0 ? 'is-active' : '' ?>" data-gallery-thumb
                                    data-src="<?= e(product_image($image['file_path'])) ?>" aria-label="Photo <?= $index + 1 ?>">
                                <img src="<?= e(product_image($image['file_path'])) ?>" alt="<?= e($image['alt_text'] ?: $product['name']) ?>" loading="lazy">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="product-info">
                <span class="product-info__ref">Réf. <?= e($product['reference']) ?></span>
                <h1><?= e($product['name']) ?></h1>
                <?php if ($totalReviews): ?>
                    <div class="small"><span class="review__stars"><?= str_repeat('★', (int) round($avgRating)) ?></span>
                        <?= e($avgRating) ?>/5 — <?= $totalReviews ?> avis</div>
                <?php endif; ?>

                <div class="product-info__price">
                    <span class="price"><?= money($price) ?></span>
                    <?php if ($discount > 0): ?>
                        <span class="price--old"><?= money((float) $product['price']) ?></span>
                        <span class="badge badge--danger">-<?= $discount ?>%</span>
                    <?php endif; ?>
                </div>

                <?php $stockInfo = stock_label((int) $product['stock_quantity']); ?>
                <p><span class="badge <?= e($stockInfo[1]) ?>"><?= e($stockInfo[0]) ?></span></p>

                <?php if ($product['short_description']): ?>
                    <p class="muted"><?= e($product['short_description']) ?></p>
                <?php endif; ?>

                <form method="post" action="<?= url('panier.php?action=ajouter') ?>" id="productForm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">

                    <?php if ($sizes): ?>
                        <div class="option-row">
                            <span class="label">Taille</span>
                            <div class="size-grid" id="sizeGrid">
                                <?php foreach ($sizes as $index => $size): ?>
                                    <button type="button" class="size-btn <?= $index === 0 && (int) $size['stock_quantity'] > 0 ? 'is-active' : '' ?>"
                                            data-size="<?= e($size['size']) ?>"
                                            <?= (int) $size['stock_quantity'] <= 0 ? 'disabled' : '' ?>>
                                        <?= e($size['size']) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <input type="hidden" name="size" id="sizeInput" value="<?= e($sizes[0]['size'] ?? '') ?>">
                        </div>
                    <?php endif; ?>

                    <?php if ($colors): ?>
                        <div class="option-row">
                            <span class="label">Couleur</span>
                            <div class="chip-row" id="colorGrid">
                                <?php foreach ($colors as $index => $color): ?>
                                    <button type="button" class="chip <?= $index === 0 ? 'is-active' : '' ?>" data-color="<?= e($color['color_name']) ?>">
                                        <span class="color-dot" style="background:<?= e($color['color_hex'] ?: '#ccc') ?>"></span>
                                        <?= e($color['color_name']) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <input type="hidden" name="color" id="colorInput" value="<?= e($colors[0]['color_name'] ?? '') ?>">
                        </div>
                    <?php endif; ?>

                    <div class="option-row">
                        <span class="label">Quantité</span>
                        <div class="qty">
                            <button type="button" data-qty="-1" aria-label="Diminuer">−</button>
                            <input type="number" name="quantity" id="qtyInput" value="1" min="1" max="<?= max(1, (int) $product['stock_quantity']) ?>" inputmode="numeric">
                            <button type="button" data-qty="1" aria-label="Augmenter">+</button>
                        </div>
                    </div>

                    <div class="product-actions">
                        <button class="btn btn--primary" type="submit" <?= !$inStock ? 'disabled' : '' ?>>Ajouter au panier</button>
                        <button class="btn btn--gold" type="submit" name="buy_now" value="1" <?= !$inStock ? 'disabled' : '' ?>>Acheter maintenant</button>
                    </div>
                </form>

                <dl class="product-meta">
                    <div><dt>Référence</dt><dd><?= e($product['reference']) ?></dd></div>
                    <div><dt>Catégorie</dt><dd><?= e($product['category_name'] ?? '—') ?></dd></div>
                    <div><dt>Disponibilité</dt><dd><?= (int) $product['stock_quantity'] ?> en stock</dd></div>
                    <div><dt>Livraison</dt><dd><?= e(setting('delivery_notice', 'Ouagadougou et tout le Burkina Faso')) ?></dd></div>
                    <div><dt>Paiement</dt><dd>À la livraison · Orange Money · Moov Money</dd></div>
                </dl>
            </div>
        </div>

        <div class="tabs">
            <div class="tab-nav" role="tablist">
                <button class="is-active" data-tab="desc" role="tab">Description</button>
                <button data-tab="avis" role="tab">Avis (<?= $totalReviews ?>)</button>
                <button data-tab="livraison" role="tab">Livraison &amp; paiement</button>
            </div>
            <div class="tab-panel is-active" id="tab-desc">
                <?= $product['description'] ? nl2br(e($product['description'])) : '<p class="muted">Description à venir.</p>' ?>
            </div>
            <div class="tab-panel" id="tab-avis">
                <?php if ($reviews): ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="review">
                            <div class="review__stars"><?= str_repeat('★', (int) $review['rating']) . str_repeat('☆', 5 - (int) $review['rating']) ?></div>
                            <strong><?= e($review['author_name']) ?></strong>
                            <span class="small muted"> — <?= e(fr_date($review['created_at'])) ?></span>
                            <p class="mb-0"><?= nl2br(e($review['comment'])) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="muted">Aucun avis publié pour cet article pour le moment.</p>
                <?php endif; ?>

                <form method="post" action="<?= url('produit.php?slug=' . urlencode($product['slug'])) ?>" class="mt-3" style="max-width:520px">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="review">
                    <h3>Laisser un avis</h3>
                    <p class="small muted">Votre avis sera publié après validation par la boutique.</p>
                    <div class="field">
                        <label for="author_name">Votre nom</label>
                        <input id="author_name" type="text" name="author_name" required maxlength="120" value="<?= e(old('author_name')) ?>">
                    </div>
                    <div class="field">
                        <label for="rating">Note</label>
                        <select id="rating" name="rating">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <option value="<?= $i ?>"><?= str_repeat('★', $i) ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="comment">Votre commentaire</label>
                        <textarea id="comment" name="comment" required maxlength="1000"></textarea>
                    </div>
                    <button class="btn btn--primary" type="submit">Envoyer mon avis</button>
                </form>
            </div>
            <div class="tab-panel" id="tab-livraison">
                <p><?= nl2br(e(setting('delivery_info', 'Livraison à domicile ou en point de retrait à Ouagadougou sous 24 à 72 heures. Paiement à la livraison, Orange Money ou Moov Money.'))) ?></p>
                <ul class="small" style="display:grid;gap:6px">
                    <li>· Les frais de livraison sont calculés selon votre zone à l'étape de la commande.</li>
                    <li>· Une confirmation vous est envoyée par téléphone ou WhatsApp.</li>
                    <li>· <?= e(setting('return_policy', 'Échange sous 48h si article non porté')) ?></li>
                </ul>
            </div>
        </div>

        <?php if ($related): ?>
            <div class="mt-3" style="margin-top:56px">
                <div class="section__head"><div><span class="eyebrow">Vous aimerez aussi</span><h2>Articles similaires</h2></div></div>
                <div class="product-grid">
                    <?php foreach ($related as $product): ?>
                        <?php require BASE_PATH . '/app/views/partials/product_card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
