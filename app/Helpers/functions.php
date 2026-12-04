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

if (!function_exists('wp_media_field')) {
    /** 通用媒体选择器（隐藏字段 id 约定为 {$name}-input） */
    function wp_media_field(string $name, string $value, string $text = '选择图片'): string
    {
        $previewId = 'media-preview-' . $name;
        $has = $value !== '';
        ob_start();
        ?>
        <div class="media-field" data-name="<?php echo e($name); ?>">
            <div class="upload-zone" id="media-zone-<?php echo e($name); ?>" onclick="wp_toggle_upload_panel('<?php echo e($name); ?>')" style="<?php echo $has ? 'display:none;' : ''; ?>">
                <span class="upload-zone-plus">+</span>
                <span class="upload-zone-text"><?php echo e($text); ?></span>
            </div>
            <div class="upload-panel" id="upload-panel-<?php echo e($name); ?>" style="display:none;">
                <label for="media-file-<?php echo e($name); ?>" class="upload-option" style="cursor:pointer;">上传</label>
                <button type="button" class="upload-option" onclick="wp_open_attachment_library('<?php echo e($name); ?>')">附件库</button>
                <button type="button" class="upload-option" onclick="wp_show_link_input('<?php echo e($name); ?>')">链接</button>
            </div>
            <input type="file" name="<?php echo e($name); ?>_file" id="media-file-<?php echo e($name); ?>" accept="image/*" style="display:none;"
                   onchange="wp_media_file_change('<?php echo e($name); ?>', '<?php echo e($name); ?>-input', '<?php echo $previewId; ?>')">
            <div class="hint" id="media-name-<?php echo e($name); ?>" style="margin-left:0;"></div>
            <div class="media-preview-wrap" id="media-wrap-<?php echo e($name); ?>" style="<?php echo $has ? '' : 'display:none;'; ?>">
                <img id="<?php echo $previewId; ?>" src="<?php echo e($value); ?>" style="max-height:56px; border-radius:2px; border:1px solid #e5e5e5; display:block;">
                <button type="button" class="media-dots-btn" onclick="wp_toggle_media_menu(event, '<?php echo e($name); ?>')" title="更多操作" aria-label="更多操作">
                    <svg viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M5 10a2 2 0 1 1 0 4 2 2 0 0 1 0-4zm7 0a2 2 0 1 1 0 4 2 2 0 0 1 0-4zm7 0a2 2 0 1 1 0 4 2 2 0 0 1 0-4z"></path></svg>
                </button>
                <div class="media-dots-menu" id="media-menu-<?php echo e($name); ?>" style="display:none;">
                    <button type="button" onclick="wp_media_upload('<?php echo e($name); ?>')">上传</button>
                    <button type="button" onclick="wp_open_attachment_library('<?php echo e($name); ?>')">从附件库选择</button>
                    <button type="button" onclick="wp_media_link('<?php echo e($name); ?>')">图床链接</button>
                    <button type="button" class="danger" onclick="wp_media_delete('<?php echo e($name); ?>')">删除</button>
                </div>
            </div>
            <div class="upload-link-row" id="upload-link-row-<?php echo e($name); ?>" style="display:none;">
                <input type="text" placeholder="粘贴图片链接 (https://...)"><button type="button" class="btn btn-sm btn-primary" onclick="wp_apply_media_url('<?php echo e($name); ?>', '<?php echo e($name); ?>-input', '<?php echo $previewId; ?>')">确定</button>
            </div>
        </div>
        <?php
        return (string)ob_get_clean();
    }
}

if (!function_exists('wp_media_value')) {
    /** 保存时处理上传文件，返回最终地址 */
    function wp_media_value(string $name, string $current, string $folder = 'brand'): string
    {
        if (!empty($_FILES[$name . '_file']['name']) && ($_FILES[$name . '_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $up = \App\Core\Upload::file($_FILES[$name . '_file'], $folder);
            if ($up['success']) {
                return $up['path'];
            }
            flash('error', $up['error']);
        }
        return trim($_POST[$name] ?? $current);
    }
}

if (!function_exists('wp_admin_search')) {
    /**
     * 后台搜索框：默认收起为放大镜图标，点击展开为输入框
     *
     * @param string $page        当前后台页面 key（如 posts）
     * @param array  $hidden      需要随表单提交的隐藏字段
     * @param string $placeholder 输入框占位文字
     * @param string $value       当前搜索关键词（有值时默认展开）
     */
    function wp_admin_search(string $page, array $hidden = [], string $placeholder = '搜索…', string $value = ''): string
    {
        ob_start();
        ?>
        <form class="wp-search<?php echo $value !== '' ? ' open' : ''; ?>" method="get" action="<?php echo url('admin/index.php'); ?>">
            <input type="hidden" name="page" value="<?php echo e($page); ?>">
            <?php foreach ($hidden as $key => $val): ?>
                <input type="hidden" name="<?php echo e((string)$key); ?>" value="<?php echo e((string)$val); ?>">
            <?php endforeach; ?>
            <button type="button" class="wp-search-toggle" onclick="wp_toggle_search(this)" title="搜索" aria-label="搜索">
                <svg viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M15.5 14h-.79l-.28-.27a6.5 6.5 0 1 0-.7.7l.27.28v.79l5 5 1.5-1.5-5-5zm-6 0A4.5 4.5 0 1 1 14 9.5 4.5 4.5 0 0 1 9.5 14z"/></svg>
            </button>
            <input type="text" name="search" class="wp-search-input" placeholder="<?php echo e($placeholder); ?>" value="<?php echo e($value); ?>" autocomplete="off"
                   onkeydown="if(event.key==='Escape'){this.closest('.wp-search').classList.remove('open');this.blur();}">
        </form>
        <?php
        return (string)ob_get_clean();
    }
}
