<?php
/**
 * 用户认证
 */

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

class Auth
{
    /** 尝试登录 */
    public static function attempt(string $username, string $password): bool
    {
        $user = User::findByUsername($username);
        if ($user === null) {
            return false;
        }
        if (!password_verify($password, $user['password'])) {
            return false;
        }
        self::login($user);
        return true;
    }

    /** 写入会话 */
    public static function login(array $user): void
    {
        $_SESSION['user'] = [
            'id'         => (int)$user['id'],
            'username'   => $user['username'],
            'nickname'   => $user['nickname'] ?? $user['username'],
            'email'      => $user['email'] ?? '',
            'role'       => $user['role'] ?? 'subscriber',
            'avatar'     => $user['avatar'] ?? '',
            'bio'        => $user['bio'] ?? '',
            'created_at' => $user['created_at'] ?? '',
        ];
        session_regenerate_id(true);
    }

    public static function logout(): void
    {
        unset($_SESSION['user']);
        session_regenerate_id(true);
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']);
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function id(): int
    {
        return (int)($_SESSION['user']['id'] ?? 0);
    }

    /** 是否为管理员（可进入后台管理） */
    public static function isAdmin(): bool
    {
        $role = $_SESSION['user']['role'] ?? '';
        return in_array($role, ['admin', 'editor'], true);
    }

    /** 是否具有最高权限 */
    public static function isSuperAdmin(): bool
    {
        return ($_SESSION['user']['role'] ?? '') === 'admin';
    }
}
