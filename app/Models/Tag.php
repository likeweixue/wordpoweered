<?php
/**
 * 标签模型
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Tag
{
    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT t.*, (SELECT COUNT(*) FROM post_tag pt WHERE pt.tag_id = t.id) AS post_count
             FROM tags t ORDER BY t.name ASC'
        );
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM tags WHERE id = ? LIMIT 1', [$id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM tags WHERE slug = ? LIMIT 1', [$slug]);
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO tags (name, slug) VALUES (?, ?)',
            [$data['name'], $data['slug']]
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
        return Database::execute('UPDATE tags SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
    }

    public static function delete(int $id): int
    {
        Database::execute('DELETE FROM post_tag WHERE tag_id = ?', [$id]);
        return Database::execute('DELETE FROM tags WHERE id = ?', [$id]);
    }

    public static function count(): int
    {
        return (int)Database::fetch('SELECT COUNT(*) AS c FROM tags')['c'];
    }
}
