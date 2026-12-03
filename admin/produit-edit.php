<?php
/** Création / modification d'un produit : photos, tailles, couleurs, prix, stock. */
require_once __DIR__ . '/_bootstrap.php';

use App\Models\Category;
use App\Models\Product;
use App\Services\Database;
use App\Services\Logger;
use App\Services\StockService;
use App\Services\UploadService;
use App\Services\Validator;

$admin = current_admin();
$id = (int) ($_GET['id'] ?? 0);
$product = $id ? Product::find($id) : null;

if ($id && !$product) {
    flash('error', 'Produit introuvable.');
    redirect('admin/produits.php');
}

// ---------------------------------------------------------------
// Actions sur les photos
// ---------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(post('action'), ['delete_image', 'set_primary'], true)) {
    csrf_check();
    $imageId = (int) post('image_id');
    $image = Database::fetch('SELECT * FROM product_images WHERE id = ? AND product_id = ?', [$imageId, $id]);
    if ($image) {
        if (post('action') === 'delete_image') {
            UploadService::delete($image['file_path']);
            Database::query('DELETE FROM product_images WHERE id = ?', [$imageId]);
            Logger::admin('product.image.delete', 'product', $id, $image['file_path']);
            flash('success', 'Photo supprimée.');
        } else {
            Database::query('UPDATE product_images SET is_primary = 0 WHERE product_id = ?', [$id]);
            Database::query('UPDATE product_images SET is_primary = 1 WHERE id = ?', [$imageId]);
            flash('success', 'Photo principale définie.');
        }
    }
    redirect('admin/produit-edit.php?id=' . $id);
}

