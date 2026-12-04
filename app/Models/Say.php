<?php
/**
 * 说说模型
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Say
{
    /**
     * 分页查询说说
     * @param array $filters 支持 author_id / username / author_only
     */
    public static function paginate(int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $where = [];
        $params = [];
        if (!empty($filters['author_id'])) {
            $where[] = 's.author_id = ?';
            $params[] = (int)$filters['author_id'];
        }
        if (!empty($filters['username'])) {
            $where[] = 'u.username = ?';
            $params[] = $filters['username'];
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $total = (int)Database::fetch(
            'SELECT COUNT(*) AS c FROM says s LEFT JOIN users u ON s.author_id = u.id ' . $whereSql,
            $params
        )['c'];
        $offset = ($page - 1) * $perPage;
        $items = Database::fetchAll(
            'SELECT s.*, u.nickname AS author_name, u.username AS author_username, u.avatar AS author_avatar
             FROM says s LEFT JOIN users u ON s.author_id = u.id
             ' . $whereSql . '
             ORDER BY s.created_at DESC LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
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

    /** 有说说的用户列表（用于后台筛选） */
    public static function authors(): array
    {
        return Database::fetchAll(
            'SELECT u.id, u.username, u.nickname, COUNT(s.id) AS say_count
             FROM says s JOIN users u ON s.author_id = u.id
             GROUP BY u.id, u.username, u.nickname
             ORDER BY say_count DESC'
        );
    }
}
