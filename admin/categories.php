<?php
/** Gestion des catégories. */
require_once __DIR__ . '/_bootstrap.php';

use App\Models\Category;
use App\Services\Database;
use App\Services\Logger;
use App\Services\UploadService;
use App\Services\Validator;

$admin = current_admin();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action');
    $id = (int) post('id');

    if ($action === 'delete') {
        $used = (int) Database::value('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id]);
        if ($used > 0) {
            flash('error', 'Impossible de supprimer : ' . $used . ' produit(s) sont rattachés à cette catégorie.');
        } else {
            Database::query('DELETE FROM categories WHERE id = ?', [$id]);
            Logger::admin('category.delete', 'category', $id);
            flash('success', 'Catégorie supprimée.');
        }
        redirect('admin/categories.php');
    }

    if ($action === 'save') {
        $data = ['name' => post('name'), 'description' => post('description'), 'position' => post('position', 0)];
        $errors = Validator::validate($data, ['name' => 'required|min:2|max:120', 'position' => 'int'],
            ['name' => 'Nom', 'position' => 'Position']);
        if (!$errors) {
            $payload = [
                'name'        => $data['name'],
                'slug'        => Category::uniqueSlug($data['name'], $id ?: null),
                'description' => $data['description'] ?: null,
                'position'    => (int) $data['position'],
                'is_active'   => isset($_POST['is_active']) ? 1 : 0,
            ];
            if (!empty($_FILES['image']['name'])) {
                try {
                    $payload['image'] = UploadService::image($_FILES['image']);
                } catch (Throwable $e) {
                    $errors['image'] = $e->getMessage();
                }
            }
            if (!$errors) {
                if ($id) {
                    Database::update('categories', $payload, 'id = ?', [$id]);
                    Logger::admin('category.update', 'category', $id, $payload['name']);
                    flash('success', 'Catégorie mise à jour.');
                } else {
                    $newId = Database::insert('categories', $payload);
                    Logger::admin('category.create', 'category', $newId, $payload['name']);
                    flash('success', 'Catégorie créée.');
                }
                redirect('admin/categories.php');
            }
        }
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$editing = $editId ? Category::find($editId) : null;

admin_page('admin/categories', [
    'categories' => Category::all(false),
    'editing' => $editing,
    'errors' => $errors ?: errors(),
], ['title' => 'Catégories', 'active' => 'categories']);
