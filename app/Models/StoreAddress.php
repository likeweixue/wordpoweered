<?php
/**
 * 商店收货地址模型
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class StoreAddress
{
    public static function byUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT * FROM store_addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC',
            [$userId]
        );
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM store_addresses WHERE id = ? LIMIT 1', [$id]);
    }

    public static function create(int $userId, array $data): int
    {
        if (!empty($data['is_default'])) {
            Database::execute('UPDATE store_addresses SET is_default = 0 WHERE user_id = ?', [$userId]);
        }
        return Database::insert(
            'INSERT INTO store_addresses (user_id, name, phone, region, detail, is_default, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [
                $userId,
                $data['name'],
                $data['phone'] ?? '',
                $data['region'] ?? '',
                $data['detail'] ?? '',
                !empty($data['is_default']) ? 1 : 0,
            ]
        );
    }

    public static function delete(int $id, int $userId): int
    {
        return Database::execute('DELETE FROM store_addresses WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public static function snapshot(array $address): string
    {
        return trim(implode(' ', array_filter([
            $address['name'] ?? '',
            $address['phone'] ?? '',
            $address['region'] ?? '',
            $address['detail'] ?? '',
        ])));
    }
}
