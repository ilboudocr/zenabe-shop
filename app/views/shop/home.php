<?php
/** @var array $newArrivals @var array $featured @var array $onSale @var array $categories @var array $reviews */
$heroImage = setting('hero_image', '');
?>
<section class="hero">
    <div class="container hero__inner">
        <div class="hero__content">
            <span class="hero__badge"><?= e(setting('hero_badge', 'Nouvelle collection')) ?></span>
            <h1><?= e(setting('hero_title', 'L\'élégance qui vous ressemble')) ?></h1>
            <p class="hero__lead"><?= e(setting('hero_text', 'Des pièces choisies avec soin pour la femme, l\'homme et l\'enfant. Livraison rapide à Ouagadougou et partout au Burkina Faso.')) ?></p>
            <div class="hero__actions">
                <a class="btn btn--gold" href="<?= url('produits.php') ?>">Découvrir la boutique</a>
                <a class="btn btn--outline" style="border-color:rgba(255,255,255,.5);color:#fff" href="<?= url('produits.php?new=1') ?>">Les nouveautés</a>
            </div>
        </div>
        <?php if ($heroImage): ?>
            <div class="hero__media">
                <img src="<?= e(product_image($heroImage)) ?>" alt="<?= e(setting('shop_name', 'ZENABE SHOP')) ?>" width="800" height="1000">
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="usp">
    <div class="container" style="display:contents">
        <div class="usp__item">
            <svg viewBox="0 0 24 24"><path d="M3 7h11v9H3z"/><path d="M14 10h4l3 3v3h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17.5" cy="18" r="1.6"/></svg>
            <div><strong>Livraison rapide</strong><span><?= e(setting('delivery_notice', 'Ouagadougou et tout le Burkina')) ?></span></div>
        </div>
        <div class="usp__item">
            <svg viewBox="0 0 24 24"><path d="M12 3l7 3v6c0 4.2-2.9 7.6-7 9-4.1-1.4-7-4.8-7-9V6l7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
            <div><strong>Paiement sécurisé</strong><span>À la livraison, Orange ou Moov Money</span></div>
        </div>
        <div class="usp__item">
            <svg viewBox="0 0 24 24"><path d="M20 12a8 8 0 1 1-3-6.2"/><path d="M20 4v4h-4"/></svg>
            <div><strong>Échange simple</strong><span><?= e(setting('return_policy', 'Échange sous 48h si article non porté')) ?></span></div>
        </div>
        <div class="usp__item">
            <svg viewBox="0 0 24 24"><path d="M21 15a3 3 0 0 1-3 3H8l-5 3V6a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3z"/></svg>
            <div><strong>Conseil personnalisé</strong><span>Une question ? Écrivez-nous sur WhatsApp</span></div>
        </div>
    </div>
</div>

<?php if ($categories): ?>
<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <span class="eyebrow">Nos univers</span>
                <h2>Parcourir par catégorie</h2>
            </div>
            <a class="btn btn--ghost btn--sm" href="<?= url('produits.php') ?>">Tout le catalogue</a>
        </div>
        <div class="cat-grid">
            <?php foreach ($categories as $category): ?>
                <a class="cat-card" href="<?= url('categorie.php?slug=' . urlencode($category['slug'])) ?>">
                    <img src="<?= e(product_image($category['image'] ?? null)) ?>" alt="<?= e($category['name']) ?>" loading="lazy" width="500" height="625">
                    <div class="cat-card__body">
                        <h3><?= e($category['name']) ?></h3>
                        <span><?= (int) $category['product_count'] ?> article<?= (int) $category['product_count'] > 1 ? 's' : '' ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($newArrivals): ?>
<section class="section section--cream">
    <div class="container">
        <div class="section__head">
            <div>
                <span class="eyebrow">Fraîchement arrivé</span>
                <h2>Nouveautés</h2>
                <p>Les dernières pièces disponibles en boutique.</p>
            </div>
            <a class="btn btn--ghost btn--sm" href="<?= url('produits.php?new=1') ?>">Voir tout</a>
        </div>
        <div class="product-grid">
            <?php foreach ($newArrivals as $product): ?>
                <?php require BASE_PATH . '/app/views/partials/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($featured): ?>
<section class="section">
    <div class="container">
        <div class="section__head">
            <div>
                <span class="eyebrow">Sélection de la boutique</span>
                <h2>Les incontournables</h2>
            </div>
        </div>
        <div class="product-grid">
            <?php foreach ($featured as $product): ?>
                <?php require BASE_PATH . '/app/views/partials/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($onSale): ?>
<section class="section section--cream">
    <div class="container">
        <div class="section__head">
            <div>
                <span class="eyebrow">Bonnes affaires</span>
                <h2>Promotions en cours</h2>
            </div>
            <a class="btn btn--ghost btn--sm" href="<?= url('produits.php?sale=1') ?>">Toutes les promotions</a>
        </div>
        <div class="product-grid">
            <?php foreach ($onSale as $product): ?>
                <?php require BASE_PATH . '/app/views/partials/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <div style="display:grid;gap:26px;grid-template-columns:1fr">
            <div>
                <span class="eyebrow">La maison</span>
                <h2><?= e(setting('shop_name', 'ZENABE SHOP')) ?></h2>
                <p class="muted" style="max-width:62ch"><?= nl2br(e(setting('about_text', 'ZENABE SHOP sélectionne des vêtements et accessoires pour toute la famille, avec un soin particulier apporté à la qualité des tissus et à l\'élégance des coupes. Chaque commande est préparée avec attention depuis Ouagadougou.'))) ?></p>
                <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:18px">
                    <a class="btn btn--primary" href="<?= url('produits.php') ?>">Commander maintenant</a>
                    <a class="btn btn--outline" href="<?= url('contact.php') ?>">Poser une question</a>
                </div>
            </div>
            <div class="filters">
                <h4 style="margin-bottom:12px">Livraison &amp; paiement</h4>
                <p class="small mb-2"><?= e(setting('delivery_info', 'Livraison à domicile ou en point de retrait à Ouagadougou sous 24 à 72 heures. Paiement à la livraison, Orange Money ou Moov Money.')) ?></p>
                <ul class="small" style="display:grid;gap:8px">
                    <li>· <?= e(setting('delivery_notice', 'Ouagadougou et tout le Burkina Faso')) ?></li>
                    <li>· Frais de livraison calculés automatiquement selon votre zone</li>
                    <li>· Confirmation par téléphone ou WhatsApp</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<?php if ($reviews): ?>
<section class="section section--cream">
    <div class="container">
        <div class="section__head">
            <div>
                <span class="eyebrow">Elles et ils ont commandé</span>
                <h2>Avis des clients</h2>
            </div>
        </div>
        <div style="display:grid;gap:18px;grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
            <?php foreach ($reviews as $review): ?>
                <div style="background:#fff;border:1px solid var(--line);border-radius:var(--radius-lg);padding:20px">
                    <div class="review__stars"><?= str_repeat('★', (int) $review['rating']) . str_repeat('☆', 5 - (int) $review['rating']) ?></div>
                    <p style="margin:10px 0 8px">« <?= e($review['comment']) ?> »</p>
                    <span class="small muted"><?= e($review['author_name']) ?> — <?= e($review['product_name'] ?? '') ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
