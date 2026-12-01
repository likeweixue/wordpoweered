<?php
/**
 * 系统设置（标签页：站点设置 / 文章设置）
 */

declare(strict_types=1);

use App\Models\Setting;
use App\Core\Csrf;

$pageTitle = '系统设置';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $tab = $_POST['tab'] ?? 'site';
        if ($tab === 'article') {
            Setting::save([
                'posts_per_page' => trim($_POST['posts_per_page'] ?? '10'),
                'post_url_style' => $_POST['post_url_style'] ?? 'slug',
                'show_cover' => isset($_POST['show_cover']) ? '1' : '0',
                'comment_auto_approve' => isset($_POST['comment_auto_approve']) ? '1' : '0',
            ]);
        } elseif ($tab === 'mail') {
            Setting::save([
                'mail_host' => trim($_POST['mail_host'] ?? ''),
                'mail_port' => trim($_POST['mail_port'] ?? '587'),
                'mail_username' => trim($_POST['mail_username'] ?? ''),
                'mail_password' => trim($_POST['mail_password'] ?? ''),
                'mail_from' => trim($_POST['mail_from'] ?? ''),
                'mail_encryption' => $_POST['mail_encryption'] ?? 'tls',
                'mail_enabled' => isset($_POST['mail_enabled']) ? '1' : '0',
            ]);
        } else {
            Setting::save([
                'site_name' => trim($_POST['site_name'] ?? ''),
                'site_description' => trim($_POST['site_description'] ?? ''),
                'site_url' => trim($_POST['site_url'] ?? ''),
                'site_logo' => trim($_POST['site_logo'] ?? ''),
                'footer_text' => trim($_POST['footer_text'] ?? ''),
                'allow_registration' => isset($_POST['allow_registration']) ? '1' : '0',
            ]);
        }
        flash('success', '设置已保存。');
    }
    redirect('admin/index.php?page=settings&tab=' . ($_POST['tab'] ?? 'site'));
}

$tab = $_GET['tab'] ?? 'site';

