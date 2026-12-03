<?php
/**
 * 主题管理（含安装、详情设置）
 */

declare(strict_types=1);

use App\Models\Setting;
use App\Models\Menu;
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
            // 轮播图：处理上传文件和已有图片（过滤 base64 预览数据）
            $images = [];
            foreach (($_POST['carousel_images'] ?? []) as $imgJson) {
                $img = json_decode($imgJson, true);
                if (is_array($img) && !empty($img['url']) && !str_starts_with($img['url'], 'data:')) {
                    $images[] = ['url' => $img['url'], 'title' => $img['title'] ?? ''];
                }
            }
            // 处理新上传的轮播图（base64 预览项的真正文件在此上传）
            if (!empty($_FILES['carousel_upload']) && $_FILES['carousel_upload']['error'] === UPLOAD_ERR_OK) {
                $up = \App\Core\Upload::file($_FILES['carousel_upload'], 'covers');
                if ($up['success']) {
                    $images[] = ['url' => $up['path'], 'title' => ''];
                }
            }
            Setting::save([
                'theme_' . $slug . '_carousel' => isset($_POST['ui_carousel']) ? '1' : '0',
                'theme_' . $slug . '_carousel_images' => json_encode($images, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'theme_' . $slug . '_carousel_height' => (string)(int)($_POST['carousel_height'] ?? 400),
                'theme_' . $slug . '_carousel_fit' => $_POST['carousel_fit'] ?? 'cover',
                'theme_' . $slug . '_carousel_align' => $_POST['carousel_align'] ?? 'center',
                'theme_' . $slug . '_carousel_text_color' => $_POST['carousel_text_color'] ?? '#ffffff',
                'theme_' . $slug . '_carousel_title_size' => (string)(int)($_POST['carousel_title_size'] ?? 32),
                'theme_' . $slug . '_carousel_subtitle_size' => (string)(int)($_POST['carousel_subtitle_size'] ?? 18),
                'theme_' . $slug . '_carousel_title' => trim($_POST['carousel_title'] ?? ''),
                'theme_' . $slug . '_carousel_subtitle' => trim($_POST['carousel_subtitle'] ?? ''),
                'theme_' . $slug . '_posts_per_row' => (string)(int)($_POST['posts_per_row'] ?? 1),
                'theme_' . $slug . '_footer_show' => isset($_POST['ui_footer_show']) ? '1' : '0',
                'theme_' . $slug . '_footer_desc' => trim($_POST['ui_footer_desc'] ?? ''),
                'theme_' . $slug . '_footer_copyright' => trim($_POST['ui_footer_copyright'] ?? ''),
                'theme_' . $slug . '_footer_menu' => trim($_POST['footer_menu'] ?? ''),
            ]);
            flash('success', '主题设置已保存。');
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

    <!-- 主题信息面板（标签页下方） -->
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

    <?php if ($tab === 'about'): ?>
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
                <input type="color" name="color_header" value="<?php echo e(setting('theme_' . $currentTheme['slug'] . '_color_header', '#ffffff')); ?>" style="height:40px; padding:4px;">
            </div>
            <div class="form-group">
                <label>底栏背景色</label>
                <input type="color" name="color_footer" value="<?php echo e(setting('theme_' . $currentTheme['slug'] . '_color_footer', '#ffffff')); ?>" style="height:40px; padding:4px;">
            </div>
            <div class="form-group">
                <label>页面背景色</label>
                <input type="color" name="color_bg" value="<?php echo e(setting('theme_' . $currentTheme['slug'] . '_color_bg', '#f7f8fa')); ?>" style="height:40px; padding:4px;">
            </div>
        </div>
        <div class="form-group">
            <label>全局灰色（纪念模式）</label>
            <label class="checkbox" style="margin-top:8px;">
                <input type="checkbox" name="gray_mode" value="1" <?php echo setting('theme_' . $currentTheme['slug'] . '_gray_mode', '0') === '1' ? 'checked' : ''; ?>>
                开启后全站变灰（用于纪念等场景）
            </label>
        </div>
        <p class="hint">默认顶栏/底栏为白色，页面背景为浅灰。设置后前台自动生效。</p>
        <button type="submit" class="btn btn-primary">保存颜色</button>
    </form>
    <?php else: ?>
    <!-- 界面设置 -->
    <form method="post" action="" class="theme-ui-form" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="save_ui">
        <input type="hidden" name="theme" value="<?php echo e($currentTheme['slug']); ?>">
        <input type="file" name="carousel_upload" id="carousel-upload-input" accept="image/*" style="display:none;" onchange="wp_carousel_upload_change()">

        <div class="ui-section">
        <h3 style="margin-bottom:14px;">轮播图</h3>
        <div class="form-group">
            <label class="checkbox">
                <input type="checkbox" name="ui_carousel" value="1" <?php echo setting('theme_' . $currentTheme['slug'] . '_carousel', '1') === '1' ? 'checked' : ''; ?>>
                显示轮播图
            </label>
        </div>

        <?php
        $carouselImages = json_decode(setting('theme_' . $currentTheme['slug'] . '_carousel_images', '[]'), true) ?: [];
        ?>
        <div class="form-group">
            <label>轮播图片（可添加多张）</label>
            <div class="carousel-img-list" id="carousel-img-list">
                <?php foreach ($carouselImages as $ci): ?>
                    <div class="carousel-img-item">
                        <img src="<?php echo e($ci['url'] ?? ''); ?>" alt="">
                        <span class="carousel-img-title"><?php echo e(($ci['title'] ?? '') ?: ($ci['subtitle'] ?? '')); ?></span>
                        <button type="button" class="btn btn-sm btn-danger" onclick="this.parentNode.remove()">删除</button>
                        <input type="hidden" name="carousel_images[]" value="<?php echo e(json_encode(['url' => $ci['url'] ?? '', 'title' => $ci['title'] ?? '', 'subtitle' => $ci['subtitle'] ?? ''], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?>">
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="media-field" style="margin-top:8px;">
                <div class="upload-zone" onclick="wp_add_carousel_image()">
                    <span class="upload-zone-plus">+</span>
                    <span class="upload-zone-text">添加轮播图片</span>
                </div>
                <span class="hint" style="display:block; margin-top:6px;">可上传、从附件库选择或填图床链接，支持多张。</span>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>轮播图高度（px）</label>
                <input type="number" name="carousel_height" value="<?php echo e(setting('theme_' . $currentTheme['slug'] . '_carousel_height', '400')); ?>" min="100" max="1000">
            </div>
            <div class="form-group">
                <label>图片填充方式</label>
                <select name="carousel_fit">
                    <?php $fit = setting('theme_' . $currentTheme['slug'] . '_carousel_fit', 'cover'); ?>
                    <option value="cover" <?php echo $fit === 'cover' ? 'selected' : ''; ?>>铺满（可能裁剪）</option>
                    <option value="contain" <?php echo $fit === 'contain' ? 'selected' : ''; ?>>按图片大小（不裁剪）</option>
                </select>
            </div>
            <div class="form-group">
                <label>文字位置</label>
                <select name="carousel_align">
                    <?php $align = setting('theme_' . $currentTheme['slug'] . '_carousel_align', 'center'); ?>
                    <option value="center" <?php echo $align === 'center' ? 'selected' : ''; ?>>居中</option>
                    <option value="left" <?php echo $align === 'left' ? 'selected' : ''; ?>>居左</option>
                    <option value="right" <?php echo $align === 'right' ? 'selected' : ''; ?>>居右</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>主标题字号（px）</label>
                <input type="number" name="carousel_title_size" value="<?php echo e(setting('theme_' . $currentTheme['slug'] . '_carousel_title_size', '32')); ?>" min="12" max="100">
            </div>
            <div class="form-group">
                <label>副标题字号（px）</label>
                <input type="number" name="carousel_subtitle_size" value="<?php echo e(setting('theme_' . $currentTheme['slug'] . '_carousel_subtitle_size', '18')); ?>" min="12" max="80">
            </div>
            <div class="form-group">
                <label>文字颜色</label>
                <input type="color" name="carousel_text_color" value="<?php echo e(setting('theme_' . $currentTheme['slug'] . '_carousel_text_color', '#ffffff')); ?>" style="height:40px; padding:4px;">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>轮播图主标题（大字）</label>
                <input type="text" name="carousel_title" value="<?php echo e(setting('theme_' . $currentTheme['slug'] . '_carousel_title', '')); ?>" placeholder="例如：社会你麻哥">
            </div>
            <div class="form-group">
                <label>轮播图副标题（小字）</label>
                <input type="text" name="carousel_subtitle" value="<?php echo e(setting('theme_' . $currentTheme['slug'] . '_carousel_subtitle', '')); ?>" placeholder="例如：未来无所不能">
            </div>
        </div>

        </div>

        <div class="ui-section">
        <h3 style="margin-bottom:14px;">文章列表布局</h3>
        <div class="form-group">
            <label>一行显示几篇文章（1-6）</label>
            <select name="posts_per_row">
                <?php $ppr = setting('theme_' . $currentTheme['slug'] . '_posts_per_row', '1'); ?>
                <?php for ($ri = 1; $ri <= 6; $ri++): ?>
                    <option value="<?php echo $ri; ?>" <?php echo $ppr === (string)$ri ? 'selected' : ''; ?>><?php echo $ri; ?> 篇</option>
                <?php endfor; ?>
            </select>
        </div>

        </div>

        <div class="ui-section">
        <h3 style="margin-bottom:14px;">底栏版权 DIY</h3>
        <div class="form-group">
            <label class="checkbox">
                <input type="checkbox" name="ui_footer_show" value="1" <?php echo setting('theme_' . $currentTheme['slug'] . '_footer_show', '1') === '1' ? 'checked' : ''; ?>>
                显示底栏
            </label>
        </div>
        <div class="form-group">
            <label>底栏描述文字</label>
            <input type="text" name="ui_footer_desc" value="<?php echo e(setting('theme_' . $currentTheme['slug'] . '_footer_desc', setting('site_description', ''))); ?>" placeholder="底栏描述">
        </div>
        <div class="form-group">
            <label>版权文字（支持 HTML）</label>
            <textarea name="ui_footer_copyright" rows="3" placeholder="© 2026 站点名 · 由 Wordpowered 强力驱动"><?php echo e(setting('theme_' . $currentTheme['slug'] . '_footer_copyright', '')); ?></textarea>
        </div>
        <div class="form-group">
            <label>底栏菜单</label>
            <?php $allMenus = Menu::all(); $footerMenuId = setting('theme_' . $currentTheme['slug'] . '_footer_menu', ''); ?>
            <select name="footer_menu">
                <option value="">不显示菜单</option>
                <?php foreach ($allMenus as $m): ?>
                    <option value="<?php echo (int)$m['id']; ?>" <?php echo (string)$footerMenuId === (string)$m['id'] ? 'selected' : ''; ?>><?php echo e($m['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <div class="hint" style="margin-top:4px;">选择一个已创建的菜单，将显示在底栏中。</div>
        </div>
        </div>

        <button type="submit" class="btn btn-primary">保存设置</button>
    </form>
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
