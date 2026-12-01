<?php
/**
 * 说说模型
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Say
{
    public static function paginate(int $page = 1, int $perPage = 20): array
    {
        $total = (int)Database::fetch('SELECT COUNT(*) AS c FROM says')['c'];
        $offset = ($page - 1) * $perPage;
        $items = Database::fetchAll(
            'SELECT s.*, u.nickname AS author_name FROM says s
             LEFT JOIN users u ON s.author_id = u.id
             ORDER BY s.created_at DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
        );
        return ['total' => $total, 'items' => $items];
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO says (content, author_id, status, created_at) VALUES (?, ?, ?, NOW())',
            [$data['content'], $data['author_id'], $data['status'] ?? 'published']
        );
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM says WHERE id = ?', [$id]);
    }
}
