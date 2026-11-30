<?php
/**
 * 前台页脚
 */
$currentSiteName = setting('site_name', 'Wordpowered');
$footerText = setting('footer_text', '');
?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-inner">
            <div class="footer-brand">
                <span class="brand-mark">W</span>
                <span><?php echo e($currentSiteName); ?></span>
            </div>
            <p class="footer-desc"><?php echo e($footerText ?: setting('site_description', '')); ?></p>
            <p class="copyright">
                © <?php echo date('Y'); ?> <?php echo e($currentSiteName); ?> · 由 <a href="https://chatbbs.cn" target="_blank">Wordpowered</a> 强力驱动
            </p>
        </div>
    </div>
</footer>
<script src="<?php echo url('themes/default/script.js'); ?>"></script>
</body>
</html>
