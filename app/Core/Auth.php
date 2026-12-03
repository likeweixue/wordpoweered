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
            'id'                => (int)$user['id'],
            'username'          => $user['username'],
            'nickname'          => $user['nickname'] ?? $user['username'],
            'email'             => $user['email'] ?? '',
            'role'              => $user['role'] ?? 'subscriber',
            'avatar'            => $user['avatar'] ?? '',
            'bio'               => $user['bio'] ?? '',
            'created_at'        => $user['created_at'] ?? '',
            'security_settings' => $user['security_settings'] ?? null,
        ];
        session_regenerate_id(true);
        self::registerSession((int)$user['id']);
    }

    public static function logout(): void
    {
        self::removeSession();
        unset($_SESSION['user']);
        session_regenerate_id(true);
    }

    public static function check(): bool
    {
        if (!isset($_SESSION['user'])) {
            return false;
        }
        return self::touchSession();
    }

    /** 记录当前会话（登录设备） */
    private static function registerSession(int $userId): void
    {
        try {
            $sid = session_id();
            if ($sid === '' || $userId <= 0) {
                return;
            }
            $ip = self::clientIp();
            // 异地登录通知（可在「安全」中关闭）
            $sec = json_decode((string)($_SESSION['user']['security_settings'] ?? ''), true);
            $loginNotify = is_array($sec) ? (int)($sec['login_notify'] ?? 1) : 1;
            if ($loginNotify !== 0) {
                $prev = Database::fetch(
                    'SELECT ip, user_agent FROM user_sessions WHERE user_id = ? AND session_id <> ? ORDER BY last_seen_at DESC LIMIT 1',
                    [$userId, $sid]
                );
                if ($prev && !empty($prev['ip']) && $prev['ip'] !== $ip && $ip !== '') {
                    $ua = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
                    Database::insert(
                        'INSERT INTO user_notifications (user_id, type, title, content, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())',
                        [
                            $userId,
                            'security',
                            '检测到新的登录',
                            '新 IP：' . $ip . ' · 上次登录 IP：' . $prev['ip'] . ' · 设备：' . $ua,
                        ]
                    );
                }
            }
            Database::execute('DELETE FROM user_sessions WHERE session_id = ?', [$sid]);
            Database::insert(
                'INSERT INTO user_sessions (user_id, session_id, ip, user_agent, created_at, last_seen_at, revoked) VALUES (?, ?, ?, ?, NOW(), NOW(), 0)',
                [$userId, $sid, $ip, mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255)]
            );
        } catch (\Throwable $e) {
            // 未执行数据表迁移时忽略，不影响登录
        }
    }

    /** 删除当前会话记录 */
    private static function removeSession(): void
    {
        try {
            Database::execute('DELETE FROM user_sessions WHERE session_id = ?', [session_id()]);
        } catch (\Throwable $e) {
        }
    }

    /** 校验会话是否已被撤销，并刷新活跃时间 */
    private static function touchSession(): bool
    {
        static $valid = null;
        if ($valid !== null) {
            return $valid;
        }
        $valid = true;
        try {
            $sid = session_id();
            if ($sid === '') {
                return true;
            }
            $row = Database::fetch('SELECT id, revoked, last_seen_at FROM user_sessions WHERE session_id = ? LIMIT 1', [$sid]);
            if ($row === null) {
                // 兼容旧会话：首次访问时补写记录
                self::registerSession((int)($_SESSION['user']['id'] ?? 0));
                return true;
            }
            if ((int)$row['revoked'] === 1) {
                unset($_SESSION['user']);
                $valid = false;
                return false;
            }
            // 空闲超时自动退出：超过设定分钟数无操作则撤销会话
            $sec = json_decode((string)($_SESSION['user']['security_settings'] ?? ''), true);
            if (is_array($sec) && !empty($sec['idle_logout_enabled'])) {
                $idleMinutes = (int)($sec['idle_minutes'] ?? 30);
                if ($idleMinutes > 0 && !empty($row['last_seen_at'])) {
                    $last = strtotime((string)$row['last_seen_at']);
                    if ($last !== false && (time() - $last) > $idleMinutes * 60) {
                        Database::execute('UPDATE user_sessions SET revoked = 1 WHERE id = ?', [(int)$row['id']]);
                        \flash('error', '因长时间未操作，已自动退出登录，请重新登录。');
                        unset($_SESSION['user']);
                        $valid = false;
                        return false;
                    }
                }
            }
            Database::execute('UPDATE user_sessions SET last_seen_at = NOW() WHERE id = ?', [(int)$row['id']]);
        } catch (\Throwable $e) {
            // 表不存在时按已登录处理
        }
        return true;
    }

    public static function clientIp(): string
    {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
        if (str_contains($ip, ',')) {
            $ip = trim(explode(',', $ip)[0]);
        }
        return mb_substr($ip, 0, 45);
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
