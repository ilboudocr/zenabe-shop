<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use PDO;
use RuntimeException;

/**
 * Création et cycle de vie des commandes.
 * Toutes les opérations sensibles utilisent des transactions SQL.
 */
final class OrderService
{
    /**
     * Crée une commande à partir du panier courant.
     * Le prix, les frais de livraison et les totaux sont recalculés côté serveur.
     *
     * @param array $customer  nom, téléphone, email, ville, quartier, adresse, notes
     * @param array $cartItems lignes du panier (id, product_id, size, color, quantity)
     * @return array{order:array,payment:array}
     */
    public static function create(array $customer, array $cartItems, string $paymentMethod,
                                  ?int $zoneId, ?string $couponCode = null, ?int $customerId = null): array
    {
        if (!$cartItems) {
            throw new RuntimeException('Votre panier est vide.');
        }
        if (!in_array($paymentMethod, Order::PAYMENT_METHODS, true)) {
            throw new RuntimeException('Mode de paiement invalide.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();

        try {
            $subtotal = 0.0;
            $lines = [];

            foreach ($cartItems as $item) {
                // Verrou pessimiste : empêche la survente en cas de commandes simultanées.
                $product = Database::fetch(
                    'SELECT * FROM products WHERE id = ? AND is_active = 1 AND archived_at IS NULL FOR UPDATE',
                    [(int) $item['product_id']]
                );
                if (!$product) {
                    throw new RuntimeException('Un article de votre panier n\'est plus disponible.');
                }

                $quantity = max(1, (int) $item['quantity']);
                if ((int) $product['stock_quantity'] < $quantity) {
                    throw new RuntimeException('Stock insuffisant pour « ' . $product['name'] . ' » ('
                        . (int) $product['stock_quantity'] . ' restant).');
                }

                $size = $item['size'] ?: null;
                if ($size) {
                    $sizeRow = Database::fetch(
                        'SELECT * FROM product_sizes WHERE product_id = ? AND size = ? FOR UPDATE',
                        [(int) $product['id'], $size]
                    );
                    if (!$sizeRow || (int) $sizeRow['stock_quantity'] < $quantity) {
                        throw new RuntimeException('Taille « ' . $size . ' » indisponible en quantité suffisante pour '
                            . $product['name'] . '.');
                    }
                    Database::query('UPDATE product_sizes SET stock_quantity = stock_quantity - ? WHERE id = ?',
                        [$quantity, (int) $sizeRow['id']]);
                }

                $unitPrice = effective_price($product);
                $lineTotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineTotal;

                Database::query('UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?',
                    [$quantity, (int) $product['id']]);
                $movementId = Database::insert('stock_movements', [
                    'product_id'     => (int) $product['id'],
                    'type'           => 'out',
                    'quantity'       => -$quantity,
                    'stock_after'    => (int) $product['stock_quantity'] - $quantity,
                    'reason'         => 'Réservation commande',
                    'reference_type' => 'order',
                ]);

                $lines[] = [
                    'product_id'        => (int) $product['id'],
                    'product_name'      => $product['name'],
                    'product_reference' => $product['reference'],
                    'size'              => $size,
                    'color'             => $item['color'] ?: null,
                    'quantity'          => $quantity,
                    'unit_price'        => $unitPrice,
                    'line_total'        => $lineTotal,
                    'movement_id'       => $movementId,
                ];
            }

            $couponResult = Coupon::evaluate($couponCode, $subtotal);
            $discount = $couponResult['valid'] ? $couponResult['discount'] : 0.0;
            $deliveryFee = DeliveryService::feeFor($zoneId);
            $total = max(0, round($subtotal - $discount + $deliveryFee, 2));

            $orderId = Database::insert('orders', [
                'order_number'     => Order::generateNumber(),
                'customer_id'      => $customerId,
                'customer_name'    => $customer['name'],
                'phone'            => $customer['phone'],
                'email'            => $customer['email'] ?: null,
                'city'             => $customer['city'],
                'quartier'         => $customer['quartier'] ?: null,
                'address'          => $customer['address'],
                'notes'            => $customer['notes'] ?: null,
                'subtotal'         => $subtotal,
                'discount_amount'  => $discount,
                'delivery_fee'     => $deliveryFee,
                'total_amount'     => $total,
                'coupon_code'      => $couponResult['valid'] ? $couponResult['coupon']['code'] : null,
                'status'           => 'pending',
                'payment_status'   => $paymentMethod === 'cod' ? 'unpaid' : 'pending',
                'payment_method'   => $paymentMethod,
                'delivery_zone_id' => $zoneId,
                'ip_address'       => client_ip(),
            ]);

            // Le numéro de commande doit être lisible : on le fige dès l'insertion.
            $orderNumber = (string) Database::value('SELECT order_number FROM orders WHERE id = ?', [$orderId]);

            foreach ($lines as $line) {
                $movementId = $line['movement_id'];
                unset($line['movement_id']);
                $line['order_id'] = $orderId;
                Database::insert('order_items', $line);
                if ($movementId) {
                    Database::query('UPDATE stock_movements SET reference_id = ? WHERE id = ?', [$orderId, $movementId]);
                }
            }

            // Paiement
            $merchant = $paymentMethod === 'orange_money'
                ? (string) setting('orange_money_number', '')
                : ($paymentMethod === 'moov_money' ? (string) setting('moov_money_number', '') : '');
            $paymentId = Database::insert('payments', [
                'order_id'        => $orderId,
                'method'          => $paymentMethod,
                'amount'          => $total,
                'status'          => $paymentMethod === 'cod' ? 'pending' : 'pending',
                'merchant_number' => $merchant ?: null,
            ]);

            DeliveryService::createForOrder($orderId, $zoneId);

            Database::insert('order_status_history', [
                'order_id' => $orderId,
                'status'   => 'pending',
                'note'     => 'Commande enregistrée par le client',
            ]);

            if ($couponResult['valid']) {
                Coupon::consume($couponResult['coupon']['code']);
            }

            $pdo->commit();

            $order = Order::find($orderId) ?? [];
            $payment = Database::fetch('SELECT * FROM payments WHERE id = ?', [$paymentId]) ?? [];

            // Notifications hors transaction (un échec d'envoi ne doit pas annuler la commande).
            try {
                NotificationService::orderConfirmation($order);
                NotificationService::newOrderAlert($order);
            } catch (\Throwable $e) {
                Logger::exception($e);
            }

            Logger::file('orders', 'Commande créée : ' . $orderNumber . ' (' . money($total) . ')');
            return ['order' => $order, 'payment' => $payment];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** Change le statut d'une commande et restaure le stock si annulation. */
    public static function updateStatus(int $orderId, string $status, ?int $adminId = null, ?string $note = null): void
    {
        if (!in_array($status, Order::STATUSES, true)) {
            throw new RuntimeException('Statut de commande invalide.');
        }

        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $order = Database::fetch('SELECT * FROM orders WHERE id = ? FOR UPDATE', [$orderId]);
            if (!$order) {
                throw new RuntimeException('Commande introuvable.');
            }
            if ($order['status'] === $status) {
                $pdo->commit();
                return;
            }

            // Annulation : réintégration du stock (une seule fois).
            if ($status === 'cancelled' && $order['status'] !== 'cancelled') {
                foreach (Order::items($orderId) as $item) {
                    if (!$item['product_id']) {
                        continue;
                    }
                    Database::query('UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?',
                        [(int) $item['quantity'], (int) $item['product_id']]);
                    if (!empty($item['size'])) {
                        Database::query('UPDATE product_sizes SET stock_quantity = stock_quantity + ? WHERE product_id = ? AND size = ?',
                            [(int) $item['quantity'], (int) $item['product_id'], $item['size']]);
                    }
                    $after = (int) Database::value('SELECT stock_quantity FROM products WHERE id = ?', [(int) $item['product_id']]);
                    Database::insert('stock_movements', [
                        'product_id'     => (int) $item['product_id'],
                        'type'           => 'in',
                        'quantity'       => (int) $item['quantity'],
                        'stock_after'    => $after,
                        'reason'         => 'Annulation commande ' . $order['order_number'],
                        'reference_type' => 'order',
                        'reference_id'   => $orderId,
                        'admin_id'       => $adminId,
                    ]);
                }
            }

            Database::update('orders', ['status' => $status], 'id = ?', [$orderId]);
            Database::insert('order_status_history', [
                'order_id' => $orderId,
                'status'   => $status,
                'note'     => $note,
                'admin_id' => $adminId,
            ]);

            // Synchronisation du module livraison
            $deliveryMap = ['shipped' => 'picked_up', 'out_for_delivery' => 'in_transit', 'delivered' => 'delivered'];
            if (isset($deliveryMap[$status])) {
                DeliveryService::updateStatus($orderId, $deliveryMap[$status]);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        $order = Order::find($orderId) ?? [];
        try {
            NotificationService::statusChange($order, $status);
        } catch (\Throwable $e) {
            Logger::exception($e);
        }
        Logger::admin('order.status', 'order', $orderId, 'Nouveau statut : ' . $status);
    }
}
