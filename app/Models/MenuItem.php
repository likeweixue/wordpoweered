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

    /** 批量更新菜单项顺序与层级（用于拖拽排序） */
    public static function reorder(array $items): void
    {
        foreach ($items as $item) {
            if (!isset($item['id'])) {
                continue;
            }
            Database::execute(
                'UPDATE menu_items SET parent_id = ?, sort_order = ? WHERE id = ?',
                [
                    (int)($item['parent_id'] ?? 0),
                    (int)($item['sort_order'] ?? 0),
                    (int)$item['id'],
                ]
            );
        }
    }

    /** 获取某菜单下的所有菜单项（含层级，供拖拽排序展示） */
    public static function tree(int $menuId): array
    {
        $items = Database::fetchAll(
            'SELECT * FROM menu_items WHERE menu_id = ? ORDER BY sort_order ASC, id ASC',
            [$menuId]
        );
        $byParent = [];
        foreach ($items as $item) {
            $byParent[(int)$item['parent_id']][] = $item;
        }
        $result = [];
        self::build($byParent, 0, $result, 0);
        return $result;
    }

    private static function build(array $byParent, int $parentId, array &$result, int $depth): void
    {
        if (!isset($byParent[$parentId])) {
            return;
        }
        foreach ($byParent[$parentId] as $item) {
            $item['depth'] = $depth;
            $result[] = $item;
            self::build($byParent, (int)$item['id'], $result, $depth + 1);
        }
    }
}
