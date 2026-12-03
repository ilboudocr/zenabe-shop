<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Product;

/**
 * Panier persistant en base, identifié par un jeton de session (cookie).
 * Fonctionne avec ou sans compte client.
 */
final class Cart
{
    private static ?array $cart = null;

    public static function token(): string
    {
        if (empty($_SESSION['cart_token'])) {
            $_SESSION['cart_token'] = Security::randomToken(24);
        }
        return $_SESSION['cart_token'];
    }

    public static function current(): array
    {
        if (self::$cart !== null) {
            return self::$cart;
        }

        $token = self::token();
        $cart = Database::fetch('SELECT * FROM carts WHERE session_token = ?', [$token]);
        if (!$cart) {
            $id = Database::insert('carts', [
                'customer_id'   => $_SESSION['customer_id'] ?? null,
                'session_token' => $token,
            ]);
            $cart = Database::fetch('SELECT * FROM carts WHERE id = ?', [$id]);
        }
        return self::$cart = $cart;
    }

    /** Rattache le panier courant au compte client après connexion. */
    public static function attachCustomer(int $customerId): void
    {
        $cart = self::current();
        Database::query('UPDATE carts SET customer_id = ? WHERE id = ?', [$customerId, $cart['id']]);
        self::$cart = null;
    }

    /**
     * Ajoute un article au panier après vérifications serveur.
     * @return array{ok:bool,message:string}
     */
    public static function add(int $productId, ?string $size, ?string $color, int $quantity): array
    {
        $quantity = max(1, $quantity);
        $product = Product::find($productId);

        if (!$product || !(int) $product['is_active'] || $product['archived_at'] !== null) {
            return ['ok' => false, 'message' => 'Ce produit n\'est plus disponible.'];
        }

        $sizes = array_column(Product::sizes($productId), 'stock_quantity', 'size');
        $colors = array_column(Product::colors($productId), 'color_name');

        if ($sizes && (!$size || !array_key_exists($size, $sizes))) {
            return ['ok' => false, 'message' => 'Veuillez choisir une taille disponible.'];
        }
        if ($colors && (!$color || !in_array($color, $colors, true))) {
            return ['ok' => false, 'message' => 'Veuillez choisir une couleur disponible.'];
        }

        $available = (int) $product['stock_quantity'];
        if ($size && isset($sizes[$size])) {
            $available = min($available, (int) $sizes[$size]);
        }
        if ($available <= 0) {
            return ['ok' => false, 'message' => 'Ce produit est en rupture de stock.'];
        }

        $cart = self::current();
        $existing = Database::fetch(
            'SELECT * FROM cart_items WHERE cart_id = ? AND product_id = ? AND (size <=> ?) AND (color <=> ?)',
            [$cart['id'], $productId, $size, $color]
        );
        $targetQty = ($existing ? (int) $existing['quantity'] : 0) + $quantity;
        if ($targetQty > $available) {
            return ['ok' => false, 'message' => 'Stock insuffisant : ' . $available . ' unité(s) disponible(s).'];
        }

        if ($existing) {
            Database::query('UPDATE cart_items SET quantity = ?, unit_price = ? WHERE id = ?',
                [$targetQty, effective_price($product), $existing['id']]);
        } else {
            Database::insert('cart_items', [
                'cart_id'    => $cart['id'],
                'product_id' => $productId,
                'size'       => $size ?: null,
                'color'      => $color ?: null,
                'quantity'   => $quantity,
                'unit_price' => effective_price($product),
            ]);
        }

        self::$cart = null;
        return ['ok' => true, 'message' => 'Article ajouté au panier.'];
    }

    public static function items(): array
    {
        $cart = self::current();
        $items = Database::fetchAll(
            'SELECT ci.*, p.name, p.slug, p.reference, p.stock_quantity, p.is_active, p.archived_at,
                    (SELECT file_path FROM product_images pi WHERE pi.product_id = p.id
                      ORDER BY pi.is_primary DESC, pi.position ASC LIMIT 1) AS image
             FROM cart_items ci
             JOIN products p ON p.id = ci.product_id
             WHERE ci.cart_id = ?
             ORDER BY ci.added_at ASC',
            [$cart['id']]
        );

        foreach ($items as &$item) {
            $item['line_total'] = (float) $item['unit_price'] * (int) $item['quantity'];
        }
        return $items;
    }

    public static function updateQuantity(int $itemId, int $quantity): array
    {
        $cart = self::current();
        $item = Database::fetch('SELECT * FROM cart_items WHERE id = ? AND cart_id = ?', [$itemId, $cart['id']]);
        if (!$item) {
            return ['ok' => false, 'message' => 'Article introuvable dans votre panier.'];
        }
        if ($quantity <= 0) {
            Database::query('DELETE FROM cart_items WHERE id = ?', [$itemId]);
            self::$cart = null;
            return ['ok' => true, 'message' => 'Article retiré du panier.'];
        }
        $product = Product::find((int) $item['product_id']);
        $available = (int) ($product['stock_quantity'] ?? 0);
        if ($quantity > $available) {
            return ['ok' => false, 'message' => 'Stock insuffisant : ' . $available . ' unité(s) disponible(s).'];
        }
        Database::query('UPDATE cart_items SET quantity = ? WHERE id = ?', [$quantity, $itemId]);
        self::$cart = null;
        return ['ok' => true, 'message' => 'Quantité mise à jour.'];
    }

    public static function remove(int $itemId): void
    {
        $cart = self::current();
        Database::query('DELETE FROM cart_items WHERE id = ? AND cart_id = ?', [$itemId, $cart['id']]);
        self::$cart = null;
    }

    public static function clear(): void
    {
        $cart = self::current();
        Database::query('DELETE FROM cart_items WHERE cart_id = ?', [$cart['id']]);
        self::$cart = null;
    }

    public static function subtotal(): float
    {
        return array_sum(array_map(static fn ($i) => (float) $i['line_total'], self::items()));
    }

    public static function count(): int
    {
        $cart = self::current();
        return (int) Database::value('SELECT COALESCE(SUM(quantity),0) FROM cart_items WHERE cart_id = ?', [$cart['id']]);
    }
}
