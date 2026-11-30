<?php
/**
 * 用户模型
 */

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class User
{
    public static function findByUsername(string $username): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE username = ? LIMIT 1', [$username]);
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE email = ? LIMIT 1', [$email]);
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE id = ? LIMIT 1', [$id]);
    }

    public static function all(int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        return Database::fetchAll('SELECT * FROM users ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset);
    }

    public static function count(): int
    {
        return (int)Database::fetch('SELECT COUNT(*) AS c FROM users')['c'];
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO users (username, password, nickname, email, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())',
            [$data['username'], $data['password'], $data['nickname'] ?? $data['username'], $data['email'] ?? '', $data['role'] ?? 'subscriber']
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
        return Database::execute('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
    }

    public static function delete(int $id): int
    {
        return Database::execute('DELETE FROM users WHERE id = ?', [$id]);
    }
}
