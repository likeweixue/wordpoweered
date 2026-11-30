<?php
/**
 * 菜单项模型
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class MenuItem
{
    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO menu_items (menu_id, parent_id, title, url, type, target, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $data['menu_id'],
                $data['parent_id'] ?? 0,
                $data['title'],
                $data['url'],
                $data['type'] ?? 'custom',
                $data['target'] ?? '_self',
                $data['sort_order'] ?? 0,
            ]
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
        return Database::execute('UPDATE menu_items SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
    }

    public static function delete(int $id): int
    {
        // 删除子项
        Database::execute('DELETE FROM menu_items WHERE parent_id = ?', [$id]);
        return Database::execute('DELETE FROM menu_items WHERE id = ?', [$id]);
    }
}
