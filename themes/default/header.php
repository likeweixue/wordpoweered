<?php
/**
 * 前台页头
 */
use App\Models\Menu;
$menuItems = Menu::byLocation('primary');
$currentSiteName = setting('site_name', 'Wordpowered');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e($pageTitle ?? $currentSiteName); ?> - <?php echo e($currentSiteName); ?></title>
<meta name="description" content="<?php echo e(setting('site_description', '')); ?>">
<link rel="stylesheet" href="<?php echo url('themes/default/style.css'); ?>">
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
                            <?php foreach ($item['children'] as $child): ?>
                                <a href="<?php echo e($child['url']); ?>" target="<?php echo e($child['target']); ?>"><?php echo e($child['title']); ?></a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
        <div class="header-actions">
            <form action="<?php echo url('search'); ?>" method="get" class="search-box">
                <input type="text" name="q" placeholder="搜索..." value="<?php echo e($_GET['q'] ?? ''); ?>">
            </form>
            <button class="nav-toggle" onclick="document.getElementById('main-nav').classList.toggle('open')">☰</button>
        </div>
    </div>
</header>
