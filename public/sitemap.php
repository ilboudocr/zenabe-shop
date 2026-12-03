<?php
/** Sitemap XML dynamique (produits, catégories, pages fixes). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Models\Category;
use App\Services\Database;

header('Content-Type: application/xml; charset=UTF-8');
$base = rtrim((string) config('app.url'), '/');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

$pages = [
    ['loc' => $base . '/', 'priority' => '1.0', 'freq' => 'daily'],
    ['loc' => $base . '/produits.php', 'priority' => '0.9', 'freq' => 'daily'],
    ['loc' => $base . '/produits.php?new=1', 'priority' => '0.8', 'freq' => 'daily'],
    ['loc' => $base . '/produits.php?sale=1', 'priority' => '0.8', 'freq' => 'daily'],
    ['loc' => $base . '/contact.php', 'priority' => '0.5', 'freq' => 'monthly'],
    ['loc' => $base . '/suivi.php', 'priority' => '0.4', 'freq' => 'monthly'],
];
foreach ($pages as $p) {
    echo "  <url><loc>" . htmlspecialchars($p['loc'], ENT_XML1) . "</loc>"
        . "<changefreq>{$p['freq']}</changefreq><priority>{$p['priority']}</priority></url>\n";
}

foreach (Category::all() as $category) {
    $loc = $base . '/categorie.php?slug=' . urlencode($category['slug']);
    echo "  <url><loc>" . htmlspecialchars($loc, ENT_XML1) . "</loc>"
        . "<changefreq>weekly</changefreq><priority>0.7</priority></url>\n";
}

$products = Database::fetchAll(
    'SELECT slug, updated_at FROM products WHERE is_active = 1 AND archived_at IS NULL ORDER BY updated_at DESC LIMIT 5000'
);
foreach ($products as $product) {
    $loc = $base . '/produit.php?slug=' . urlencode($product['slug']);
    $lastmod = date('Y-m-d', strtotime((string) $product['updated_at']));
    echo "  <url><loc>" . htmlspecialchars($loc, ENT_XML1) . "</loc>"
        . "<lastmod>{$lastmod}</lastmod><changefreq>weekly</changefreq><priority>0.6</priority></url>\n";
}

echo '</urlset>';
