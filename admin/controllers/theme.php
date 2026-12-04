<?php
/**
 * 主题管理（含安装、详情设置）
 */

declare(strict_types=1);

use App\Models\Setting;
use App\Models\Menu;
use App\Models\Category;
use App\Core\Csrf;

$pageTitle = '主题';

// 扫描主题目录
function scan_themes(): array
{
    $themes = [];
    foreach (glob(WP_THEMES . '/*') as $dir) {
        if (!is_dir($dir)) continue;
        $name = basename($dir);
        $infoFile = $dir . '/theme.json';
        $info = is_file($infoFile) ? json_decode(file_get_contents($infoFile), true) : [];
        $themes[] = [
            'slug' => $name,
            'name' => $info['name'] ?? $name,
            'description' => $info['description'] ?? '',
            'author' => $info['author'] ?? '',
            'version' => $info['version'] ?? '1.0.0',
            'website' => $info['website'] ?? '',
            'license' => $info['license'] ?? '',
            'repo' => $info['repo'] ?? '',
        ];
    }
    return $themes;
}

$themes = scan_themes();
$activeTheme = setting('theme', 'default');

// 处理 POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'activate') {
            Setting::save(['theme' => $_POST['theme'] ?? 'default']);
            flash('success', '主题已切换。');
            redirect('admin/index.php?page=theme');
        }

        if ($action === 'save_ui') {
            $slug = $_POST['theme'] ?? 'default';
            $modules = json_decode((string)($_POST['home_modules'] ?? ''), true);
            if (!is_array($modules)) {
                $modules = [];
            }
            // 清洗：过滤封面图 base64 预览数据，补齐字段
            $clean = [];
            foreach ($modules as $m) {
                if (!is_array($m) || empty($m['type'])) {
                    continue;
                }
                $type = (string)$m['type'];
                $settings = isset($m['settings']) && is_array($m['settings']) ? $m['settings'] : [];
                if ($type === 'cover' && isset($settings['images']) && is_array($settings['images'])) {
                    $imgs = [];
                    foreach ($settings['images'] as $img) {
                        if (is_array($img) && !empty($img['url']) && !str_starts_with((string)$img['url'], 'data:')) {
                            $imgs[] = [
                                'url'      => (string)$img['url'],
                                'title'    => (string)($img['title'] ?? ''),
                                'subtitle' => (string)($img['subtitle'] ?? ''),
                            ];
                        }
                    }
                    $settings['images'] = $imgs;
                }
                $clean[] = [
                    'id'       => !empty($m['id']) ? (string)$m['id'] : ($type . '-' . substr(md5(uniqid('', true)), 0, 6)),
                    'type'     => $type,
                    'settings' => $settings,
                ];
            }
            Setting::save([
                'theme_' . $slug . '_home_modules' => json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
            flash('success', '首页模块已保存。');
            redirect('admin/index.php?page=theme&theme=' . urlencode($slug) . '&tab=ui');
        }

        if ($action === 'save_color') {
            $slug = $_POST['theme'] ?? 'default';
            Setting::save([
                'theme_' . $slug . '_color_header' => $_POST['color_header'] ?? '#ffffff',
                'theme_' . $slug . '_color_footer' => $_POST['color_footer'] ?? '#ffffff',
                'theme_' . $slug . '_color_bg' => $_POST['color_bg'] ?? '#f7f8fa',
                'theme_' . $slug . '_gray_mode' => isset($_POST['gray_mode']) ? '1' : '0',
            ]);
            flash('success', '颜色设置已保存。');
            redirect('admin/index.php?page=theme&theme=' . urlencode($slug) . '&tab=color');
        }

        if ($action === 'install' && !empty($_FILES['theme_zip'])) {
            $file = $_FILES['theme_zip'];
            if ($file['error'] === UPLOAD_ERR_OK && str_ends_with(strtolower($file['name']), '.zip')) {
                $zip = new ZipArchive();
                if ($zip->open($file['tmp_name']) === true) {
                    // 解压到临时目录，找到主题根目录
                    $tmpDir = sys_get_temp_dir() . '/wp_theme_' . uniqid();
                    mkdir($tmpDir, 0755, true);
                    $zip->extractTo($tmpDir);
                    $zip->close();

                    // 查找 theme.json 所在目录
                    $themeRoot = find_theme_root($tmpDir);
                    if ($themeRoot !== null) {
                        $slug = basename($themeRoot);
                        $dest = WP_THEMES . '/' . $slug;
                        if (is_dir($dest)) {
                            flash('error', '主题「' . $slug . '」已存在。');
                        } else {
                            rename($themeRoot, $dest);
                            flash('success', '主题安装成功：' . $slug);
                        }
                    } else {
                        flash('error', '压缩包内未找到 theme.json，请确认是有效的主题包。');
                    }
                    // 清理临时目录
                    @array_map('unlink', glob("$tmpDir/*.*") ?: []);
                    @rmdir($tmpDir);
                } else {
                    flash('error', '无法解压 zip 文件。');
                }
            } else {
                flash('error', '请上传有效的 .zip 主题压缩包。');
            }
            redirect('admin/index.php?page=theme');
        }
    }
    redirect('admin/index.php?page=theme');
}

