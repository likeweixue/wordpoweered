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

if (!$footerShow) {
    // 不显示底栏，但仍需输出脚本和闭合标签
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
<script src="<?php echo url('themes/default/script.js'); ?>?v=<?php echo config('app.version', '1.6.0'); ?>"></script>
</body>
</html>
