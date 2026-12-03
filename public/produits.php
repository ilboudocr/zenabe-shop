<?php
/** Catalogue avec recherche et filtres. */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Models\Category;
use App\Models\Product;

$page = max(1, (int) ($_GET['page'] ?? 1));
$sort = (string) ($_GET['sort'] ?? 'recent');
if (!array_key_exists($sort, Product::SORTS)) {
    $sort = 'recent';
}

$params = [
    'q'         => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
    'categorie' => trim((string) ($_GET['categorie'] ?? '')),
    'taille'    => mb_substr(trim((string) ($_GET['taille'] ?? '')), 0, 20),
    'couleur'   => mb_substr(trim((string) ($_GET['couleur'] ?? '')), 0, 60),
    'min'       => is_numeric($_GET['min'] ?? null) ? (string) max(0, (float) $_GET['min']) : '',
    'max'       => is_numeric($_GET['max'] ?? null) ? (string) max(0, (float) $_GET['max']) : '',
    'new'       => isset($_GET['new']) ? '1' : '',
    'sale'      => isset($_GET['sale']) ? '1' : '',
    'sort'      => $sort,
    'page'      => $page,
];

$category = null;
$filters = [
    'q' => $params['q'], 'size' => $params['taille'], 'color' => $params['couleur'],
    'min_price' => $params['min'], 'max_price' => $params['max'],
    'new' => $params['new'], 'sale' => $params['sale'], 'sort' => $sort,
    'page' => $page, 'per_page' => (int) config('app.items_per_page', 12),
];

if ($params['categorie'] !== '') {
    $category = Category::findBySlug($params['categorie']);
    if ($category) {
        $filters['category_id'] = (int) $category['id'];
    }
}

$result = Product::search($filters);

$title = $category ? $category['name'] : (!empty($params['q']) ? 'Recherche : ' . $params['q'] : 'Toute la boutique');

page('shop/catalog', [
    'result'     => $result,
    'params'     => $params,
    'categories' => Category::all(),
    'category'   => $category,
    'sizes'      => Product::availableSizes(),
    'colors'     => Product::availableColors(),
], [
    'title'       => $title . ' — ' . setting('shop_name', 'ZENABE SHOP'),
    'description' => $category && $category['description']
        ? $category['description']
        : 'Découvrez notre sélection de ' . mb_strtolower($title) . ' : vêtements et accessoires de mode livrés au Burkina Faso.',
    'body_class'  => 'page-catalog',
]);
