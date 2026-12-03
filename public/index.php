<?php
/**
 * ZENABE SHOP - Page d'accueil
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Models\Category;
use App\Models\Product;
use App\Services\Database;

$categories  = Category::all();
$newArrivals = Product::newArrivals(8);
$featured    = Product::featured(4);
$onSale      = Product::onSale(4);

$reviews = Database::fetchAll(
    'SELECT r.*, p.name AS product_name FROM reviews r
     JOIN products p ON p.id = r.product_id
     WHERE r.is_approved = 1 ORDER BY r.created_at DESC LIMIT 3'
);

page('shop/home', [
    'categories'  => $categories,
    'newArrivals' => $newArrivals,
    'featured'    => $featured,
    'onSale'      => $onSale,
    'reviews'     => $reviews,
], [
    'title'       => setting('shop_name', 'ZENABE SHOP') . ' — ' . setting('shop_slogan', 'Votre style, votre élégance.'),
    'description' => setting('meta_description', 'Boutique en ligne de vêtements et accessoires de mode au Burkina Faso : femmes, hommes, enfants. Paiement à la livraison, Orange Money, Moov Money.'),
    'og_image'    => setting('hero_image') ? product_image(setting('hero_image')) : '',
    'body_class'  => 'page-home',
]);