// ---------------------------------------------------------------
// Enregistrement du produit
// ---------------------------------------------------------------
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'save') {
    csrf_check();

    $data = [
        'name'              => post('name'),
        'category_id'       => post('category_id'),
        'reference'         => post('reference'),
        'short_description' => post('short_description'),
        'description'       => post('description'),
        'price'             => post('price'),
        'sale_price'        => post('sale_price'),
        'stock_quantity'    => post('stock_quantity', 0),
        'low_stock_threshold' => post('low_stock_threshold', 5),
        'meta_title'        => post('meta_title'),
        'meta_description'  => post('meta_description'),
    ];

    $errors = Validator::validate($data, [
        'name' => 'required|min:2|max:200',
        'price' => 'required|numeric',
        'sale_price' => 'numeric',
        'stock_quantity' => 'int',
        'low_stock_threshold' => 'int',
        'short_description' => 'max:500',
        'meta_title' => 'max:200',
        'meta_description' => 'max:300',
    ], ['name' => 'Nom du produit', 'price' => 'Prix', 'sale_price' => 'Prix promotionnel',
        'stock_quantity' => 'Quantité en stock', 'low_stock_threshold' => 'Seuil d\'alerte']);

    if ((float) $data['price'] < 0) {
        $errors['price'] = 'Le prix ne peut pas être négatif.';
    }
    if ($data['sale_price'] !== '' && (float) $data['sale_price'] >= (float) $data['price']) {
        $errors['sale_price'] = 'Le prix promotionnel doit être inférieur au prix normal.';
    }
    $reference = $data['reference'] !== '' ? strtoupper($data['reference']) : Product::generateReference();
    $duplicate = Database::value('SELECT id FROM products WHERE reference = ? AND id <> ?', [$reference, $id]);
    if ($duplicate) {
        $errors['reference'] = 'Cette référence est déjà utilisée par un autre produit.';
    }

    $uploaded = [];
    if (!$errors) {
        $payload = [
            'category_id'       => $data['category_id'] !== '' ? (int) $data['category_id'] : null,
            'name'              => $data['name'],
            'reference'         => $reference,
            'short_description' => $data['short_description'] ?: null,
            'description'       => $data['description'] ?: null,
            'price'             => (float) $data['price'],
            'sale_price'        => $data['sale_price'] !== '' ? (float) $data['sale_price'] : null,
            'stock_quantity'    => (int) $data['stock_quantity'],
            'low_stock_threshold' => (int) $data['low_stock_threshold'],
            'is_active'         => isset($_POST['is_active']) ? 1 : 0,
            'is_featured'       => isset($_POST['is_featured']) ? 1 : 0,
            'is_new'            => isset($_POST['is_new']) ? 1 : 0,
            'meta_title'        => $data['meta_title'] ?: null,
            'meta_description'  => $data['meta_description'] ?: null,
        ];

        try {
            if ($product) {
                $oldStock = (int) $product['stock_quantity'];
                $payload['slug'] = Product::generateUniqueSlug($data['name'], $id);
                Database::update('products', $payload, 'id = ?', [$id]);
                $productId = $id;
                if ($oldStock !== (int) $payload['stock_quantity']) {
                    Database::insert('stock_movements', [
                        'product_id'  => $productId,
                        'type'        => 'adjustment',
                        'quantity'    => (int) $payload['stock_quantity'],
                        'stock_after' => (int) $payload['stock_quantity'],
                        'reason'      => 'Modification fiche produit',
                        'admin_id'    => (int) $admin['id'],
                    ]);
                }
                Logger::admin('product.update', 'product', $id, $payload['name']);
            } else {
                $payload['slug'] = Product::generateUniqueSlug($data['name']);
                $productId = Database::insert('products', $payload);
                Database::insert('stock_movements', [
                    'product_id'  => $productId,
                    'type'        => 'in',
                    'quantity'    => (int) $payload['stock_quantity'],
                    'stock_after' => (int) $payload['stock_quantity'],
                    'reason'      => 'Création du produit',
                    'admin_id'    => (int) $admin['id'],
                ]);
                Logger::admin('product.create', 'product', $productId, $payload['name']);
            }

            // Tailles
            $names = $_POST['size_name'] ?? [];
            $stocks = $_POST['size_stock'] ?? [];
            $deletes = $_POST['size_delete'] ?? [];
            $keptIds = [];
            foreach ($names as $index => $name) {
                $name = trim((string) $name);
                $sizeId = (int) ($_POST['size_id'][$index] ?? 0);
                if ($sizeId && isset($deletes[$sizeId])) {
                    Database::query('DELETE FROM product_sizes WHERE id = ? AND product_id = ?', [$sizeId, $productId]);
                    continue;
                }
                if ($name === '') {
                    continue;
                }
                $stock = max(0, (int) ($stocks[$index] ?? 0));
                if ($sizeId) {
                    Database::query('UPDATE product_sizes SET size = ?, stock_quantity = ? WHERE id = ? AND product_id = ?',
                        [mb_substr($name, 0, 20), $stock, $sizeId, $productId]);
                    $keptIds[] = $sizeId;
                } else {
                    $exists = Database::value('SELECT id FROM product_sizes WHERE product_id = ? AND size = ?', [$productId, $name]);
                    if ($exists) {
                        Database::query('UPDATE product_sizes SET stock_quantity = ? WHERE id = ?', [$stock, (int) $exists]);
                        $keptIds[] = (int) $exists;
                    } else {
                        $keptIds[] = Database::insert('product_sizes', [
                            'product_id' => $productId, 'size' => mb_substr($name, 0, 20), 'stock_quantity' => $stock,
                        ]);
                    }
                }
            }

            // Couleurs
            $colorNames = $_POST['color_name'] ?? [];
            $colorHexes = $_POST['color_hex'] ?? [];
            $colorDeletes = $_POST['color_delete'] ?? [];
            foreach ($colorNames as $index => $name) {
                $name = trim((string) $name);
                $colorId = (int) ($_POST['color_id'][$index] ?? 0);
                if ($colorId && isset($colorDeletes[$colorId])) {
                    Database::query('DELETE FROM product_colors WHERE id = ? AND product_id = ?', [$colorId, $productId]);
                    continue;
                }
                if ($name === '') {
                    continue;
                }
                $hex = trim((string) ($colorHexes[$index] ?? ''));
                if ($hex !== '' && !preg_match('/^#[0-9A-Fa-f]{6}$/', $hex)) {
                    $hex = '';
                }
                if ($colorId) {
                    Database::query('UPDATE product_colors SET color_name = ?, color_hex = ? WHERE id = ? AND product_id = ?',
                        [mb_substr($name, 0, 60), $hex ?: null, $colorId, $productId]);
                } else {
                    $exists = Database::value('SELECT id FROM product_colors WHERE product_id = ? AND color_name = ?', [$productId, $name]);
                    if (!$exists) {
                        Database::insert('product_colors', [
                            'product_id' => $productId, 'color_name' => mb_substr($name, 0, 60), 'color_hex' => $hex ?: null,
                        ]);
                    }
                }
            }

            // Photos
            if (!empty($_FILES['images']['name'][0])) {
                $count = count($_FILES['images']['name']);
                $position = (int) Database::value('SELECT COALESCE(MAX(position),0) FROM product_images WHERE product_id = ?', [$productId]);
                $hasPrimary = (int) Database::value('SELECT COUNT(*) FROM product_images WHERE product_id = ? AND is_primary = 1', [$productId]);
                for ($i = 0; $i < min($count, 8); $i++) {
                    $file = [
                        'name' => $_FILES['images']['name'][$i],
                        'type' => $_FILES['images']['type'][$i],
                        'tmp_name' => $_FILES['images']['tmp_name'][$i],
                        'error' => $_FILES['images']['error'][$i],
                        'size' => $_FILES['images']['size'][$i],
                    ];
                    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    $filename = UploadService::image($file);
                    Database::insert('product_images', [
                        'product_id' => $productId,
                        'file_path'  => $filename,
                        'alt_text'   => $data['name'],
                        'position'   => ++$position,
                        'is_primary' => $hasPrimary ? 0 : 1,
                    ]);
                    $hasPrimary = 1;
                }
            }

            clear_old();
            flash('success', 'Produit enregistré.');
            redirect('admin/produit-edit.php?id=' . $productId);
        } catch (Throwable $e) {
            $errors['global'] = $e->getMessage();
            keep_old($_POST);
        }
    } else {
        keep_old($_POST);
    }
}

$images = $product ? Product::images($id) : [];
$sizes = $product ? Product::sizes($id) : [];
$colors = $product ? Product::colors($id) : [];

admin_page('admin/product_form', [
    'product' => $product, 'images' => $images, 'sizes' => $sizes, 'colors' => $colors,
    'categories' => Category::all(false), 'errors' => $errors ?: errors(),
], ['title' => $product ? 'Modifier : ' . $product['name'] : 'Nouveau produit', 'active' => 'produits']);
