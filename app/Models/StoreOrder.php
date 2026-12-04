<?php
/**
 * 商店订单模型
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Serial;

class StoreOrder
{
    public const STATUS_LABELS = [
        'pending'   => '待付款',
        'paid'      => '待发货',
        'shipped'   => '已发货',
        'completed' => '已完成',
        'cancelled' => '已取消',
    ];

    public const GROUPS = [
        'all'        => '全部',
        'unfinished' => '未完成',
        'completed'  => '已完成',
        'cancelled'  => '已取消',
    ];

    public static function label(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? $status;
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT o.*, u.nickname AS buyer_name, u.username AS buyer_username
             FROM store_orders o LEFT JOIN users u ON o.user_id = u.id
             WHERE o.id = ? LIMIT 1',
            [$id]
        );
    }

    public static function findByNo(string $orderNo): ?array
    {
        return Database::fetch(
            'SELECT o.*, u.nickname AS buyer_name, u.username AS buyer_username
             FROM store_orders o LEFT JOIN users u ON o.user_id = u.id
             WHERE o.order_no = ? LIMIT 1',
            [$orderNo]
        );
    }

    /** 按状态分组查询（all / unfinished / completed / cancelled） */
    public static function paginate(
        int $page = 1,
        int $perPage = 20,
        string $group = 'all',
        array $filters = []
    ): array {
        $where = [];
        $params = [];
        if ($group === 'unfinished') {
            $where[] = "o.status IN ('pending','paid','shipped')";
        } elseif ($group === 'completed') {
            $where[] = "o.status = 'completed'";
        } elseif ($group === 'cancelled') {
            $where[] = "o.status = 'cancelled'";
        }
        if (!empty($filters['user_id'])) {
            $where[] = 'o.user_id = ?';
            $params[] = (int)$filters['user_id'];
        }
        if (!empty($filters['search'])) {
            $where[] = '(o.order_no LIKE ? OR o.product_title LIKE ? OR o.trade_no LIKE ?)';
            $like = '%' . $filters['search'] . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $total = (int)Database::fetch('SELECT COUNT(*) AS c FROM store_orders o ' . $whereSql, $params)['c'];
        $offset = ($page - 1) * $perPage;
        $rows = Database::fetchAll(
            'SELECT o.*, u.nickname AS buyer_name, u.username AS buyer_username
             FROM store_orders o LEFT JOIN users u ON o.user_id = u.id
             ' . $whereSql . '
             ORDER BY o.created_at DESC
             LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );
        return ['total' => $total, 'items' => $rows];
    }

    public static function create(array $data): int
    {
        $id = Database::insert(
            'INSERT INTO store_orders (order_no, user_id, product_id, product_title, product_cover, quantity, amount, coupon_id, discount_amount, status, trade_no, buyer_note, address_snapshot, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [
                '',
                $data['user_id'] ?: null,
                $data['product_id'],
                $data['product_title'] ?? '',
                $data['product_cover'] ?? '',
                $data['quantity'] ?? 1,
                $data['amount'] ?? 0,
                $data['coupon_id'] ?: null,
                $data['discount_amount'] ?? 0,
                $data['status'] ?? 'pending',
                $data['trade_no'] ?? '',
                $data['buyer_note'] ?? '',
                $data['address_snapshot'] ?? '',
            ]
        );
        self::refreshNo($id);
        return $id;
    }

    public static function refreshNo(int $id): void
    {
        $mode = setting('store_order_no_mode', 'timestamp');
        $prefix = (string)setting('store_order_no_prefix', '');
        $no = Serial::make($mode, $id, $prefix);
        Database::execute('UPDATE store_orders SET order_no = ? WHERE id = ?', [$no, $id]);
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
        return Database::execute('UPDATE store_orders SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
    }

    /** 概览统计 */
    public static function stats(): array
    {
        $totalSales = (float)(Database::fetch("SELECT COALESCE(SUM(amount),0) AS s FROM store_orders WHERE status IN ('paid','shipped','completed')")['s'] ?? 0);
        $monthSales = (float)(Database::fetch("SELECT COALESCE(SUM(amount),0) AS s FROM store_orders WHERE status IN ('paid','shipped','completed') AND DATE_FORMAT(created_at,'%Y-%m') = DATE_FORMAT(NOW(),'%Y-%m')")['s'] ?? 0);
        $orderCount = (int)Database::fetch('SELECT COUNT(*) AS c FROM store_orders')['c'];
        $pendingCount = (int)Database::fetch("SELECT COUNT(*) AS c FROM store_orders WHERE status IN ('pending','paid')")['c'];
        $completedCount = (int)Database::fetch("SELECT COUNT(*) AS c FROM store_orders WHERE status = 'completed'")['c'];
        $buyerCount = (int)Database::fetch('SELECT COUNT(DISTINCT user_id) AS c FROM store_orders WHERE user_id IS NOT NULL')['c'];
        return compact('totalSales', 'monthSales', 'orderCount', 'pendingCount', 'completedCount', 'buyerCount');
    }
}
