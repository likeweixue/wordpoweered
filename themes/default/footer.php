<?php
/**
 * 前台页脚（支持主题界面设置 DIY）
 */
$currentSiteName = setting('site_name', 'Wordpowered');
$themeSlug = setting('theme', 'default');

// 主题界面设置
$footerShow = setting('theme_' . $themeSlug . '_footer_show', '1') === '1';
$footerDesc = setting('theme_' . $themeSlug . '_footer_desc', '');
$footerCopyright = setting('theme_' . $themeSlug . '_footer_copyright', '');
$footerMenuId = (int)setting('theme_' . $themeSlug . '_footer_menu', '0');
$footerMenuItems = [];
if ($footerMenuId > 0) {
    try {
        $all = \App\Models\Menu::items($footerMenuId);
        foreach ($all as $it) {
            if ((int)($it['parent_id'] ?? 0) === 0) {
                $footerMenuItems[] = $it;
            }
        }
    } catch (\Throwable $e) {
        $footerMenuItems = [];
    }
}

if (!$footerShow) {
    // 不显示底栏，但仍需输出脚本和闭合标签
    if ((string)setting('code_footer', '') !== '') {
        echo setting('code_footer');
    }
    echo '<script src="' . url('themes/default/script.js') . '"></script>';
    echo '</body></html>';
    return;
}
?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-inner">
            <div class="footer-brand">
                <span class="brand-mark">W</span>
                <span><?php echo e($currentSiteName); ?></span>
            </div>
            <p class="footer-desc"><?php echo e($footerDesc ?: setting('site_description', '')); ?></p>
            <?php if ($footerMenuItems): ?>
            <nav class="footer-menu">
                <?php foreach ($footerMenuItems as $mi): ?>
                    <a href="<?php echo e($mi['url']); ?>" target="<?php echo e($mi['target'] ?? '_self'); ?>"><?php echo e($mi['title']); ?></a>
                <?php endforeach; ?>
            </nav>
            <?php endif; ?>
            <p class="copyright">
                <?php if ($footerCopyright !== ''): ?>
                    <?php echo $footerCopyright; ?>
                <?php else: ?>
                    © <?php echo date('Y'); ?> <?php echo e($currentSiteName); ?> · 由 <a href="https://chatbbs.cn" target="_blank">Wordpowered</a> 强力驱动
                <?php endif; ?>
            </p>
        </div>
    </div>
</footer>

<!-- 搜索模态框 -->
<div class="search-modal-overlay" id="search-modal" style="display:none;">
    <div class="search-modal" role="dialog" aria-label="搜索">
        <div class="search-modal-header">
            <h3 class="search-modal-title">搜索</h3>
            <button type="button" class="search-modal-close" onclick="toggleSearchPanel()" aria-label="关闭">×</button>
        </div>
        <div class="search-modal-body">
            <form action="<?php echo url('search'); ?>" method="get" class="search-modal-form">
                <div class="search-modal-input-wrap">
                    <svg viewBox="0 0 24 24" width="16" height="16" class="search-modal-prefix"><path fill="currentColor" d="M15.5 14h-.79l-.28-.27a6.5 6.5 0 1 0-.7.7l.27.28v.79l5 5 1.5-1.5-5-5zm-6 0A4.5 4.5 0 1 1 14 9.5 4.5 4.5 0 0 1 9.5 14z"/></svg>
                    <input type="text" name="q" placeholder="搜索..." value="<?php echo e($_GET['q'] ?? ''); ?>" autocomplete="off">
                </div>
            </form>
            <div class="search-modal-section">
                <div class="search-modal-section-title">搜索建议</div>
                <a href="<?php echo url('search'); ?>?q=" class="search-modal-item">搜索全部文章</a>
                <a href="<?php echo url('says'); ?>" class="search-modal-item">浏览说说</a>
                <a href="<?php echo url('category'); ?>" class="search-modal-item">按分类浏览</a>
            </div>
            <div class="search-modal-section">
                <div class="search-modal-section-title">搜索预览</div>
                <div class="search-modal-empty">
                    <svg viewBox="0 0 24 24" width="20" height="20"><path fill="currentColor" d="M15.5 14h-.79l-.28-.27a6.5 6.5 0 1 0-.7.7l.27.28v.79l5 5 1.5-1.5-5-5zm-6 0A4.5 4.5 0 1 1 14 9.5 4.5 4.5 0 0 1 9.5 14z"/></svg>
                    <span>输入关键词开始搜索</span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ((string)setting('code_footer', '') !== ''): ?>
<?php echo setting('code_footer'); ?>
<?php endif; ?>
<script src="<?php echo url('themes/default/script.js'); ?>?v=<?php echo (int)(@filemtime(__DIR__ . '/script.js') ?: time()); ?>"></script>
</body>
</html>
