<?php
/**
 * 页面模型（独立页面，如关于、联系等）
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Page
{
    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM pages WHERE id = ? LIMIT 1', [$id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM pages WHERE slug = ? AND status = ? LIMIT 1', [$slug, 'published']);
    }

    public static function all(string $status = 'all'): array
    {
        if ($status === 'all') {
            return Database::fetchAll('SELECT * FROM pages ORDER BY id DESC');
        }
        return Database::fetchAll('SELECT * FROM pages WHERE status = ? ORDER BY id DESC', [$status]);
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO pages (title, slug, content, status, author_id, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, NOW(), NOW())',
            [$data['title'], $data['slug'], $data['content'], $data['status'] ?? 'published', $data['author_id']]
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
        $sets[] = 'updated_at = NOW()';
        $params[] = $id;
        return Database::execute('UPDATE pages SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
    }

    public static function delete(int $id): int
    {
        return Database::execute('DELETE FROM pages WHERE id = ?', [$id]);
    }

    public static function count(string $status = 'all'): int
    {
        if ($status === 'all') {
            return (int)Database::fetch('SELECT COUNT(*) AS c FROM pages')['c'];
        }
        return (int)Database::fetch('SELECT COUNT(*) AS c FROM pages WHERE status = ?', [$status])['c'];
    }
}
