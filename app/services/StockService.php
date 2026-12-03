<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Mouvements de stock (entrées, sorties, ajustements) avec historique.
 */
final class StockService
{
    /**
     * Applique un mouvement de stock de façon transactionnelle.
     * @param string $type in | out | adjustment
     */
    public static function move(int $productId, string $type, int $quantity, string $reason,
                                ?int $adminId = null, ?string $size = null): void
    {
        if (!in_array($type, ['in', 'out', 'adjustment'], true)) {
            throw new \InvalidArgumentException('Type de mouvement invalide.');
        }
        $quantity = abs($quantity);
        if ($quantity === 0) {
            throw new \InvalidArgumentException('La quantité doit être supérieure à zéro.');
        }

        Database::transaction(function () use ($productId, $type, $quantity, $reason, $adminId, $size): void {
            $product = Database::fetch('SELECT * FROM products WHERE id = ? FOR UPDATE', [$productId]);
            if (!$product) {
                throw new \RuntimeException('Produit introuvable.');
            }

            $current = (int) $product['stock_quantity'];
            $newStock = match ($type) {
                'in'         => $current + $quantity,
                'out'        => max(0, $current - $quantity),
                'adjustment' => $quantity, // quantité absolue saisie après inventaire
            };

            Database::query('UPDATE products SET stock_quantity = ? WHERE id = ?', [$newStock, $productId]);
            Database::insert('stock_movements', [
                'product_id'  => $productId,
                'type'        => $type,
                'quantity'    => $type === 'out' ? -$quantity : $quantity,
                'stock_after' => $newStock,
                'reason'      => $reason,
                'admin_id'    => $adminId,
            ]);

            if ($size) {
                $delta = match ($type) {
                    'in'         => $quantity,
                    'out'        => -$quantity,
                    'adjustment' => 0,
                };
                if ($type === 'adjustment') {
                    Database::query('UPDATE product_sizes SET stock_quantity = ? WHERE product_id = ? AND size = ?',
                        [$quantity, $productId, $size]);
                } else {
                    Database::query('UPDATE product_sizes SET stock_quantity = GREATEST(0, stock_quantity + ?) WHERE product_id = ? AND size = ?',
                        [$delta, $productId, $size]);
                }
            }
        });

        Logger::admin('stock.' . $type, 'product', $productId, $type . ' ' . $quantity . ' — ' . $reason);
    }

    public static function movements(int $productId, int $limit = 50): array
    {
        return Database::fetchAll(
            'SELECT m.*, a.full_name AS admin_name FROM stock_movements m
             LEFT JOIN admins a ON a.id = m.admin_id
             WHERE m.product_id = ? ORDER BY m.created_at DESC, m.id DESC LIMIT ' . (int) $limit,
            [$productId]
        );
    }

    public static function recentMovements(int $limit = 40): array
    {
        return Database::fetchAll(
            'SELECT m.*, p.name AS product_name, p.reference, a.full_name AS admin_name
             FROM stock_movements m
             JOIN products p ON p.id = m.product_id
             LEFT JOIN admins a ON a.id = m.admin_id
             ORDER BY m.created_at DESC, m.id DESC LIMIT ' . (int) $limit
        );
    }

    public static function lowStock(): array
    {
        return Database::fetchAll(
            'SELECT id, name, reference, stock_quantity, low_stock_threshold FROM products
             WHERE archived_at IS NULL AND stock_quantity <= low_stock_threshold
             ORDER BY stock_quantity ASC, name ASC'
        );
    }

    public static function outOfStock(): array
    {
        return Database::fetchAll(
            'SELECT id, name, reference, stock_quantity FROM products
             WHERE archived_at IS NULL AND stock_quantity <= 0 ORDER BY name ASC'
        );
    }
}
