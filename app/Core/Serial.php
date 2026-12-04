<?php
/**
 * 编号生成器（商品号 / 订单号）
 * 支持：自增序号、时间戳、UUID、雪花 ID
 */

declare(strict_types=1);

namespace App\Core;

class Serial
{
    public const MODES = [
        'increment' => '自增序号（1, 2, 3…）',
        'timestamp' => '时间戳（20261204153000）',
        'uuid'      => 'UUID（随机唯一）',
        'snowflake' => '雪花 ID（趋势递增）',
    ];

    /** 生成编号；increment 模式需要传入记录 ID */
    public static function make(string $mode, int $id = 0, string $prefix = ''): string
    {
        switch ($mode) {
            case 'timestamp':
                $value = date('YmdHis') . str_pad((string)random_int(0, 999), 3, '0', STR_PAD_LEFT);
                break;
            case 'uuid':
                $value = self::uuid();
                break;
            case 'snowflake':
                $value = self::snowflake();
                break;
            case 'increment':
            default:
                $value = (string)$id;
                break;
        }
        return $prefix !== '' ? $prefix . $value : $value;
    }

    public static function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /** 简化雪花：毫秒时间戳(41) + 机器位随机(10) + 序列(12) */
    public static function snowflake(): string
    {
        $ms = (int)floor(microtime(true) * 1000);
        $machine = random_int(0, 1023);
        $seq = random_int(0, 4095);
        return (string)(($ms - 1609459200000) * 1024 * 4096 + $machine * 4096 + $seq);
    }
}
