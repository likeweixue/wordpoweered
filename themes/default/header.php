<?php
/**
 * 前台页头
 */
use App\Models\Menu;
$menuItems = Menu::byLocation('primary');
$currentSiteName = setting('site_name', 'Wordpowered');
$themeSlug = setting('theme', 'default');
$colorHeader = setting('theme_' . $themeSlug . '_color_header', '#ffffff');
$colorFooter = setting('theme_' . $themeSlug . '_color_footer', '#ffffff');
$colorBg = setting('theme_' . $themeSlug . '_color_bg', '#f7f8fa');
$grayMode = setting('theme_' . $themeSlug . '_gray_mode', '0') === '1';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e($pageTitle ?? $currentSiteName); ?> - <?php echo e($currentSiteName); ?></title>
<meta name="description" content="<?php echo e(setting('site_description', '')); ?>">
<link rel="stylesheet" href="<?php echo url('themes/default/style.css'); ?>?v=<?php echo config('app.version', '1.6.0'); ?>">
<style>
    :root {
        --header-bg: <?php echo e($colorHeader); ?>;
        --footer-bg: <?php echo e($colorFooter); ?>;
        --bg: <?php echo e($colorBg); ?>;
    }
    <?php if ($grayMode): ?>
    html { filter: grayscale(100%); -webkit-filter: grayscale(100%); }
    <?php endif; ?>
</style>
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="<?php echo url(); ?>" class="brand">
            <span class="brand-mark">W</span>
            <span class="brand-text"><?php echo e($currentSiteName); ?></span>
        </a>
        <nav class="main-nav" id="main-nav">
            <?php foreach ($menuItems as $item): ?>
                <?php if (empty($item['children'])): ?>
                    <a href="<?php echo e($item['url']); ?>" target="<?php echo e($item['target']); ?>"><?php echo e($item['title']); ?></a>
                <?php else: ?>
                    <div class="nav-dropdown">
                        <a href="<?php echo e($item['url']); ?>"><?php echo e($item['title']); ?> ▾</a>
                        <div class="dropdown-menu">
                            <div class="container">
                                <?php foreach ($item['children'] as $child): ?>
                                    <a href="<?php echo e($child['url']); ?>" target="<?php echo e($child['target']); ?>"><?php echo e($child['title']); ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <div class="header-actions">
            <form action="<?php echo url('search'); ?>" method="get" class="search-box" id="search-box">
                <input type="text" name="q" placeholder="搜索..." value="<?php echo e($_GET['q'] ?? ''); ?>">
                <button type="button" class="search-icon-btn" onclick="toggleSearch()" aria-label="搜索">
                    <svg viewBox="0 0 24 24" width="18" height="18"><path fill="currentColor" d="M15.5 14h-.79l-.28-.27a6.5 6.5 0 1 0-.7.7l.27.28v.79l5 5 1.5-1.5-5-5zm-6 0A4.5 4.5 0 1 1 14 9.5 4.5 4.5 0 0 1 9.5 14z"/></svg>
                </button>
            </form>
            <button type="button" class="theme-toggle" onclick="toggleDarkMode()" title="暗色/明亮切换">
                <svg viewBox="0 0 24 24" width="18" height="18"><path fill="currentColor" d="M12 3a9 9 0 1 0 9 9c0-.46-.04-.92-.1-1.36a5.39 5.39 0 0 1-4.4 2.26 5.4 5.4 0 0 1-3.14-9.8c-.44-.06-.9-.1-1.36-.1z"/></svg>
            </button>
            <button class="nav-toggle" onclick="document.getElementById('main-nav').classList.toggle('open')">☰</button>
        </div>
    </div>
</header>
