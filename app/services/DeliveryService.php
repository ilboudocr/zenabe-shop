<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Zones de livraison et suivi des livraisons.
 */
final class DeliveryService
{
    public static function zones(bool $onlyActive = true): array
    {
        $sql = 'SELECT * FROM delivery_zones' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY position ASC, name ASC';
        return Database::fetchAll($sql);
    }

    public static function zone(int $id): ?array
    {
        return Database::fetch('SELECT * FROM delivery_zones WHERE id = ?', [$id]);
    }

    public static function feeFor(?int $zoneId): float
    {
        if ($zoneId) {
            $zone = self::zone($zoneId);
            if ($zone && (int) $zone['is_active'] === 1) {
                return (float) $zone['fee'];
            }
        }
        return (float) setting('default_delivery_fee', 0);
    }

    public static function createForOrder(int $orderId, ?int $zoneId): void
    {
        $zone = $zoneId ? self::zone($zoneId) : null;
        $days = (int) preg_replace('/\D+/', '', (string) ($zone['estimated_days'] ?? '3')) ?: 3;
        Database::insert('deliveries', [
            'order_id'         => $orderId,
            'delivery_zone_id' => $zoneId,
            'status'           => 'pending',
            'estimated_date'   => date('Y-m-d', strtotime('+' . $days . ' days')),
        ]);
    }

    public static function forOrder(int $orderId): ?array
    {
        return Database::fetch('SELECT * FROM deliveries WHERE order_id = ?', [$orderId]);
    }

    public static function assignCourier(int $orderId, string $name, string $phone, ?string $note, ?string $estimatedDate): void
    {
        $existing = self::forOrder($orderId);
        $data = [
            'courier_name'   => $name,
            'courier_phone'  => $phone,
            'tracking_note'  => $note,
            'estimated_date' => $estimatedDate ?: null,
            'status'         => 'assigned',
        ];
        if ($existing) {
            Database::update('deliveries', $data, 'id = ?', [(int) $existing['id']]);
        } else {
            $data['order_id'] = $orderId;
            Database::insert('deliveries', $data);
        }
    }

    public static function updateStatus(int $orderId, string $status, ?string $note = null): void
    {
        $allowed = ['pending', 'assigned', 'picked_up', 'in_transit', 'delivered', 'failed'];
        if (!in_array($status, $allowed, true)) {
            throw new \InvalidArgumentException('Statut de livraison invalide.');
        }
        $existing = self::forOrder($orderId);
        $data = ['status' => $status, 'tracking_note' => $note];
        if ($status === 'delivered') {
            $data['delivered_at'] = date('Y-m-d H:i:s');
        }
        if ($existing) {
            Database::update('deliveries', $data, 'id = ?', [(int) $existing['id']]);
        } else {
            $data['order_id'] = $orderId;
            Database::insert('deliveries', $data);
        }
    }
}
