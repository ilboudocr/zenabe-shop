<?php
/** @var array $items @var float $subtotal @var ?array $coupon */
$zones = \App\Services\DeliveryService::zones();
$minFee = $zones ? min(array_map(static fn ($z) => (float) $z['fee'], $zones)) : (float) setting('default_delivery_fee', 0);
$discount = $coupon['discount'] ?? 0.0;
?>
<section class="page-head">
    <div class="container">
        <nav class="breadcrumb"><a href="<?= url() ?>">Accueil</a><span>/</span>Panier</nav>
        <h1 style="margin:0">Mon panier</h1>
    </div>
</section>

<section class="section" style="padding-top:34px">
    <div class="container">
        <?php if (!$items): ?>
            <div class="empty-state">
                <h3>Votre panier est vide</h3>
                <p>Parcourez la boutique et ajoutez vos articles préférés.</p>
                <a class="btn btn--primary mt-2" href="<?= url('produits.php') ?>">Découvrir la boutique</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div>
                    <?php foreach ($items as $item): ?>
                        <div class="cart-item">
                            <a href="<?= url('produit.php?slug=' . urlencode($item['slug'])) ?>">
                                <img class="cart-item__img" src="<?= e(product_image($item['image'])) ?>" alt="<?= e($item['name']) ?>" loading="lazy">
                            </a>
                            <div>
                                <a class="cart-item__title" href="<?= url('produit.php?slug=' . urlencode($item['slug'])) ?>"><?= e($item['name']) ?></a>
                                <div class="cart-item__opts">
                                    Réf. <?= e($item['reference']) ?>
                                    <?php if ($item['size']): ?> · Taille <?= e($item['size']) ?><?php endif; ?>
                                    <?php if ($item['color']): ?> · <?= e($item['color']) ?><?php endif; ?>
                                </div>
                                <?php if (!(int) $item['is_active'] || $item['archived_at']): ?>
                                    <p class="field-error">Cet article n'est plus disponible. Merci de le retirer.</p>
                                <?php endif; ?>
                                <div class="cart-item__row">
                                    <form method="post" action="<?= url('panier.php?action=modifier') ?>" style="display:flex;gap:8px;align-items:center">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                        <div class="qty">
                                            <button type="button" data-qty="-1" aria-label="Diminuer">−</button>
                                            <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="1"
                                                   max="<?= max(1, (int) $item['stock_quantity']) ?>" inputmode="numeric" data-auto-submit>
                                            <button type="button" data-qty="1" aria-label="Augmenter">+</button>
                                        </div>
                                        <button class="btn btn--ghost btn--sm" type="submit">Mettre à jour</button>
                                    </form>
                                    <div style="display:flex;align-items:center;gap:14px">
                                        <strong class="price"><?= money((float) $item['line_total']) ?></strong>
                                        <form method="post" action="<?= url('panier.php?action=supprimer') ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                            <button class="link-danger" type="submit" data-confirm="Retirer cet article du panier ?">Retirer</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:18px">
                        <a class="btn btn--ghost" href="<?= url('produits.php') ?>">Continuer mes achats</a>
                        <form method="post" action="<?= url('panier.php?action=vider') ?>">
                            <?= csrf_field() ?>
                            <button class="link-danger" type="submit" data-confirm="Vider entièrement le panier ?">Vider le panier</button>
                        </form>
                    </div>
                </div>

                <aside class="summary">
                    <h3 style="margin-top:0">Récapitulatif</h3>
                    <div class="summary__row"><span>Sous-total</span><span><?= money($subtotal) ?></span></div>
                    <?php if ($discount > 0): ?>
                        <div class="summary__row" style="color:var(--success)"><span>Remise (<?= e($coupon['coupon']['code']) ?>)</span><span>-<?= money($discount) ?></span></div>
                    <?php endif; ?>
                    <div class="summary__row"><span>Livraison</span><span>à partir de <?= money($minFee) ?></span></div>
                    <div class="summary__row summary__row--total"><span>Total estimé</span><span><?= money(max(0, $subtotal - $discount + $minFee)) ?></span></div>
                    <p class="summary__note">Les frais de livraison définitifs sont calculés selon votre zone à l'étape suivante.</p>

                    <form method="post" action="<?= url('panier.php?action=coupon') ?>" class="mt-2">
                        <?= csrf_field() ?>
                        <label class="label" for="coupon">Code promotionnel</label>
                        <div style="display:flex;gap:8px">
                            <input id="coupon" type="text" name="coupon" placeholder="EX : ZENABE10" value="<?= e($coupon['coupon']['code'] ?? '') ?>" maxlength="40">
                            <button class="btn btn--ghost" type="submit">OK</button>
                        </div>
                        <?php if (!empty($coupon['message'])): ?>
                            <p class="small" style="color:<?= $coupon['valid'] ? 'var(--success)' : 'var(--danger)' ?>;margin-top:8px"><?= e($coupon['message']) ?></p>
                        <?php endif; ?>
                    </form>

                    <a class="btn btn--primary btn--block mt-2" href="<?= url('commande.php') ?>">Passer la commande</a>
                    <p class="summary__note">Paiement à la livraison, Orange Money ou Moov Money.</p>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>
