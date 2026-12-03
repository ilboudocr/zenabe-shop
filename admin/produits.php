<?php
/** Gestion des produits : liste, recherche, activation, archivage, suppression. */
require_once __DIR__ . '/_bootstrap.php';

use App\Models\Product;
use App\Services\Database;
use App\Services\Logger;
use App\Services\UploadService;

$admin = current_admin();

// Modération des avis clients
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(post('action'), ['review_approve', 'review_delete'], true)) {
    csrf_check();
    $reviewId = (int) post('review_id');
    if (post('action') === 'review_approve') {
        Database::query('UPDATE reviews SET is_approved = 1 WHERE id = ?', [$reviewId]);
        Logger::admin('review.approve', 'review', $reviewId);
        flash('success', 'Avis publié sur la fiche produit.');
    } else {
        Database::query('DELETE FROM reviews WHERE id = ?', [$reviewId]);
        Logger::admin('review.delete', 'review', $reviewId);
        flash('success', 'Avis supprimé.');
    }
    redirect('admin/produits.php#avis');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action');
    $id = (int) post('id');
    $product = $id ? Product::find($id) : null;

    if (!$product) {
        flash('error', 'Produit introuvable.');
        redirect('admin/produits.php');
    }

    switch ($action) {
        case 'toggle':
            Database::update('products', ['is_active' => (int) !(int) $product['is_active']], 'id = ?', [$id]);
            Logger::admin('product.toggle', 'product', $id, 'Activation : ' . (!(int) $product['is_active'] ? 'oui' : 'non'));
            flash('success', 'Statut du produit mis à jour.');
            break;

        case 'archive':
            Database::update('products', ['archived_at' => date('Y-m-d H:i:s'), 'is_active' => 0], 'id = ?', [$id]);
            Logger::admin('product.archive', 'product', $id, $product['name']);
            flash('success', 'Produit archivé. Il reste visible dans l\'historique des commandes.');
            break;

        case 'restore':
            Database::update('products', ['archived_at' => null], 'id = ?', [$id]);
            Logger::admin('product.restore', 'product', $id, $product['name']);
            flash('success', 'Produit restauré.');
            break;

        case 'delete':
            // Suppression définitive réservée aux produits jamais commandés.
            $used = (int) Database::value('SELECT COUNT(*) FROM order_items WHERE product_id = ?', [$id]);
            if ($used > 0) {
                flash('error', 'Ce produit figure dans ' . $used . ' commande(s) : archivez-le au lieu de le supprimer.');
                break;
            }
            foreach (Product::images($id) as $image) {
                UploadService::delete($image['file_path']);
            }
            Database::query('DELETE FROM products WHERE id = ?', [$id]);
            Logger::admin('product.delete', 'product', $id, $product['name']);
            flash('success', 'Produit supprimé.');
            break;
    }
    redirect('admin/produits.php');
}

$q = trim((string) ($_GET['q'] ?? ''));
$categoryId = (int) ($_GET['categorie'] ?? 0);
$state = (string) ($_GET['etat'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.reference LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($categoryId) {
    $where[] = 'p.category_id = ?';
    $params[] = $categoryId;
}
if ($state === 'actifs') {
    $where[] = 'p.is_active = 1 AND p.archived_at IS NULL';
} elseif ($state === 'inactifs') {
    $where[] = 'p.is_active = 0 AND p.archived_at IS NULL';
} elseif ($state === 'archives') {
    $where[] = 'p.archived_at IS NOT NULL';
} elseif ($state === 'rupture') {
    $where[] = 'p.stock_quantity <= 0 AND p.archived_at IS NULL';
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$total = (int) Database::value("SELECT COUNT(*) FROM products p {$whereSql}", $params);
$products = Database::fetchAll(
    "SELECT p.*, c.name AS category_name,
            (SELECT file_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.position ASC LIMIT 1) AS image
     FROM products p LEFT JOIN categories c ON c.id = p.category_id
     {$whereSql} ORDER BY p.created_at DESC LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage),
    $params
);

$pendingReviews = Database::fetchAll(
    'SELECT r.*, p.name AS product_name, p.slug AS product_slug FROM reviews r
     JOIN products p ON p.id = r.product_id
     ORDER BY r.is_approved ASC, r.created_at DESC LIMIT 40'
);

admin_page('admin/products', [
    'products' => $products, 'total' => $total, 'page' => $page, 'perPage' => $perPage,
    'q' => $q, 'categoryId' => $categoryId, 'state' => $state,
    'categories' => \App\Models\Category::all(false),
    'pendingReviews' => $pendingReviews,
], ['title' => 'Produits', 'active' => 'produits']);
