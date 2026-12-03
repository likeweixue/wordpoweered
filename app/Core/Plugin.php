<?php
/**
 * 插件管理
 */

declare(strict_types=1);

namespace App\Core;

use App\Models\Setting;
use RuntimeException;
use Throwable;

class Plugin
{
    private const MAX_ZIP_SIZE = 20 * 1024 * 1024;
    private const MAX_EXTRACTED_SIZE = 100 * 1024 * 1024;

    private static ?array $activePlugins = null;

    /** 获取所有已安装插件 */
    public static function all(): array
    {
        $plugins = [];
        $base = self::directory();
        if (!is_dir($base)) {
            return $plugins;
        }

        foreach (glob($base . '/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $slug = basename($dir);
            $file = $dir . '/plugin.php';
            if (self::isValidSlug($slug) && is_file($file)) {
                $plugins[] = self::readMetadata($slug, $file);
            }
        }

        usort($plugins, fn(array $a, array $b): int => strnatcasecmp($a['name'], $b['name']));
        return $plugins;
    }

    /** 获取单个插件信息 */
    public static function get(string $slug): ?array
    {
        if (!self::isValidSlug($slug)) {
            return null;
        }
        $file = self::directory() . '/' . $slug . '/plugin.php';
        return is_file($file) ? self::readMetadata($slug, $file) : null;
    }

    public static function isActive(string $slug): bool
    {
        return in_array($slug, self::activePlugins(), true);
    }

    public static function activate(string $slug): bool
    {
        if (!self::isValidSlug($slug) || !is_file(self::directory() . '/' . $slug . '/plugin.php')) {
            return false;
        }

        $active = self::activePlugins();
        if (!in_array($slug, $active, true)) {
            $active[] = $slug;
            self::saveActivePlugins($active);
        }
        return true;
    }

    public static function deactivate(string $slug): bool
    {
        if (!self::isValidSlug($slug)) {
            return false;
        }

        $active = self::activePlugins();
        if (in_array($slug, $active, true)) {
            self::saveActivePlugins(array_values(array_filter(
                $active,
                fn(string $item): bool => $item !== $slug
            )));
        }
        return true;
    }

    /** 加载已启用插件，单个插件异常不影响其他插件及站点 */
    public static function loadActive(): void
    {
        foreach (self::activePlugins() as $slug) {
            $file = self::directory() . '/' . $slug . '/plugin.php';
            if (!is_file($file)) {
                continue;
            }
            try {
                require_once $file;
            } catch (Throwable $e) {
                error_log('Wordpowered 插件加载失败 [' . $slug . ']：' . $e->getMessage());
            }
        }
    }

    /**
     * 安装 ZIP 插件包
     * @return array{success: bool, slug?: string, plugin?: array, error?: string}
     */
    public static function install(array $file): array
    {
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => self::uploadError($error)];
        }

