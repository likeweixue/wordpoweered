<?php
/**
 * 插件管理
 */

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Plugin;

$pageTitle = '插件';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $action = (string)($_POST['action'] ?? '');
        $slug = (string)($_POST['slug'] ?? '');

        if (in_array($action, ['install', 'activate', 'deactivate', 'delete'], true)) {
            try {
                if ($action === 'install') {
                    $file = isset($_FILES['plugin_zip']) && is_array($_FILES['plugin_zip'])
                        ? $_FILES['plugin_zip']
                        : [];
                    $result = Plugin::install($file);
                    if ($result['success']) {
                        flash('success', '插件安装成功：' . ($result['slug'] ?? ''));
                    } else {
                        flash('error', $result['error'] ?? '插件安装失败。');
                    }
                } elseif ($action === 'activate') {
                    if (Plugin::activate($slug)) {
                        flash('success', '插件已启用。');
                    } else {
                        flash('error', '插件不存在或 slug 无效，无法启用。');
                    }
                } elseif ($action === 'deactivate') {
                    if (Plugin::deactivate($slug)) {
                        flash('success', '插件已停用。');
                    } else {
                        flash('error', '插件 slug 无效，无法停用。');
                    }
                } elseif ($action === 'delete') {
                    if (Plugin::isActive($slug)) {
                        flash('error', '请先停用插件，再删除。');
                    } elseif (Plugin::delete($slug)) {
                        flash('success', '插件已删除。');
                    } else {
                        flash('error', '插件不存在或删除失败。');
                    }
                }
            } catch (Throwable $e) {
                error_log('Wordpowered 插件操作失败：' . $e->getMessage());
                flash('error', '插件操作失败，请稍后重试。');
            }
        }
    }
    redirect('admin/index.php?page=plugins');
}

$plugins = Plugin::all();
$topbarAction = '<button type="button" class="btn btn-sm btn-primary" onclick="wp_open_modal(\'install-plugin-modal\')">安装插件</button>';

ob_start();
?>
<div class="card theme-list-card">
    <div class="card-header"><span class="card-title">已安装的插件（<?php echo count($plugins); ?>）</span></div>
    <?php if ($plugins): ?>
    <div class="theme-list">
        <?php foreach ($plugins as $plugin): ?>
        <div class="theme-row">
            <div class="theme-thumb"><?php echo e($plugin['name']); ?></div>
            <div class="theme-row-info">
                <div class="theme-row-name"><?php echo e($plugin['name']); ?></div>
                <div class="theme-row-desc"><?php echo e($plugin['description'] !== '' ? $plugin['description'] : '暂无介绍'); ?></div>
                <div class="theme-row-meta">
                    版本：<?php echo e($plugin['version'] !== '' ? $plugin['version'] : '未知'); ?>
                    · 作者：<?php echo e($plugin['author'] !== '' ? $plugin['author'] : '未知'); ?>
                </div>
            </div>
            <div class="theme-row-action">
                <?php if ($plugin['active']): ?>
                    <span class="badge badge-green">已启用</span>
                    <form method="post" action="">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="deactivate">
                        <input type="hidden" name="slug" value="<?php echo e($plugin['slug']); ?>">
                        <button type="submit" class="btn btn-sm btn-secondary">停用</button>
                    </form>
                <?php else: ?>
                    <form method="post" action="">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="activate">
                        <input type="hidden" name="slug" value="<?php echo e($plugin['slug']); ?>">
                        <button type="submit" class="btn btn-sm btn-primary">启用</button>
                    </form>
                    <form method="post" action="">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="slug" value="<?php echo e($plugin['slug']); ?>">
                        <button type="submit" class="btn btn-sm btn-danger" onclick="return wp_confirm('确定删除这个插件吗？此操作不可恢复。')">删除</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <div class="empty"><p>还没有安装插件，点击右上角“安装插件”上传 ZIP 压缩包。</p></div>
    <?php endif; ?>
</div>

<div class="modal-overlay" id="install-plugin-modal" style="display:none;">
    <div class="modal" style="width:440px;">
        <div class="modal-header">
            <span class="card-title">安装插件</span>
            <button type="button" class="modal-close" onclick="wp_close_modal('install-plugin-modal')">×</button>
        </div>
        <form method="post" action="" enctype="multipart/form-data">
            <div class="modal-body">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="install">
                <div class="form-group">
                    <label>插件压缩包（.zip，最大 20MB）</label>
                    <input type="file" name="plugin_zip" accept=".zip,application/zip" required>
                </div>
                <p class="hint">压缩包根目录或唯一的一级子目录中需包含 <code>plugin.php</code>；slug 仅支持小写字母、数字和连字符。</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="wp_close_modal('install-plugin-modal')">取消</button>
                <button type="submit" class="btn btn-primary">安装</button>
            </div>
        </form>
    </div>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
