<?php
/**
 * 附件模型
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class Attachment
{
    public static function paginate(int $page = 1, int $perPage = 24): array
    {
        $total = (int)Database::fetch('SELECT COUNT(*) AS c FROM attachments')['c'];
        $offset = ($page - 1) * $perPage;
        $items = Database::fetchAll(
            'SELECT * FROM attachments ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
        );
        return ['total' => $total, 'items' => $items];
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO attachments (filename, path, mime, size, user_id, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())',
            [$data['filename'], $data['path'], $data['mime'] ?? '', $data['size'] ?? 0, $data['user_id'] ?? null]
        );
    }

    public static function delete(int $id): ?array
    {
        $att = Database::fetch('SELECT * FROM attachments WHERE id = ?', [$id]);
        if ($att === null) {
            return null;
        }
        Database::execute('DELETE FROM attachments WHERE id = ?', [$id]);
        return $att;
    }

    public static function count(): int
    {
        return (int)Database::fetch('SELECT COUNT(*) AS c FROM attachments')['c'];
    }
}
