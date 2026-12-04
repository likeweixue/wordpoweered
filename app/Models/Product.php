<?php
/**
 * 商品模型
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Serial;

class Product
{
    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug, u.nickname AS author_name
             FROM products p
             LEFT JOIN product_categories c ON p.category_id = c.id
             LEFT JOIN users u ON p.author_id = u.id
             WHERE p.id = ? LIMIT 1',
            [$id]
        );
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug, u.nickname AS author_name
             FROM products p
             LEFT JOIN product_categories c ON p.category_id = c.id
             LEFT JOIN users u ON p.author_id = u.id
             WHERE p.slug = ? AND p.status = ? LIMIT 1',
            [$slug, 'published']
        );
    }

    public static function paginate(
        int $page = 1,
        int $perPage = 12,
        string $status = 'published',
        ?int $categoryId = null,
        ?string $search = null,
        array $filters = []
    ): array {
        $where = [];
        $params = [];
        if ($status !== 'all') {
            $where[] = 'p.status = ?';
            $params[] = $status;
        }
        if ($categoryId !== null) {
            $where[] = 'p.category_id = ?';
            $params[] = $categoryId;
        }
        if ($search !== null && $search !== '') {
            $where[] = '(p.title LIKE ? OR p.description LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        if (!empty($filters['author_id'])) {
            $where[] = 'p.author_id = ?';
            $params[] = (int)$filters['author_id'];
        }
        if (!empty($filters['tag_id'])) {
            $where[] = 'p.id IN (SELECT product_id FROM product_tag WHERE tag_id = ?)';
            $params[] = (int)$filters['tag_id'];
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $total = (int)Database::fetch('SELECT COUNT(*) AS c FROM products p ' . $whereSql, $params)['c'];
        $offset = ($page - 1) * $perPage;
        $rows = Database::fetchAll(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug, u.nickname AS author_name
             FROM products p
             LEFT JOIN product_categories c ON p.category_id = c.id
             LEFT JOIN users u ON p.author_id = u.id
             ' . $whereSql . '
             ORDER BY p.sort_order DESC, p.created_at DESC
             LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );
        return ['total' => $total, 'items' => $rows];
    }

    public static function create(array $data): int
    {
        $id = Database::insert(
            'INSERT INTO products (product_no, title, slug, description, content, cover, price, original_price, category_id, author_id, status, stock, sales, delivery_text, delivery_file, sort_order, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, NOW(), NOW())',
            [
                '',
                $data['title'],
                $data['slug'],
                $data['description'] ?? '',
                $data['content'] ?? '',
                $data['cover'] ?? '',
                $data['price'] ?? 0,
                $data['original_price'] ?? 0,
                $data['category_id'] ?: null,
                $data['author_id'],
                $data['status'] ?? 'draft',
                $data['stock'] ?? -1,
                $data['delivery_text'] ?? '',
                $data['delivery_file'] ?? '',
                $data['sort_order'] ?? 0,
            ]
        );
        self::refreshNo($id);
        return $id;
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
        $rows = Database::execute('UPDATE products SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
        self::refreshNo($id);
        return $rows;
    }

    /** 按设置生成商品号（自增模式需知道 ID） */
    public static function refreshNo(int $id): void
    {
        $mode = setting('store_product_no_mode', 'increment');
        $prefix = (string)setting('store_product_no_prefix', '');
        $no = Serial::make($mode, $id, $prefix);
        Database::execute('UPDATE products SET product_no = ? WHERE id = ?', [$no, $id]);
    }

    public static function delete(int $id): int
    {
        Database::execute('DELETE FROM product_tag WHERE product_id = ?', [$id]);
        return Database::execute('DELETE FROM products WHERE id = ?', [$id]);
    }

    public static function tags(int $productId): array
    {
        return Database::fetchAll(
            'SELECT t.* FROM product_tags t
             JOIN product_tag pt ON pt.tag_id = t.id
             WHERE pt.product_id = ? ORDER BY t.name ASC',
            [$productId]
        );
    }

    public static function syncTags(int $productId, array $tagIds): void
    {
        Database::execute('DELETE FROM product_tag WHERE product_id = ?', [$productId]);
        foreach (array_unique($tagIds) as $tagId) {
            Database::execute('INSERT INTO product_tag (product_id, tag_id) VALUES (?, ?)', [$productId, (int)$tagId]);
        }
    }

    /** 生成可访问且不重复的商品 slug */
    public static function uniqueSlug(string $title, string $slug = '', int $excludeId = 0): string
    {
        $slug = trim($slug);
        $base = trim((string)preg_replace('/[^a-zA-Z0-9\x{4e00}-\x{9fa5}-]+/u', '-', $slug !== '' ? $slug : $title), '-');
        if ($base === '') {
            $base = 'product';
        }
        $candidate = $base;
        $suffix = 2;
        while (($existing = self::findBySlugAny($candidate)) !== null && (int)$existing['id'] !== $excludeId) {
            $candidate = $base . '-' . $suffix++;
        }
        return $candidate;
    }

    private static function findBySlugAny(string $slug): ?array
    {
        return Database::fetch('SELECT id FROM products WHERE slug = ? LIMIT 1', [$slug]);
    }

    /** 增加销量 */
    public static function addSales(int $id, int $qty = 1): void
    {
        Database::execute('UPDATE products SET sales = sales + ? WHERE id = ?', [$qty, $id]);
    }

    public static function count(string $status = 'all'): int
    {
        if ($status === 'all') {
            return (int)Database::fetch('SELECT COUNT(*) AS c FROM products')['c'];
        }
        return (int)Database::fetch('SELECT COUNT(*) AS c FROM products WHERE status = ?', [$status])['c'];
    }
}
