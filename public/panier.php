<?php
/** Panier : ajout, modification, suppression, code promo. */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Models\Coupon;
use App\Services\Cart;

$action = (string) ($_GET['action'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    switch ($action) {
        case 'ajouter':
            $result = Cart::add((int) post('product_id'), post('size') ?: null, post('color') ?: null, (int) post('quantity', 1));
            flash($result['ok'] ? 'success' : 'error', $result['message']);
            if ($result['ok'] && post('buy_now')) {
                redirect('commande.php');
            }
            $back = (string) ($_SERVER['HTTP_REFERER'] ?? url('panier.php'));
            header('Location: ' . (str_starts_with($back, (string) config('app.url')) ? $back : url('panier.php')));
            exit;

        case 'modifier':
            $result = Cart::updateQuantity((int) post('item_id'), (int) post('quantity'));
            flash($result['ok'] ? 'success' : 'error', $result['message']);
            redirect('panier.php');

        case 'supprimer':
            Cart::remove((int) post('item_id'));
            flash('success', 'Article retiré du panier.');
            redirect('panier.php');

        case 'vider':
            Cart::clear();
            unset($_SESSION['coupon']);
            flash('success', 'Panier vidé.');
            redirect('panier.php');

        case 'coupon':
            $code = post('coupon');
            if ($code === '') {
                unset($_SESSION['coupon']);
            } else {
                $_SESSION['coupon'] = $code;
            }
            redirect('panier.php');
    }
}

$items = Cart::items();
$subtotal = array_sum(array_map(static fn ($i) => (float) $i['line_total'], $items));
$coupon = Coupon::evaluate($_SESSION['coupon'] ?? null, $subtotal);

page('shop/cart', ['items' => $items, 'subtotal' => $subtotal, 'coupon' => $coupon], [
    'title'       => 'Mon panier — ' . setting('shop_name', 'ZENABE SHOP'),
    'description' => 'Consultez et modifiez les articles de votre panier.',
    'body_class'  => 'page-cart',
]);
