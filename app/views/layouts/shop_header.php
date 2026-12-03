<?php
use App\Models\Category;
use App\Services\Auth;
use App\Services\Cart;

$shopName    = setting('shop_name', 'ZENABE SHOP');
$slogan      = setting('shop_slogan', 'Votre style, votre élégance.');
$logo        = setting('logo', '');
$categories  = Category::all();
$customer    = Auth::customer();
$cartCount   = Cart::count();
$currentPath = basename(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: 'index.php');
$currentSlug = $_GET['slug'] ?? ($_GET['categorie'] ?? '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php $fullTitle = str_contains((string) $meta['title'], (string) $shopName) ? $meta['title'] : $meta['title'] . ' — ' . $shopName; ?>
    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e($meta['description']) ?>">
    <link rel="canonical" href="<?= e($meta['canonical']) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e($shopName) ?>">
    <meta property="og:title" content="<?= e($meta['title']) ?>">
    <meta property="og:description" content="<?= e($meta['description']) ?>">
    <meta property="og:url" content="<?= e($meta['canonical']) ?>">
    <?php if (!empty($meta['og_image'])): ?>
        <meta property="og:image" content="<?= e($meta['og_image']) ?>">
        <meta name="twitter:card" content="summary_large_image">
    <?php endif; ?>
    <meta name="theme-color" content="<?= e(setting('color_primary', '#511F32')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;1,500&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <link rel="icon" href="<?= $logo ? e(product_image($logo)) : asset('assets/images/favicon.svg') ?>">
    <style>
        :root {
            --bordeaux: <?= e(setting('color_primary', '#511F32')) ?>;
            --cream: <?= e(setting('color_secondary', '#F7F0E7')) ?>;
            --gold: <?= e(setting('color_accent', '#C6A56A')) ?>;
        }
    </style>
</head>
<body class="<?= e($meta['body_class'] ?? '') ?>">
<a href="#main" class="sr-only">Aller au contenu principal</a>

<div class="topbar">
    <div class="container topbar__inner">
        <span><?= e(setting('delivery_notice', 'Livraison à Ouagadougou et dans tout le Burkina Faso')) ?></span>
        <div class="topbar__right">
            <?php if ($phone = setting('phone', '')): ?>
                <a href="tel:<?= e(preg_replace('/\s+/', '', $phone)) ?>"><?= e($phone) ?></a>
            <?php endif; ?>
            <a href="<?= url('contact.php') ?>">Nous contacter</a>
        </div>
    </div>
</div>

<header class="site-header">
    <div class="container site-header__inner">
        <a class="brand" href="<?= url() ?>">
            <?php if ($logo): ?>
                <img class="brand__logo" src="<?= e(product_image($logo)) ?>" alt="<?= e($shopName) ?>">
            <?php else: ?>
                <span class="brand__text">
                    <span class="brand__name"><?= e($shopName) ?></span>
                    <span class="brand__slogan"><?= e($slogan) ?></span>
                </span>
            <?php endif; ?>
        </a>

        <form class="header-search" action="<?= url('produits.php') ?>" method="get" role="search">
            <label class="sr-only" for="header-q">Rechercher un article</label>
            <input id="header-q" type="search" name="q" placeholder="Rechercher un article, une référence…" value="<?= e($_GET['q'] ?? '') ?>">
            <button type="submit" aria-label="Rechercher">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </button>
        </form>

        <div class="header-actions">
            <a class="icon-btn" href="<?= url('compte.php') ?>">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/></svg>
                <span><?= $customer ? 'Mon compte' : 'Connexion' ?></span>
            </a>
            <a class="icon-btn cart-link" href="<?= url('panier.php') ?>">
                <svg viewBox="0 0 24 24"><path d="M6 7h12l-1.5 12h-9L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                <span>Panier</span>
                <?php if ($cartCount > 0): ?><span class="cart-count"><?= $cartCount ?></span><?php endif; ?>
            </a>
            <button class="icon-btn burger" type="button" data-menu-open aria-label="Ouvrir le menu">
                <svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                <span>Menu</span>
            </button>
        </div>
    </div>

    <nav class="main-nav" aria-label="Navigation principale">
        <div class="container">
            <ul class="main-nav__list">
                <li><a class="<?= $currentPath === 'index.php' ? 'is-active' : '' ?>" href="<?= url() ?>">Accueil</a></li>
                <?php foreach ($categories as $category): ?>
                    <li>
                        <a class="<?= ($currentPath === 'categorie.php' && $currentSlug === $category['slug']) ? 'is-active' : '' ?>"
                           href="<?= url('categorie.php?slug=' . urlencode($category['slug'])) ?>"><?= e($category['name']) ?></a>
                    </li>
                <?php endforeach; ?>
                <li><a class="<?= ($currentPath === 'produits.php' && isset($_GET['new'])) ? 'is-active' : '' ?>" href="<?= url('produits.php?new=1') ?>">Nouveautés</a></li>
                <li><a class="is-promo <?= ($currentPath === 'produits.php' && isset($_GET['sale'])) ? 'is-active' : '' ?>" href="<?= url('produits.php?sale=1') ?>">Promotions</a></li>
                <li><a class="<?= $currentPath === 'contact.php' ? 'is-active' : '' ?>" href="<?= url('contact.php') ?>">Contact</a></li>
            </ul>
        </div>
    </nav>
</header>

<div class="mobile-menu" id="mobileMenu" hidden>
    <div class="mobile-menu__overlay" data-menu-close></div>
    <div class="mobile-menu__panel" role="dialog" aria-modal="true" aria-label="Menu">
        <div class="mobile-menu__head">
            <strong style="font-family:var(--font-display);letter-spacing:.1em;color:var(--bordeaux)"><?= e($shopName) ?></strong>
            <button class="icon-btn" type="button" data-menu-close aria-label="Fermer le menu">
                <svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <form action="<?= url('produits.php') ?>" method="get" role="search" class="mb-3">
            <input type="search" name="q" placeholder="Rechercher…" value="<?= e($_GET['q'] ?? '') ?>">
        </form>
        <ul class="mobile-menu__list">
            <li><a href="<?= url() ?>">Accueil</a></li>
            <?php foreach ($categories as $category): ?>
                <li><a href="<?= url('categorie.php?slug=' . urlencode($category['slug'])) ?>"><?= e($category['name']) ?></a></li>
            <?php endforeach; ?>
            <li><a href="<?= url('produits.php?new=1') ?>">Nouveautés</a></li>
            <li><a href="<?= url('produits.php?sale=1') ?>">Promotions</a></li>
            <li><a href="<?= url('suivi.php') ?>">Suivre ma commande</a></li>
            <li><a href="<?= url('contact.php') ?>">Contact</a></li>
        </ul>
        <div class="mobile-menu__foot">
            <a class="btn btn--primary btn--block" href="<?= url('compte.php') ?>"><?= $customer ? 'Mon compte' : 'Se connecter' ?></a>
            <?php if ($whatsapp = setting('whatsapp', '')): ?>
                <a class="btn btn--outline btn--block" href="https://wa.me/<?= e(preg_replace('/\D+/', '', $whatsapp)) ?>" target="_blank" rel="noopener">WhatsApp</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php $flashes = get_flashes(); ?>
<?php if ($flashes): ?>
    <div class="flash-stack" aria-live="polite">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash flash--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main id="main">
