<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Modèle Produit : catalogue, filtres, galerie, tailles, couleurs, variantes.
 */
final class Product
{
    public const SORTS = [
        'recent'     => 'Nouveautés',
        'price_asc'  => 'Prix croissant',
        'price_desc' => 'Prix décroissant',
        'name'       => 'Nom (A-Z)',
        'popular'    => 'Popularité',
    ];

    /** Liste paginée avec filtres du catalogue. */
    public static function search(array $filters = []): array
    {
        $where = ['p.is_active = 1', 'p.archived_at IS NULL'];
        $params = [];

        if (!empty($filters['q'])) {
            $where[] = '(p.name LIKE ? OR p.reference LIKE ? OR p.short_description LIKE ? OR p.description LIKE ?)';
            $like = '%' . $filters['q'] . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }
        if (!empty($filters['size'])) {
            $where[] = 'EXISTS (SELECT 1 FROM product_sizes s WHERE s.product_id = p.id AND s.size = ? AND s.stock_quantity > 0)';
            $params[] = $filters['size'];
        }
        if (!empty($filters['color'])) {
            $where[] = 'EXISTS (SELECT 1 FROM product_colors c WHERE c.product_id = p.id AND c.color_name = ?)';
            $params[] = $filters['color'];
        }
        if (isset($filters['min_price']) && $filters['min_price'] !== '' && $filters['min_price'] !== null) {
            $where[] = 'COALESCE(NULLIF(p.sale_price, 0), p.price) >= ?';
            $params[] = (float) $filters['min_price'];
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '' && $filters['max_price'] !== null) {
            $where[] = 'COALESCE(NULLIF(p.sale_price, 0), p.price) <= ?';
            $params[] = (float) $filters['max_price'];
        }
        if (!empty($filters['new'])) {
            $where[] = 'p.is_new = 1';
        }
        if (!empty($filters['sale'])) {
            $where[] = 'p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.price';
        }
        if (!empty($filters['in_stock'])) {
            $where[] = 'p.stock_quantity > 0';
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $sort = $filters['sort'] ?? 'recent';
        $orderSql = match ($sort) {
            'price_asc'  => 'COALESCE(NULLIF(p.sale_price, 0), p.price) ASC, p.id DESC',
            'price_desc' => 'COALESCE(NULLIF(p.sale_price, 0), p.price) DESC, p.id DESC',
            'name'       => 'p.name ASC',
            'popular'    => 'sold_count DESC, p.id DESC',
            default      => 'p.created_at DESC, p.id DESC',
        };

        $perPage = max(1, (int) ($filters['per_page'] ?? 12));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $offset = ($page - 1) * $perPage;

        $total = (int) Database::value(
            "SELECT COUNT(*) FROM products p {$whereSql}",
            $params
        );

        $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
                       (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi
                          JOIN orders o ON o.id = oi.order_id
                         WHERE oi.product_id = p.id AND o.status <> 'cancelled') AS sold_count,
                       (SELECT file_path FROM product_images pi WHERE pi.product_id = p.id
                         ORDER BY pi.is_primary DESC, pi.position ASC, pi.id ASC LIMIT 1) AS primary_image
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id
                {$whereSql}
                ORDER BY {$orderSql}
                LIMIT {$perPage} OFFSET {$offset}";

        $items = Database::fetchAll($sql, $params);

        return [
            'items'     => $items,
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?',
            [$id]
        );
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p LEFT JOIN categories c ON c.id = p.category_id
             WHERE p.slug = ? AND p.archived_at IS NULL',
            [$slug]
        );
    }

    public static function images(int $productId): array
    {
        return Database::fetchAll(
            'SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, position ASC, id ASC',
            [$productId]
        );
    }

    public static function sizes(int $productId): array
    {
        return Database::fetchAll(
            'SELECT * FROM product_sizes WHERE product_id = ? ORDER BY id ASC',
            [$productId]
        );
    }

    public static function colors(int $productId): array
    {
        return Database::fetchAll('SELECT * FROM product_colors WHERE product_id = ? ORDER BY id ASC', [$productId]);
    }

    public static function related(array $product, int $limit = 4): array
    {
        return Database::fetchAll(
            "SELECT p.*,
                    (SELECT file_path FROM product_images pi WHERE pi.product_id = p.id
                      ORDER BY pi.is_primary DESC, pi.position ASC LIMIT 1) AS primary_image
             FROM products p
             WHERE p.is_active = 1 AND p.archived_at IS NULL AND p.id <> ?
               AND (p.category_id = ? OR ? IS NULL)
             ORDER BY RAND() LIMIT {$limit}",
            [(int) $product['id'], $product['category_id'], $product['category_id']]
        );
    }

    public static function featured(int $limit = 8): array
    {
        return Database::fetchAll(
            "SELECT p.*, (SELECT file_path FROM product_images pi WHERE pi.product_id = p.id
                            ORDER BY pi.is_primary DESC, pi.position ASC LIMIT 1) AS primary_image
             FROM products p
             WHERE p.is_active = 1 AND p.archived_at IS NULL AND p.is_featured = 1
             ORDER BY p.updated_at DESC LIMIT {$limit}"
        );
    }

    public static function newArrivals(int $limit = 8): array
    {
        return Database::fetchAll(
            "SELECT p.*, (SELECT file_path FROM product_images pi WHERE pi.product_id = p.id
                            ORDER BY pi.is_primary DESC, pi.position ASC LIMIT 1) AS primary_image
             FROM products p
             WHERE p.is_active = 1 AND p.archived_at IS NULL
             ORDER BY p.created_at DESC LIMIT {$limit}"
        );
    }

    public static function onSale(int $limit = 8): array
    {
        return Database::fetchAll(
            "SELECT p.*, (SELECT file_path FROM product_images pi WHERE pi.product_id = p.id
                            ORDER BY pi.is_primary DESC, pi.position ASC LIMIT 1) AS primary_image
             FROM products p
             WHERE p.is_active = 1 AND p.archived_at IS NULL
               AND p.sale_price IS NOT NULL AND p.sale_price > 0 AND p.sale_price < p.price
             ORDER BY (p.price - p.sale_price) DESC LIMIT {$limit}"
        );
    }

    /** Toutes les tailles disponibles (pour les filtres). */
    public static function availableSizes(): array
    {
        return array_column(Database::fetchAll(
            'SELECT DISTINCT size FROM product_sizes ORDER BY size ASC'
        ), 'size');
    }

    public static function availableColors(): array
    {
        return Database::fetchAll(
            'SELECT color_name, MIN(color_hex) AS color_hex FROM product_colors GROUP BY color_name ORDER BY color_name ASC'
        );
    }

    /** Génère une référence unique : ZS-XXXX. */
    public static function generateReference(): string
    {
        do {
            $reference = 'ZS-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        } while (Database::value('SELECT id FROM products WHERE reference = ?', [$reference]));
        return $reference;
    }

    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = slugify($name);
        $slug = $base;
        $i = 2;
        while (true) {
            $existing = Database::value('SELECT id FROM products WHERE slug = ?', [$slug]);
            if (!$existing || (int) $existing === $ignoreId) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }
}
