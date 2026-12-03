<?php
/** Zones de livraison, affectation des livreurs et suivi des livraisons. */
require_once __DIR__ . '/_bootstrap.php';

use App\Services\Database;
use App\Services\DeliveryService;
use App\Services\Logger;
use App\Services\Validator;

$admin = current_admin();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action');

    try {
        switch ($action) {
            case 'zone_save':
                $data = ['name' => post('name'), 'city' => post('city'), 'fee' => post('fee'),
                    'estimated_days' => post('estimated_days'), 'position' => post('position', 0)];
                $errors = Validator::validate($data, [
                    'name' => 'required|max:120', 'city' => 'required|max:80', 'fee' => 'required|numeric',
                    'estimated_days' => 'max:60', 'position' => 'int',
                ], ['name' => 'Nom de la zone', 'city' => 'Ville', 'fee' => 'Frais']);
                if ($errors) {
                    break;
                }
                $payload = [
                    'name' => $data['name'], 'city' => $data['city'], 'fee' => (float) $data['fee'],
                    'estimated_days' => $data['estimated_days'] ?: null,
                    'position' => (int) $data['position'],
                    'is_active' => isset($_POST['is_active']) ? 1 : 0,
                ];
                $zoneId = (int) post('zone_id');
                if ($zoneId) {
                    Database::update('delivery_zones', $payload, 'id = ?', [$zoneId]);
                    Logger::admin('zone.update', 'delivery_zone', $zoneId, $payload['name']);
                    flash('success', 'Zone mise à jour.');
                } else {
                    $newId = Database::insert('delivery_zones', $payload);
                    Logger::admin('zone.create', 'delivery_zone', $newId, $payload['name']);
                    flash('success', 'Zone créée.');
                }
                redirect('admin/livraisons.php');

            case 'zone_delete':
                $zoneId = (int) post('zone_id');
                $used = (int) Database::value('SELECT COUNT(*) FROM orders WHERE delivery_zone_id = ?', [$zoneId]);
                if ($used > 0) {
                    flash('error', 'Cette zone est utilisée par ' . $used . ' commande(s) : désactivez-la plutôt que de la supprimer.');
                } else {
                    Database::query('DELETE FROM delivery_zones WHERE id = ?', [$zoneId]);
                    Logger::admin('zone.delete', 'delivery_zone', $zoneId);
                    flash('success', 'Zone supprimée.');
                }
                redirect('admin/livraisons.php');

            case 'assign':
                $orderId = (int) post('order_id');
                DeliveryService::assignCourier($orderId, (string) post('courier_name'), (string) post('courier_phone'),
                    post('tracking_note') ?: null, post('estimated_date') ?: null);
                Database::insert('order_status_history', [
                    'order_id' => $orderId,
                    'status' => (string) Database::value('SELECT status FROM orders WHERE id = ?', [$orderId]),
                    'note' => 'Livreur : ' . post('courier_name') . ' (' . post('courier_phone') . ')',
                    'admin_id' => (int) $admin['id'],
                ]);
                Logger::admin('delivery.assign', 'order', $orderId, (string) post('courier_name'));
                flash('success', 'Livreur assigné.');
                redirect('admin/livraisons.php');

            case 'status':
                DeliveryService::updateStatus((int) post('order_id'), (string) post('delivery_status'), post('tracking_note') ?: null);
                flash('success', 'Statut de livraison mis à jour.');
                redirect('admin/livraisons.php');
        }
    } catch (Throwable $e) {
        $errors['global'] = $e->getMessage();
    }
}

$editZoneId = (int) ($_GET['zone'] ?? 0);
$editingZone = $editZoneId ? DeliveryService::zone($editZoneId) : null;

$deliveries = Database::fetchAll(
    "SELECT d.*, o.order_number, o.customer_name, o.phone, o.city, o.quartier, o.address, o.total_amount, o.status AS order_status,
            z.name AS zone_name
     FROM deliveries d
     JOIN orders o ON o.id = d.order_id
     LEFT JOIN delivery_zones z ON z.id = d.delivery_zone_id
     WHERE o.status NOT IN ('cancelled','delivered')
     ORDER BY FIELD(d.status, 'pending','assigned','picked_up','in_transit','failed','delivered'), d.created_at DESC
     LIMIT 100"
);

admin_page('admin/deliveries', [
    'zones' => DeliveryService::zones(false),
    'editingZone' => $editingZone,
    'deliveries' => $deliveries,
    'errors' => $errors ?: errors(),
], ['title' => 'Livraisons', 'active' => 'livraisons']);
