<?php
/**
 * 系统概述
 */

declare(strict_types=1);

$pageTitle = '概述';

ob_start();
?>
<div class="card">
    <div class="card-header"><span class="card-title">关于系统</span></div>
    <table class="data-table">
        <tbody>
            <tr><td style="width:140px;">系统名称</td><td>Wordpowered</td></tr>
            <tr><td>版本</td><td><?php echo e(config('app.version', '1.0.0')); ?></td></tr>
            <tr><td>PHP 版本</td><td><?php echo PHP_VERSION; ?></td></tr>
            <tr><td>MySQL 版本</td><td><?php echo \App\Core\Database::getInstance()->getAttribute(PDO::ATTR_SERVER_VERSION); ?></td></tr>
            <tr><td>运行环境</td><td><?php echo PHP_OS; ?></td></tr>
            <tr><td>站点地址</td><td><?php echo e(setting('site_url', '') ?: url()); ?></td></tr>
            <tr><td>当前主题</td><td><?php echo e(setting('theme', 'default')); ?></td></tr>
            <tr><td>时区</td><td><?php echo date_default_timezone_get(); ?></td></tr>
            <tr><td>开源地址</td><td><a href="https://github.com/likeweixue/wordpowered" target="_blank">https://github.com/likeweixue/wordpowered</a></td></tr>
            <tr><td>项目官网</td><td><a href="https://wordpowered.likeweixue.com" target="_blank">https://wordpowered.likeweixue.com</a></td></tr>
            <tr>
                <td>贡献者</td>
                <td>
                    <span class="badge badge-gray" style="margin-right:6px;">WorkBuddy</span>
                    <span class="badge badge-gray" style="margin-right:6px;">DeepSeek</span>
                    <span class="badge badge-gray" style="margin-right:6px;">Trae</span>
                    <span class="badge badge-gray">麻昌生</span>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
