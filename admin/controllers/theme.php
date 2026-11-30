<?php
/**
 * 主题管理
 */

declare(strict_types=1);

use App\Models\Setting;
use App\Core\Csrf;

$pageTitle = '主题';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $theme = $_POST['theme'] ?? 'default';
        Setting::save(['theme' => $theme]);
        flash('success', '主题已切换。');
    }
    redirect('admin/index.php?page=theme');
}

// 扫描主题目录
$themes = [];
foreach (glob(WP_THEMES . '/*') as $dir) {
    if (is_dir($dir)) {
        $name = basename($dir);
        $infoFile = $dir . '/theme.json';
        $info = is_file($infoFile) ? json_decode(file_get_contents($infoFile), true) : [];
        $themes[] = [
            'slug' => $name,
            'name' => $info['name'] ?? $name,
            'description' => $info['description'] ?? '',
            'author' => $info['author'] ?? '',
            'version' => $info['version'] ?? '1.0.0',
        ];
    }
}
$activeTheme = setting('theme', 'default');

ob_start();
?>
<div class="card">
    <div class="card-header"><span class="card-title">已安装的主题</span></div>
    <div class="stat-grid">
        <?php foreach ($themes as $t): ?>
            <div class="stat-card" style="flex-direction:column; align-items:flex-start;">
                <div style="width:100%; height:120px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius:8px; margin-bottom:12px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:28px; font-weight:700;">
                    <?php echo e($t['name']); ?>
                </div>
                <div style="font-weight:700; font-size:16px;"><?php echo e($t['name']); ?></div>
                <div style="font-size:13px; color:#888; margin:4px 0;"><?php echo e($t['description'] ?: '暂无描述'); ?></div>
                <div style="font-size:12px; color:#aaa; margin-bottom:12px;">
                    <?php echo $t['author'] ? '作者：' . e($t['author']) . ' · ' : ''; ?>v<?php echo e($t['version']); ?>
                </div>
                <?php if ($activeTheme === $t['slug']): ?>
                    <span class="badge badge-green">当前主题</span>
                <?php else: ?>
                    <form method="post" action="">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="theme" value="<?php echo e($t['slug']); ?>">
                        <button type="submit" class="btn btn-primary btn-sm">启用</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">安装新主题</span></div>
    <p style="color:#888;">将主题文件夹放入 <code>themes/</code> 目录即可，主题需包含 <code>theme.json</code> 配置文件。</p>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
