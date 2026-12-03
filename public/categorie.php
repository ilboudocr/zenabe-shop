<?php
/** Page d'une catégorie (URL propre : categorie.php?slug=...). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Models\Category;
use App\Models\Product;

$slug = trim((string) ($_GET['slug'] ?? ''));
$category = $slug !== '' ? Category::findBySlug($slug) : null;

if (!$category) {
    error_page(404, 'Catégorie introuvable', 'Cette catégorie n\'existe pas ou n\'est plus disponible.');
    exit;
}

$page = max(1, (int) ($_GET['page'] ?? 1));
$sort = (string) ($_GET['sort'] ?? 'recent');
if (!array_key_exists($sort, Product::SORTS)) {
    $sort = 'recent';
}

$params = [
    'q'         => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
    'categorie' => $category['slug'],
    'taille'    => mb_substr(trim((string) ($_GET['taille'] ?? '')), 0, 20),
    'couleur'   => mb_substr(trim((string) ($_GET['couleur'] ?? '')), 0, 60),
    'min'       => is_numeric($_GET['min'] ?? null) ? (string) max(0, (float) $_GET['min']) : '',
    'max'       => is_numeric($_GET['max'] ?? null) ? (string) max(0, (float) $_GET['max']) : '',
    'new'       => isset($_GET['new']) ? '1' : '',
    'sale'      => isset($_GET['sale']) ? '1' : '',
    'sort'      => $sort,
    'page'      => $page,
];

$result = Product::search([
    'category_id' => (int) $category['id'],
    'q'           => $params['q'],
    'size'        => $params['taille'],
    'color'       => $params['couleur'],
    'min_price'   => $params['min'],
    'max_price'   => $params['max'],
    'new'         => $params['new'],
    'sale'        => $params['sale'],
    'sort'        => $sort,
    'page'        => $page,
    'per_page'    => (int) config('app.items_per_page', 12),
]);

page('shop/catalog', [
    'result'     => $result,
    'params'     => $params,
    'categories' => Category::all(),
    'category'   => $category,
    'sizes'      => Product::availableSizes(),
    'colors'     => Product::availableColors(),
], [
    'title'       => $category['name'] . ' — ' . setting('shop_name', 'ZENABE SHOP'),
    'description' => $category['description'] ?: ('Découvrez notre sélection ' . mb_strtolower($category['name']) . ' chez '
        . setting('shop_name', 'ZENABE SHOP') . '. Livraison au Burkina Faso.'),
    'og_image'    => $category['image'] ? product_image($category['image']) : '',
    'body_class'  => 'page-category',
]);
