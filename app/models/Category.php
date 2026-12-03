<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

final class Category
{
    public static function all(bool $onlyActive = true): array
    {
        $sql = 'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id
                              AND p.is_active = 1 AND p.archived_at IS NULL) AS product_count
                FROM categories c';
        if ($onlyActive) {
            $sql .= ' WHERE c.is_active = 1';
        }
        $sql .= ' ORDER BY c.position ASC, c.name ASC';
        return Database::fetchAll($sql);
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM categories WHERE id = ?', [$id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM categories WHERE slug = ? AND is_active = 1', [$slug]);
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = slugify($name);
        $slug = $base;
        $i = 2;
        while (true) {
            $existing = Database::value('SELECT id FROM categories WHERE slug = ?', [$slug]);
            if (!$existing || (int) $existing === $ignoreId) {
                return $slug;
            }
            $slug = $base . '-' . $i++;
        }
    }
}