ob_start();
?>
<div class="card">
    <div class="theme-tabs" style="margin-bottom:20px;">
        <a href="<?php echo url('admin/index.php?page=settings&tab=site'); ?>" class="theme-tab <?php echo $tab === 'site' ? 'active' : ''; ?>">站点设置</a>
        <a href="<?php echo url('admin/index.php?page=settings&tab=article'); ?>" class="theme-tab <?php echo $tab === 'article' ? 'active' : ''; ?>">文章设置</a>
        <a href="<?php echo url('admin/index.php?page=settings&tab=mail'); ?>" class="theme-tab <?php echo $tab === 'mail' ? 'active' : ''; ?>">邮箱设置</a>
    </div>

    <?php if ($tab === 'mail'): ?>
    <!-- 邮箱设置 -->
    <form method="post" action="">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="tab" value="mail">
        <div class="form-group">
            <label class="checkbox">
                <input type="checkbox" name="mail_enabled" value="1" <?php echo setting('mail_enabled', '0') === '1' ? 'checked' : ''; ?>>
                启用邮件发送（SMTP）
            </label>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>SMTP 服务器</label>
                <input type="text" name="mail_host" value="<?php echo e(setting('mail_host', '')); ?>" placeholder="例如：smtp.qq.com">
            </div>
            <div class="form-group">
                <label>端口</label>
                <input type="number" name="mail_port" value="<?php echo e(setting('mail_port', '587')); ?>" placeholder="587">
            </div>
            <div class="form-group">
                <label>加密方式</label>
                <select name="mail_encryption">
                    <?php $enc = setting('mail_encryption', 'tls'); ?>
                    <option value="tls" <?php echo $enc === 'tls' ? 'selected' : ''; ?>>TLS</option>
                    <option value="ssl" <?php echo $enc === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                    <option value="none" <?php echo $enc === 'none' ? 'selected' : ''; ?>>无</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>发件邮箱账号</label>
                <input type="text" name="mail_username" value="<?php echo e(setting('mail_username', '')); ?>" placeholder="例如：your@qq.com">
            </div>
            <div class="form-group">
                <label>授权码 / 密码</label>
                <input type="password" name="mail_password" value="<?php echo e(setting('mail_password', '')); ?>" placeholder="SMTP 授权码">
            </div>
        </div>
        <div class="form-group">
            <label>发件人地址（可选，默认同账号）</label>
            <input type="text" name="mail_from" value="<?php echo e(setting('mail_from', '')); ?>" placeholder="发件人邮箱">
        </div>
        <p class="hint">QQ 邮箱等需在邮箱设置中开启 SMTP 并获取授权码。</p>
        <button type="submit" class="btn btn-primary">保存邮箱设置</button>
    </form>
    <?php elseif ($tab === 'article'): ?>
    <!-- 文章设置 -->
    <form method="post" action="">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="tab" value="article">
        <div class="form-row">
            <div class="form-group">
                <label>每页文章数</label>
                <input type="number" name="posts_per_page" value="<?php echo e(setting('posts_per_page', '10')); ?>" min="1">
            </div>
            <div class="form-group">
                <label>文章链接后缀</label>
                <select name="post_url_style">
                    <?php $style = setting('post_url_style', 'slug'); ?>
                    <option value="slug" <?php echo $style === 'slug' ? 'selected' : ''; ?>>标题拼音（默认）</option>
                    <option value="id" <?php echo $style === 'id' ? 'selected' : ''; ?>>顺序数字（1、2、3…）</option>
                    <option value="timestamp" <?php echo $style === 'timestamp' ? 'selected' : ''; ?>>发布时间戳</option>
                </select>
                <div class="hint" style="margin-top:4px;">决定文章 URL 的后缀形式，例如 /article/123 或 /article/1700000000</div>
            </div>
        </div>
        <div class="form-group">
            <label>评论设置</label>
            <label class="checkbox" style="margin-top:8px;">
                <input type="checkbox" name="comment_auto_approve" value="1" <?php echo setting('comment_auto_approve', '1') === '1' ? 'checked' : ''; ?>>
                评论自动通过审核
            </label>
        </div>
        <div class="form-group">
            <label>首页显示</label>
            <label class="checkbox" style="margin-top:8px;">
                <input type="checkbox" name="show_cover" value="1" <?php echo setting('show_cover', '1') === '1' ? 'checked' : ''; ?>>
                在文章列表显示封面图
            </label>
        </div>
        <button type="submit" class="btn btn-primary">保存文章设置</button>
    </form>
    <?php else: ?>
    <!-- 站点设置 -->
    <form method="post" action="">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="tab" value="site">
        <div class="form-row">
            <div class="form-group">
                <label>站点名称</label>
                <input type="text" name="site_name" value="<?php echo e(setting('site_name', 'Wordpowered')); ?>">
            </div>
            <div class="form-group">
                <label>站点地址</label>
                <input type="text" name="site_url" value="<?php echo e(setting('site_url', '')); ?>" placeholder="留空自动探测">
            </div>
        </div>
        <div class="form-group">
            <label>站点副标题 / 描述</label>
            <input type="text" name="site_description" value="<?php echo e(setting('site_description', '')); ?>">
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>站点 Logo（图床链接）</label>
                <input type="text" name="site_logo" value="<?php echo e(setting('site_logo', '')); ?>" placeholder="https://... 留空使用文字 Logo">
            </div>
            <div class="form-group">
                <label>页脚文字</label>
                <input type="text" name="footer_text" value="<?php echo e(setting('footer_text', '')); ?>">
            </div>
        </div>
        <div class="form-group">
            <label>注册设置</label>
            <label class="checkbox" style="margin-top:8px;">
                <input type="checkbox" name="allow_registration" value="1" <?php echo setting('allow_registration', '0') === '1' ? 'checked' : ''; ?>>
                允许用户注册
            </label>
        </div>
        <button type="submit" class="btn btn-primary">保存站点设置</button>
    </form>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">关于系统</span></div>
    <table class="data-table">
        <tbody>
            <tr><td>系统名称</td><td>Wordpowered</td></tr>
            <tr><td>版本</td><td><?php echo e(config('app.version', '1.0.0')); ?></td></tr>
            <tr><td>PHP 版本</td><td><?php echo PHP_VERSION; ?></td></tr>
            <tr><td>MySQL 版本</td><td><?php echo \App\Core\Database::getInstance()->getAttribute(PDO::ATTR_SERVER_VERSION); ?></td></tr>
            <tr><td>环境</td><td><?php echo PHP_OS; ?></td></tr>
        </tbody>
    </table>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
