<?php
/** Gestion du stock : entrées, sorties, ajustements, alertes, historique. */
require_once __DIR__ . '/_bootstrap.php';

use App\Services\Database;
use App\Services\StockService;
use App\Services\Validator;

$admin = current_admin();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = [
        'product_id' => post('product_id'),
        'type' => post('type'),
        'quantity' => post('quantity'),
        'reason' => post('reason'),
        'size' => post('size'),
    ];
    $errors = Validator::validate($data, [
        'product_id' => 'required|int', 'type' => 'required|in:in,out,adjustment',
        'quantity' => 'required|int', 'reason' => 'required|max:255',
    ], ['product_id' => 'Produit', 'type' => 'Type de mouvement', 'quantity' => 'Quantité', 'reason' => 'Motif']);

    if (!$errors) {
        try {
            StockService::move((int) $data['product_id'], (string) $data['type'], (int) $data['quantity'],
                (string) $data['reason'], (int) $admin['id'], $data['size'] ?: null);
            flash('success', 'Mouvement de stock enregistré.');
            redirect('admin/stocks.php');
        } catch (Throwable $e) {
            $errors['global'] = $e->getMessage();
        }
    }
}

$q = trim((string) ($_GET['q'] ?? ''));
$where = 'WHERE p.archived_at IS NULL';
$params = [];
if ($q !== '') {
    $where .= ' AND (p.name LIKE ? OR p.reference LIKE ?)';
    $params = ['%' . $q . '%', '%' . $q . '%'];
}

$products = Database::fetchAll(
    "SELECT p.id, p.name, p.reference, p.stock_quantity, p.low_stock_threshold,
            (SELECT GROUP_CONCAT(CONCAT(s.size, ':', s.stock_quantity) SEPARATOR ' · ')
               FROM product_sizes s WHERE s.product_id = p.id) AS sizes
     FROM products p {$where} ORDER BY p.stock_quantity ASC, p.name ASC LIMIT 200",
    $params
);

admin_page('admin/stocks', [
    'products' => $products,
    'lowStock' => StockService::lowStock(),
    'outOfStock' => StockService::outOfStock(),
    'movements' => StockService::recentMovements(40),
    'q' => $q,
    'errors' => $errors ?: errors(),
], ['title' => 'Stocks', 'active' => 'stocks']);