        $tmpName = (string)($file['tmp_name'] ?? '');
        $originalName = (string)($file['name'] ?? '');
        if ($tmpName === '' || !is_file($tmpName) || !is_readable($tmpName)) {
            return ['success' => false, 'error' => '上传文件不可用，请重新上传。'];
        }
        if (strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) !== 'zip') {
            return ['success' => false, 'error' => '请上传 .zip 格式的插件包。'];
        }

        $size = @filesize($tmpName);
        if ($size === false || $size <= 0) {
            return ['success' => false, 'error' => '无法读取上传文件。'];
        }
        if ($size > self::MAX_ZIP_SIZE) {
            return ['success' => false, 'error' => '插件包不能超过 20MB。'];
        }
        if (!class_exists(\ZipArchive::class)) {
            return ['success' => false, 'error' => '服务器未启用 ZipArchive 扩展，无法安装插件。'];
        }

        $zip = null;
        $tmpDir = null;

        try {
            $zip = new \ZipArchive();
            if ($zip->open($tmpName) !== true) {
                throw new RuntimeException('无法打开插件包，请确认上传的是真实有效的 ZIP 文件。');
            }
            if ($zip->numFiles < 1) {
                throw new RuntimeException('插件包为空。');
            }

            $entries = [];
            $totalSize = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if ($stat === false || !isset($stat['name'])) {
                    throw new RuntimeException('无法读取插件包内容。');
                }
                $entries[$i] = self::safeEntryName((string)$stat['name']);
                $totalSize += max(0, (int)($stat['size'] ?? 0));
                if ($totalSize > self::MAX_EXTRACTED_SIZE) {
                    throw new RuntimeException('插件包解压后的文件过大。');
                }
            }

            $base = self::directory();
            if (!is_dir($base) && !@mkdir($base, 0755, true) && !is_dir($base)) {
                throw new RuntimeException('无法创建插件目录，请检查目录权限。');
            }

            $tmpDir = $base . '/.install-' . bin2hex(random_bytes(8));
            $extractDir = $tmpDir . '/package';
            if (!@mkdir($extractDir, 0755, true)) {
                throw new RuntimeException('无法创建插件临时目录。');
            }

            foreach ($entries as $index => $relative) {
                $isDirectory = str_ends_with($relative, '/');
                $target = $extractDir . '/' . rtrim($relative, '/');

                if ($isDirectory) {
                    self::ensureDirectory($target);
                    continue;
                }

                self::ensureDirectory(dirname($target));
                $contents = $zip->getFromIndex($index);
                if ($contents === false) {
                    throw new RuntimeException('插件包中的文件无法读取或已加密。');
                }
                if (@file_put_contents($target, $contents) !== strlen($contents)) {
                    throw new RuntimeException('插件文件写入失败，请检查目录权限。');
                }
            }

            $zip->close();
            $zip = null;

            if (is_file($extractDir . '/plugin.php')) {
                $sourceRoot = $extractDir;
                $archiveName = basename(str_replace('\\', '/', $originalName));
                $slug = (string)pathinfo($archiveName, PATHINFO_FILENAME);
            } else {
                $matches = glob($extractDir . '/*/plugin.php') ?: [];
                if (count($matches) !== 1) {
                    throw new RuntimeException('插件包根目录或唯一的一级子目录中必须包含 plugin.php。');
                }
                $sourceRoot = dirname($matches[0]);
                $slug = basename($sourceRoot);
            }

            $slug = strtolower($slug);
            if (!self::isValidSlug($slug)) {
                throw new RuntimeException('插件 slug 只能包含小写字母、数字和连字符。');
            }

            $destination = $base . '/' . $slug;
            if (file_exists($destination) || is_link($destination)) {
                throw new RuntimeException('插件「' . $slug . '」已存在，不能重复安装。');
            }
            if (!@rename($sourceRoot, $destination)) {
                throw new RuntimeException('插件安装失败，请检查插件目录权限。');
            }

            return [
                'success' => true,
                'slug' => $slug,
                'plugin' => self::get($slug),
            ];
        } catch (RuntimeException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        } catch (Throwable $e) {
            error_log('Wordpowered 插件安装失败：' . $e->getMessage());
            return ['success' => false, 'error' => '插件安装失败，请检查压缩包和目录权限。'];
        } finally {
            if ($zip instanceof \ZipArchive) {
                $zip->close();
            }
            if ($tmpDir !== null) {
                self::removeDirectory($tmpDir);
            }
        }
    }

    /** 删除未启用插件 */
    public static function delete(string $slug): bool
    {
        if (!self::isValidSlug($slug) || self::isActive($slug)) {
            return false;
        }

        $dir = self::directory() . '/' . $slug;
        if (!file_exists($dir) && !is_link($dir)) {
            return false;
        }
        return self::removeDirectory($dir);
    }

    private static function directory(): string
    {
        return WP_ROOT . '/plugins';
    }

    private static function isValidSlug(string $slug): bool
    {
        return preg_match('/\A[a-z0-9-]+\z/', $slug) === 1;
    }

    private static function readMetadata(string $slug, string $file): array
    {
        $data = [
            'name' => $slug,
            'slug' => $slug,
            'description' => '',
            'version' => '',
            'author' => '',
            'file' => $file,
            'active' => self::isActive($slug),
        ];
        $header = @file_get_contents($file, false, null, 0, 8192);
        if ($header === false) {
            return $data;
        }

        $fields = [
            'Plugin Name' => 'name',
            'Description' => 'description',
            'Version' => 'version',
            'Author' => 'author',
        ];
        foreach ($fields as $label => $key) {
            $pattern = '/^[ \t]*(?:\/\*+|\*+|\/\/|#)?[ \t]*' . preg_quote($label, '/') . '[ \t]*:[ \t]*(.*?)[ \t]*\r?$/mi';
            if (preg_match($pattern, $header, $matches)) {
                $value = trim((string)preg_replace('/[ \t]*\*\/[ \t]*$/', '', $matches[1]));
                if ($value !== '') {
                    $data[$key] = $value;
                }
            }
        }
        return $data;
    }

    private static function activePlugins(): array
    {
        if (self::$activePlugins !== null) {
            return self::$activePlugins;
        }

        $stored = setting('active_plugins', '[]');
        $decoded = is_array($stored) ? $stored : json_decode((string)$stored, true);
        if (!is_array($decoded)) {
            $decoded = [];
        }

        $active = [];
        foreach ($decoded as $slug) {
            if (is_string($slug) && self::isValidSlug($slug) && !in_array($slug, $active, true)) {
                $active[] = $slug;
            }
        }
        self::$activePlugins = $active;
        return $active;
    }

    private static function saveActivePlugins(array $plugins): void
    {
        $plugins = array_values(array_unique($plugins));
        Setting::save([
            'active_plugins' => json_encode($plugins, JSON_UNESCAPED_SLASHES),
        ]);
        self::$activePlugins = $plugins;
    }

    private static function safeEntryName(string $name): string
    {
        if ($name === '' || str_contains($name, "\0")) {
            throw new RuntimeException('插件包包含无效文件路径。');
        }

        $name = str_replace('\\', '/', $name);
        if (str_starts_with($name, '/') || preg_match('/\A[A-Za-z]:/', $name)) {
            throw new RuntimeException('插件包包含不安全的绝对路径。');
        }

        $isDirectory = str_ends_with($name, '/');
        $name = rtrim($name, '/');
        $segments = explode('/', $name);
        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new RuntimeException('插件包包含路径穿越或无效路径，已拒绝安装。');
            }
        }

        return $name . ($isDirectory ? '/' : '');
    }

    private static function ensureDirectory(string $dir): void
    {
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('无法创建插件目录，请检查目录权限。');
        }
    }

    private static function removeDirectory(string $path): bool
    {
        if (is_link($path)) {
            return @unlink($path);
        }
        if (!is_dir($path)) {
            return !file_exists($path) || @unlink($path);
        }

        $entries = @scandir($path);
        if ($entries === false) {
            return false;
        }

        $success = true;
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (!self::removeDirectory($path . '/' . $entry)) {
                $success = false;
            }
        }
        if (!@rmdir($path)) {
            $success = false;
        }
        return $success;
    }

    private static function uploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => '插件包超过服务器上传限制（最大 20MB）。',
            UPLOAD_ERR_PARTIAL => '插件包仅部分上传，请重试。',
            UPLOAD_ERR_NO_FILE => '请选择要安装的 ZIP 插件包。',
            UPLOAD_ERR_NO_TMP_DIR => '服务器缺少临时目录。',
            UPLOAD_ERR_CANT_WRITE => '服务器无法写入上传文件。',
            UPLOAD_ERR_EXTENSION => '上传被服务器扩展拦截。',
            default => '上传失败，请重试。',
        };
    }
}
