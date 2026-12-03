<?php
/** @var array $product */
$price = effective_price($product);
$discount = discount_percent($product);
$inStock = (int) $product['stock_quantity'] > 0;
?>
<article class="product-card">
    <a class="product-card__media" href="<?= url('produit.php?slug=' . urlencode($product['slug'])) ?>">
        <img src="<?= e(product_image($product['primary_image'] ?? null)) ?>"
             alt="<?= e($product['name']) ?>" loading="lazy" width="600" height="800">
        <span class="product-card__flags">
            <?php if ($discount > 0): ?><span class="badge badge--danger">-<?= $discount ?>%</span><?php endif; ?>
            <?php if (!empty($product['is_new'])): ?><span class="badge badge--gold">Nouveau</span><?php endif; ?>
        </span>
        <?php if (!$inStock): ?><span class="product-card__out">Rupture de stock</span><?php endif; ?>
    </a>
    <div class="product-card__body">
        <span class="product-card__cat"><?= e($product['category_name'] ?? 'Boutique') ?></span>
        <h3 class="product-card__name">
            <a href="<?= url('produit.php?slug=' . urlencode($product['slug'])) ?>"><?= e($product['name']) ?></a>
        </h3>
        <div class="product-card__price">
            <span class="price"><?= money($price) ?></span>
            <?php if ($discount > 0): ?><span class="price--old"><?= money((float) $product['price']) ?></span><?php endif; ?>
        </div>
    </div>
</article>
