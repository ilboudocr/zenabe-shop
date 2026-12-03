<?php
/** Codes promotionnels et produits en promotion. */
require_once __DIR__ . '/_bootstrap.php';

use App\Services\Database;
use App\Services\Logger;
use App\Services\Validator;

$admin = current_admin();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action');

    if ($action === 'delete') {
        Database::query('DELETE FROM coupons WHERE id = ?', [(int) post('id')]);
        Logger::admin('coupon.delete', 'coupon', (int) post('id'));
        flash('success', 'Code promotionnel supprimé.');
        redirect('admin/promotions.php');
    }

    if ($action === 'toggle') {
        Database::query('UPDATE coupons SET is_active = 1 - is_active WHERE id = ?', [(int) post('id')]);
        flash('success', 'Statut du code mis à jour.');
        redirect('admin/promotions.php');
    }

    if ($action === 'save') {
        $data = ['code' => strtoupper(post('code')), 'type' => post('type'), 'value' => post('value'),
            'min_order_amount' => post('min_order_amount', 0), 'starts_at' => post('starts_at'),
            'ends_at' => post('ends_at'), 'max_uses' => post('max_uses')];
        $errors = Validator::validate($data, [
            'code' => 'required|min:3|max:40', 'type' => 'required|in:percent,fixed',
            'value' => 'required|numeric', 'min_order_amount' => 'numeric', 'max_uses' => 'int',
        ], ['code' => 'Code', 'type' => 'Type', 'value' => 'Valeur', 'min_order_amount' => 'Panier minimum', 'max_uses' => 'Utilisations max']);

        if (!$errors && (float) $data['value'] <= 0) {
            $errors['value'] = 'La valeur de la remise doit être supérieure à zéro.';
        }
        if (!$errors && $data['type'] === 'percent' && (float) $data['value'] > 100) {
            $errors['value'] = 'Un pourcentage ne peut dépasser 100.';
        }
        if (!$errors) {
            $payload = [
                'code' => $data['code'],
                'description' => post('description') ?: null,
                'type' => $data['type'],
                'value' => (float) $data['value'],
                'min_order_amount' => (float) ($data['min_order_amount'] ?: 0),
                'starts_at' => $data['starts_at'] ? $data['starts_at'] . ' 00:00:00' : null,
                'ends_at' => $data['ends_at'] ? $data['ends_at'] . ' 23:59:59' : null,
                'max_uses' => $data['max_uses'] !== '' ? (int) $data['max_uses'] : null,
                'is_active' => isset($_POST['is_active']) ? 1 : 0,
            ];
            $id = (int) post('id');
            if ($id) {
                Database::update('coupons', $payload, 'id = ?', [$id]);
                Logger::admin('coupon.update', 'coupon', $id, $payload['code']);
                flash('success', 'Code promotionnel mis à jour.');
            } else {
                $exists = Database::value('SELECT id FROM coupons WHERE code = ?', [$payload['code']]);
                if ($exists) {
                    $errors['code'] = 'Ce code existe déjà.';
                } else {
                    $newId = Database::insert('coupons', $payload);
                    Logger::admin('coupon.create', 'coupon', $newId, $payload['code']);
                    flash('success', 'Code promotionnel créé.');
                }
            }
            if (!$errors) {
                redirect('admin/promotions.php');
            }
        }
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$editing = $editId ? Database::fetch('SELECT * FROM coupons WHERE id = ?', [$editId]) : null;

admin_page('admin/promotions', [
    'coupons' => Database::fetchAll('SELECT * FROM coupons ORDER BY created_at DESC'),
    'editing' => $editing,
    'errors' => $errors ?: errors(),
    'saleProducts' => Database::fetchAll(
        "SELECT id, name, price, sale_price, stock_quantity FROM products
         WHERE sale_price IS NOT NULL AND sale_price > 0 AND sale_price < price AND archived_at IS NULL
         ORDER BY updated_at DESC LIMIT 30"
    ),
], ['title' => 'Promotions', 'active' => 'promotions']);
