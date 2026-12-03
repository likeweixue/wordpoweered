<?php
/**
 * 全局辅助函数
 */

declare(strict_types=1);

if (!function_exists('config')) {
    function config(?string $key = null, mixed $default = null): mixed
    {
        $cfg = $GLOBALS['wp_config'] ?? [];
        if ($key === null) {
            return $cfg;
        }
        $keys = explode('.', $key);
        $value = $cfg;
        foreach ($keys as $k) {
            if (is_array($value) && array_key_exists($k, $value)) {
                $value = $value[$k];
            } else {
                return $default;
            }
        }
        return $value;
    }
}

if (!function_exists('e')) {
    /** HTML 转义，防止 XSS */
    function e(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('url')) {
    /** 生成站点内绝对 URL */
    function url(string $path = ''): string
    {
        // 完整外链 / 协议相对地址 / data URI 原样返回，不再拼接站点域名
        if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'data:')) {
            return $path;
        }
        $base = config('app.url', '');
        if ($base === '') {
            $base = detect_base_url();
        } else {
            // 反代 / SSL 终止场景下，用当前请求的协议与主机覆盖配置值，
            // 避免配置里写死 http:// 导致 CSS/JS 被当作混合内容拦截、或跳转错误。
            $base = normalize_base_url($base);
        }
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('normalize_base_url')) {
    /** 用运行时探测到的协议+主机替换配置 base 的协议+主机，保留子路径 */
    function normalize_base_url(string $base): string
    {
        $runtime = detect_base_url(); // scheme://host
        $parts = parse_url($base);
        $path = $parts['path'] ?? '';
        return rtrim($runtime, '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('detect_base_url')) {
    function detect_base_url(): string
    {
        $scheme = 'http';
        if (
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || (($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '') === 'on')
            || (string)($_SERVER['SERVER_PORT'] ?? '') === '443'
        ) {
            $scheme = 'https';
        }
        $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
        // 站点根目录（项目根），不包含 public/ 子路径
        return $scheme . '://' . $host;
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path): never
    {
        header('Location: ' . url($path));
        exit;
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        $token = \App\Core\Csrf::token();
        return '<input type="hidden" name="_token" value="' . e($token) . '">';
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return \App\Core\Csrf::token();
    }
}

if (!function_exists('old')) {
    /** 获取上一次表单提交的值 */
    function old(string $key, mixed $default = ''): mixed
    {
        return $_SESSION['_old'][$key] ?? $default;
    }
}

if (!function_exists('flash')) {
    function flash(?string $type = null, ?string $message = null): mixed
    {
        if ($type === null && $message === null) {
            $messages = $_SESSION['_flash'] ?? [];
            unset($_SESSION['_flash']);
            return $messages;
        }
        $_SESSION['_flash'][$type][] = $message;
        return null;
    }
}

if (!function_exists('auth_user')) {
    function auth_user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return isset($_SESSION['user']);
    }
}

if (!function_exists('format_bytes')) {
    function format_bytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $size = (float)$bytes;
        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }
        return round($size, 1) . ' ' . $units[$i];
    }
}

if (!function_exists('excerpt')) {
    /** 生成文章摘要 */
    function excerpt(string $content, int $length = 200): string
    {
        $text = strip_tags($content);
        // 简单清理常见 Markdown 标记
        $text = preg_replace('/^#{1,6}\s+/m', '', $text);
        $text = preg_replace('/[*_~`>#]/', '', $text);
        $text = preg_replace('/\[([^\]]*)\]\([^)]*\)/', '$1', $text);
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        if (mb_strlen($text, 'UTF-8') <= $length) {
            return $text;
        }
        return mb_substr($text, 0, $length, 'UTF-8') . '…';
    }
}

if (!function_exists('time_ago')) {
    function time_ago(string $datetime): string
    {
        $time = strtotime($datetime);
        $diff = time() - $time;
        if ($diff < 60) {
            return '刚刚';
        } elseif ($diff < 3600) {
            return floor($diff / 60) . ' 分钟前';
        } elseif ($diff < 86400) {
            return floor($diff / 3600) . ' 小时前';
        } elseif ($diff < 2592000) {
            return floor($diff / 86400) . ' 天前';
        }
        return date('Y-m-d', $time);
    }
}

if (!function_exists('is_installed')) {
    function is_installed(): bool
    {
        static $installed = null;
        if ($installed === null) {
            $cfg = config();
            $installed = !empty($cfg['db']['database']) && !empty($cfg['db']['username']);
        }
        return $installed;
    }
}

if (!function_exists('setting')) {
    /** 读取站点设置（带缓存） */
    function setting(string $key, mixed $default = null): mixed
    {
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            try {
                $db = \App\Core\Database::getInstance();
                $rows = $db->query('SELECT `key`, `value` FROM settings')->fetchAll();
                foreach ($rows as $row) {
                    $cache[$row['key']] = $row['value'];
                }
            } catch (\Throwable $e) {
                return $default;
            }
        }
        return $cache[$key] ?? $default;
    }
}

if (!function_exists('render_content')) {
    /** 根据内容类型渲染正文 */
    function render_content(string $content, string $type = 'html'): string
    {
        return match ($type) {
            'markdown' => \App\Core\Markdown::parse($content),
            'bbcode'   => \App\Core\Bbcode::parse($content),
            'yitext'   => \App\Core\YiText::parse($content),
            default    => $content, // html 直接输出
        };
    }
}
