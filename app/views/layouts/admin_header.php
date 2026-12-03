<?php
use App\Services\Database;

$admin = \App\Services\Auth::admin();
$active = $meta['active'] ?? '';
$pendingOrders = (int) Database::value("SELECT COUNT(*) FROM orders WHERE status = 'pending'");
$awaitingPayments = (int) Database::value("SELECT COUNT(*) FROM payments WHERE status = 'awaiting_confirmation'");
$lowStock = (int) Database::value('SELECT COUNT(*) FROM products WHERE archived_at IS NULL AND stock_quantity <= low_stock_threshold');
$nav = [
    'dashboard'    => ['index.php', 'Tableau de bord'],
    'commandes'    => ['commandes.php', 'Commandes', $pendingOrders],
    'produits'     => ['produits.php', 'Produits'],
    'categories'   => ['categories.php', 'Catégories'],
    'stocks'       => ['stocks.php', 'Stocks', $lowStock],
    'paiements'    => ['paiements.php', 'Paiements', $awaitingPayments],
    'livraisons'   => ['livraisons.php', 'Livraisons'],
    'clients'      => ['clients.php', 'Clients'],
    'promotions'   => ['promotions.php', 'Promotions'],
    'statistiques' => ['statistiques.php', 'Statistiques'],
    'parametres'   => ['parametres.php', 'Paramètres'],
    'journal'      => ['journal.php', 'Journal'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($meta['title']) ?> — Administration <?= e(setting('shop_name', 'ZENABE SHOP')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
    <link rel="icon" href="<?= asset('assets/images/favicon.svg') ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar" id="adminSidebar">
        <a class="admin-brand" href="<?= admin_url('index.php') ?>">
            <strong><?= e(setting('shop_name', 'ZENABE SHOP')) ?></strong>
            <span>Administration</span>
        </a>
        <nav class="admin-nav">
            <span class="nav-section">Pilotage</span>
            <?php foreach ($nav as $key => [$file, $label, $count]): ?>
                <?php if ($key === 'produits'): ?><span class="nav-section">Catalogue</span><?php endif; ?>
                <?php if ($key === 'clients'): ?><span class="nav-section">Commercial</span><?php endif; ?>
                <?php if ($key === 'parametres'): ?><span class="nav-section">Système</span><?php endif; ?>
                <a class="<?= $active === $key ? 'is-active' : '' ?>" href="<?= admin_url($file) ?>">
                    <?= e($label) ?>
                    <?php if (!empty($count) && $count > 0): ?><span class="count"><?= (int) $count ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
            <span class="nav-section">Boutique</span>
            <a href="<?= url() ?>" target="_blank" rel="noopener">Voir la boutique ↗</a>
            <a href="<?= admin_url('logout.php') ?>">Déconnexion</a>
        </nav>
    </aside>

    <div class="admin-main">
        <div class="admin-topbar">
            <div style="display:flex;align-items:center;gap:12px">
                <button class="admin-burger" type="button" id="adminBurger" aria-label="Menu">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
                <strong style="font-family:var(--font-display);color:var(--bordeaux)"><?= e($meta['title']) ?></strong>
            </div>
            <div class="who">
                <?= e($admin['full_name'] ?? '') ?> · <?= e($admin['role'] === 'super_admin' ? 'Super administrateur' : 'Gestionnaire') ?>
            </div>
        </div>
        <div class="admin-content">
            <?php foreach (get_flashes() as $flash): ?>
                <div class="alert alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endforeach; ?>
