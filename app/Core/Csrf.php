<?php
/**
 * CSRF 令牌
 */

declare(strict_types=1);

namespace App\Core;

class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verify(?string $token): bool
    {
        if (empty($_SESSION['_csrf']) || empty($token)) {
            return false;
        }
        return hash_equals($_SESSION['_csrf'], $token);
    }

    public static function check(): void
    {
        if (!self::verify($_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            http_response_code(419);
            die('CSRF 令牌校验失败，请刷新页面后重试。');
        }
    }
}
