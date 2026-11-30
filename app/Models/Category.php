<?php
/**
 * 分类模型
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Category
{
    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id) AS post_count
             FROM categories c ORDER BY c.name ASC'
        );
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM categories WHERE id = ? LIMIT 1', [$id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM categories WHERE slug = ? LIMIT 1', [$slug]);
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)',
            [$data['name'], $data['slug'], $data['description'] ?? '']
        );
    }

    public static function update(int $id, array $data): int
    {
        $sets = [];
        $params = [];
        foreach ($data as $key => $value) {
            $sets[] = "`$key` = ?";
            $params[] = $value;
        }
        $params[] = $id;
        return Database::execute('UPDATE categories SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
    }

    public static function delete(int $id): int
    {
        Database::execute('UPDATE posts SET category_id = NULL WHERE category_id = ?', [$id]);
        return Database::execute('DELETE FROM categories WHERE id = ?', [$id]);
    }

    public static function count(): int
    {
        return (int)Database::fetch('SELECT COUNT(*) AS c FROM categories')['c'];
    }
}
