<?php
/** Fiche produit détaillée. */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Models\Product;
use App\Services\Database;
use App\Services\Validator;

$slug = trim((string) ($_GET['slug'] ?? ''));
$product = $slug !== '' ? Product::findBySlug($slug) : null;

if (!$product || (!(int) $product['is_active'] && empty($_SESSION['admin_id']))) {
    error_page(404, 'Article introuvable', 'Cet article n\'existe pas ou n\'est plus disponible.');
    exit;
}

// Dépôt d'un avis client
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
    csrf_check();
    $data = ['author_name' => post('author_name'), 'rating' => post('rating'), 'comment' => post('comment')];
    $errors = Validator::validate($data, ['author_name' => 'required|max:120', 'rating' => 'required|int|in:1,2,3,4,5',
        'comment' => 'required|min:5|max:1000'], ['author_name' => 'Nom', 'rating' => 'Note', 'comment' => 'Commentaire']);
    if ($errors) {
        set_errors($errors);
        keep_old($data);
    } else {
        Database::insert('reviews', [
            'product_id'  => (int) $product['id'],
            'customer_id' => $_SESSION['customer_id'] ?? null,
            'author_name' => $data['author_name'],
            'rating'      => (int) $data['rating'],
            'comment'     => $data['comment'],
            'is_approved' => 0,
        ]);
        clear_old();
        flash('success', 'Merci ! Votre avis sera publié après validation.');
    }
    redirect('produit.php?slug=' . urlencode($product['slug']));
}

$images = Product::images((int) $product['id']);
$reviews = Database::fetchAll(
    'SELECT * FROM reviews WHERE product_id = ? AND is_approved = 1 ORDER BY created_at DESC LIMIT 20',
    [(int) $product['id']]
);

page('shop/product', [
    'product' => $product,
    'images'  => $images,
    'sizes'   => Product::sizes((int) $product['id']),
    'colors'  => Product::colors((int) $product['id']),
    'related' => Product::related($product, 4),
    'reviews' => $reviews,
    'errors'  => errors(),
], [
    'title'       => ($product['meta_title'] ?: $product['name']) . ' — ' . setting('shop_name', 'ZENABE SHOP'),
    'description' => $product['meta_description'] ?: excerpt($product['short_description'] ?: $product['description'], 155),
    'canonical'   => url('produit.php?slug=' . urlencode($product['slug'])),
    'og_image'    => $images ? product_image($images[0]['file_path']) : '',
    'body_class'  => 'page-product',
]);
