<?php
/**
 * 商店优惠券模型
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class StoreCoupon
{
    public static function all(): array
    {
        return Database::fetchAll('SELECT * FROM store_coupons ORDER BY created_at DESC');
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM store_coupons WHERE id = ? LIMIT 1', [$id]);
    }

    /** 按券码查找可用优惠券 */
    public static function findUsable(string $code): ?array
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return null;
        }
        $coupon = Database::fetch('SELECT * FROM store_coupons WHERE code = ? LIMIT 1', [$code]);
        if ($coupon === null || (int)$coupon['status'] !== 1) {
            return null;
        }
        if ($coupon['expires_at'] && strtotime((string)$coupon['expires_at']) < time()) {
            return null;
        }
        if ((int)$coupon['total'] > 0 && (int)$coupon['used'] >= (int)$coupon['total']) {
            return null;
        }
        return $coupon;
    }

    /** 计算优惠金额 */
    public static function discountFor(array $coupon, float $amount): float
    {
        if ($amount < (float)$coupon['min_amount']) {
            return 0.0;
        }
        if ($coupon['type'] === 'percent') {
            // value 存百分比，如 10 表示 9 折（减 10%）
            $discount = $amount * ((float)$coupon['value'] / 100);
        } else {
            $discount = (float)$coupon['value'];
        }
        return round(min($discount, $amount), 2);
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO store_coupons (code, type, value, min_amount, total, used, status, expires_at, created_at)
             VALUES (?, ?, ?, ?, ?, 0, ?, ?, NOW())',
            [
                strtoupper($data['code']),
                $data['type'] ?? 'fixed',
                $data['value'] ?? 0,
                $data['min_amount'] ?? 0,
                $data['total'] ?? 0,
                $data['status'] ?? 1,
                $data['expires_at'] ?: null,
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
        return Database::execute('UPDATE store_coupons SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
    }

    public static function delete(int $id): int
    {
        return Database::execute('DELETE FROM store_coupons WHERE id = ?', [$id]);
    }

    public static function markUsed(int $id): void
    {
        Database::execute('UPDATE store_coupons SET used = used + 1 WHERE id = ?', [$id]);
    }
}