function find_theme_root(string $dir): ?string
{
    // 当前目录就有 theme.json
    if (is_file($dir . '/theme.json')) {
        return $dir;
    }
    // 递归查找子目录（最多 3 层）
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );
    foreach ($iterator as $file) {
        if ($file->getFilename() === 'theme.json') {
            return dirname($file->getPathname());
        }
    }
    return null;
}

// 主题详情页
$currentThemeSlug = $_GET['theme'] ?? '';
$currentTheme = null;
if ($currentThemeSlug !== '') {
    foreach ($themes as $t) {
        if ($t['slug'] === $currentThemeSlug) {
            $currentTheme = $t;
            break;
        }
    }
}

// 顶栏按钮
$topbarAction = '<button type="button" class="btn btn-sm btn-primary" onclick="wp_open_install_theme()">安装主题</button>';

ob_start();

// ============ 主题详情页 ============
if ($currentTheme):
    $tab = $_GET['tab'] ?? 'about';
?>
<div class="card">
    <div class="theme-tabs">
        <a href="<?php echo url('admin/index.php?page=theme&theme=' . $currentTheme['slug'] . '&tab=about'); ?>" class="theme-tab <?php echo $tab === 'about' ? 'active' : ''; ?>">关于</a>
        <a href="<?php echo url('admin/index.php?page=theme&theme=' . $currentTheme['slug'] . '&tab=ui'); ?>" class="theme-tab <?php echo $tab === 'ui' ? 'active' : ''; ?>">界面</a>
        <a href="<?php echo url('admin/index.php?page=theme&theme=' . $currentTheme['slug'] . '&tab=color'); ?>" class="theme-tab <?php echo $tab === 'color' ? 'active' : ''; ?>">颜色</a>
    </div>

    <?php if ($tab === 'about'): ?>
    <!-- 主题信息面板（仅在「关于」标签页显示） -->
    <div class="theme-detail-head" style="margin-bottom:20px;">
        <div class="theme-detail-info">
            <div class="theme-detail-name"><?php echo e($currentTheme['name']); ?> <span class="badge badge-gray">v<?php echo e($currentTheme['version']); ?></span>
                <?php if ($activeTheme === $currentTheme['slug']): ?><span class="badge badge-green">已启用</span><?php endif; ?>
            </div>
            <div style="display:flex; gap:8px; margin-top:8px;">
                <a href="<?php echo url(); ?>" target="_blank" class="btn btn-sm btn-secondary">预览</a>
                <?php if ($activeTheme !== $currentTheme['slug']): ?>
                <form method="post" action="" style="display:inline;">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="activate">
                    <input type="hidden" name="theme" value="<?php echo e($currentTheme['slug']); ?>">
                    <button type="submit" class="btn btn-sm btn-primary">启用主题</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="theme-about">
        <table class="data-table">
            <tbody>
                <tr><td style="width:120px; font-weight:600;">主题名称</td><td><?php echo e($currentTheme['name']); ?></td></tr>
                <tr><td style="font-weight:600;">ID</td><td><code><?php echo e($currentTheme['slug']); ?></code></td></tr>
                <tr><td style="font-weight:600;">描述</td><td><?php echo e($currentTheme['description'] ?: '暂无描述'); ?></td></tr>
                <tr><td style="font-weight:600;">作者</td><td><?php echo e($currentTheme['author'] ?: '未知'); ?></td></tr>
                <tr><td style="font-weight:600;">版本</td><td><?php echo e($currentTheme['version']); ?></td></tr>
                <tr><td style="font-weight:600;">开源协议</td><td><?php echo e($currentTheme['license'] ?: '未指定'); ?></td></tr>
                <tr><td style="font-weight:600;">官网</td><td><?php echo $currentTheme['website'] ? '<a href="' . e($currentTheme['website']) . '" target="_blank">' . e($currentTheme['website']) . '</a>' : '—'; ?></td></tr>
                <tr><td style="font-weight:600;">开源地址</td><td><?php echo $currentTheme['repo'] ? '<a href="' . e($currentTheme['repo']) . '" target="_blank">' . e($currentTheme['repo']) . '</a>' : '—'; ?></td></tr>
                <tr><td style="font-weight:600;">存储位置</td><td><code>themes/<?php echo e($currentTheme['slug']); ?>/</code></td></tr>
            </tbody>
        </table>
    </div>
    <?php elseif ($tab === 'color'): ?>
    <!-- 颜色设置 -->
    <form method="post" action="" class="theme-ui-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="save_color">
        <input type="hidden" name="theme" value="<?php echo e($currentTheme['slug']); ?>">

        <div class="form-row">
            <div class="form-group">
                <label>顶栏背景色</label>
                <input type="color" name="color_header" value="<?php echo e(setting('theme_' . $currentTheme['slug'] . '_color_header', '#ffffff')); ?>">
            </div>
            <div class="form-group">
                <label>底栏背景色</label>
                <input type="color" name="color_footer" value="<?php echo e(setting('theme_' . $currentTheme['slug'] . '_color_footer', '#ffffff')); ?>">
            </div>
            <div class="form-group">
                <label>页面背景色</label>
                <input type="color" name="color_bg" value="<?php echo e(setting('theme_' . $currentTheme['slug'] . '_color_bg', '#f7f8fa')); ?>">
            </div>
        </div>
        <div class="form-group">
            <label>全局灰色（纪念模式）</label>
            <label class="switch-field" style="margin-top:8px;">
                <span class="switch-field-label">开启后全站变灰（用于纪念等场景）</span>
                <span class="switch">
                    <input type="checkbox" name="gray_mode" value="1" <?php echo setting('theme_' . $currentTheme['slug'] . '_gray_mode', '0') === '1' ? 'checked' : ''; ?>>
                    <span class="switch-track"></span>
                </span>
            </label>
        </div>
        <p class="hint">默认顶栏/底栏为白色，页面背景为浅灰。设置后前台自动生效。</p>
        <button type="submit" class="btn btn-primary">保存颜色</button>
    </form>
    <?php else: ?>
    <?php
    $modules = wp_home_modules($currentTheme['slug']);
    $allMenus = Menu::all();
    $allCategories = Category::all();
    $menusJson = json_encode(array_map(fn($m) => ['id' => (int)$m['id'], 'name' => $m['name']], $allMenus), JSON_UNESCAPED_UNICODE);
    $catsJson = json_encode(array_map(fn($c) => ['id' => (int)$c['id'], 'name' => $c['name']], $allCategories), JSON_UNESCAPED_UNICODE);
    $modulesJson = json_encode($modules, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    ?>
    <!-- 界面设置：首页模块构建器 -->
    <form method="post" action="" class="theme-ui-form" id="module-builder-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="save_ui">
        <input type="hidden" name="theme" value="<?php echo e($currentTheme['slug']); ?>">
        <input type="hidden" name="home_modules" id="home-modules-input" value="<?php echo e($modulesJson); ?>">

        <div class="module-builder">
            <div class="module-builder-head">
                <h3>首页模块</h3>
                <button type="button" class="btn btn-sm btn-secondary" onclick="wp_open_module_picker()">+ 添加模块</button>
            </div>
            <div class="module-list" id="module-list"></div>
            <p class="hint" style="margin:10px 0;">拖拽左侧 ⠿ 调整顺序；点击模块名称或「设置」编辑；可删除不需要的模块（默认全部显示）。前台将按此顺序与显隐渲染。</p>
            <button type="submit" class="btn btn-primary">保存设置</button>
        </div>
    </form>

    <!-- 模块设置面板 -->
    <div class="modal-overlay" id="module-settings-modal" style="display:none;">
        <div class="modal" style="width:560px;">
            <div class="modal-header">
                <span class="card-title" id="module-settings-title">模块设置</span>
                <button type="button" class="modal-close" onclick="wp_cancel_module_settings()">×</button>
            </div>
            <div class="modal-body" id="module-settings-body"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="wp_cancel_module_settings()">取消</button>
                <button type="button" class="btn btn-primary" onclick="wp_apply_module_settings()">完成</button>
            </div>
        </div>
    </div>

    <!-- 添加模块选择 -->
    <div class="modal-overlay" id="module-picker-modal" style="display:none;">
        <div class="modal" style="width:420px;">
            <div class="modal-header">
                <span class="card-title">添加模块</span>
                <button type="button" class="modal-close" onclick="wp_close_module_picker()">×</button>
            </div>
            <div class="modal-body" id="module-picker-body"></div>
        </div>
    </div>

    <script>
    var WP_HOME_MODULES = <?php echo $modulesJson; ?>;
    var WP_MODULE_MENUS = <?php echo $menusJson; ?>;
    var WP_MODULE_CATEGORIES = <?php echo $catsJson; ?>;
    document.addEventListener('DOMContentLoaded', function () {
        if (window.wp_init_module_builder) { wp_init_module_builder(); }
    });
    </script>
    <?php endif; ?>
</div>
<?php
else:
?>
<!-- 主题列表 -->
<div class="card">
    <div class="card-header"><span class="card-title">已安装的主题</span></div>
    <div class="theme-list">
        <?php foreach ($themes as $t): ?>
            <div class="theme-row" onclick="location.href='<?php echo url('admin/index.php?page=theme&theme=' . $t['slug']); ?>'">
                <div class="theme-thumb"><?php echo e($t['name']); ?></div>
                <div class="theme-row-info">
                    <div class="theme-row-name"><?php echo e($t['name']); ?></div>
                    <div class="theme-row-desc"><?php echo e($t['description'] ?: '暂无描述'); ?></div>
                    <div class="theme-row-meta">
                        <?php echo $t['author'] ? '作者：' . e($t['author']) . ' · ' : ''; ?>v<?php echo e($t['version']); ?>
                    </div>
                </div>
                <div class="theme-row-action">
                    <?php if ($activeTheme === $t['slug']): ?>
                        <span class="badge badge-green">当前主题</span>
                    <?php else: ?>
                        <form method="post" action="" onclick="event.stopPropagation();">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="activate">
                            <input type="hidden" name="theme" value="<?php echo e($t['slug']); ?>">
                            <button type="submit" class="btn btn-primary btn-sm">启用</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- 安装主题弹窗 -->
<div class="modal-overlay" id="install-theme-modal" style="display:none;">
    <div class="modal" style="width:440px;">
        <div class="modal-header">
            <span class="card-title">安装主题</span>
            <button type="button" class="modal-close" onclick="wp_close_install_theme()">×</button>
        </div>
        <form method="post" action="" enctype="multipart/form-data">
            <div class="modal-body">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="install">
                <div class="form-group">
                    <label>主题压缩包（.zip）</label>
                    <input type="file" name="theme_zip" accept=".zip" required>
                </div>
                <p class="hint">主题包需包含 <code>theme.json</code> 配置文件。</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="wp_close_install_theme()">取消</button>
                <button type="submit" class="btn btn-primary">安装</button>
            </div>
        </form>
    </div>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
