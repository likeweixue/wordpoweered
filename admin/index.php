<?php
/**
 * 后台入口
 * 统一路由：/admin/index.php?page=xxx
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Auth;

// 未安装则跳转安装
if (!is_installed()) {
    header('Location: ' . url('install/'));
    exit;
}

// 未登录跳转登录页
if (!Auth::check()) {
    header('Location: ' . url('admin/login.php'));
    exit;
}

// 获取当前页面
$page = $_GET['page'] ?? 'dashboard';

// 后台菜单定义（分组）
$adminNav = [
    '仪表盘' => [
        'dashboard' => ['仪表盘', 'home'],
    ],
    '内容' => [
        'posts'      => ['文章', 'article'],
        'says'       => ['说说', 'comment'],
        'categories' => ['分类', 'folder'],
        'tags'       => ['标签', 'tag'],
        'pages'      => ['页面', 'file'],
        'comments'   => ['评论', 'comment'],
        'media'      => ['附件', 'image'],
    ],
    '外观' => [
        'theme' => ['主题', 'palette'],
        'menus' => ['菜单', 'menu'],
    ],
    '系统' => [
        'overview' => ['概述', 'settings'],
        'settings' => ['系统设置', 'settings'],
        'users'    => ['用户管理', 'people'],
        'backup'   => ['备份', 'database'],
    ],
];

// 角色权限定义
$role = Auth::user()['role'] ?? 'subscriber';
$isAdmin = Auth::isAdmin(); // admin 或 editor

// 各角色可访问的页面（key => true）
$allowedPages = [
    'dashboard' => true,
    'posts' => true,
    'post_edit' => true,
    'overview' => true,
];

// author：可上传附件、管理评论
if ($role === 'author') {
    $allowedPages['media'] = true;
    $allowedPages['comments'] = true;
    $allowedPages['says'] = true;
}

// editor / admin：内容、外观、系统全部权限
if ($isAdmin) {
    foreach (['says', 'categories', 'tags', 'pages', 'page_edit', 'comments', 'media', 'theme', 'menus', 'settings'] as $p) {
        $allowedPages[$p] = true;
    }
}
// 仅超级管理员（admin）可管理用户与备份
if (Auth::isSuperAdmin()) {
    $allowedPages['users'] = true;
    $allowedPages['backup'] = true;
}

// 按角色过滤导航菜单
$roleNavMap = [
    'subscriber' => ['dashboard', 'posts', 'overview'],
    'author'     => ['dashboard', 'posts', 'says', 'media', 'comments', 'overview'],
    'editor'     => ['dashboard', 'posts', 'says', 'categories', 'tags', 'pages', 'comments', 'media', 'theme', 'menus', 'settings', 'overview'],
    'admin'      => ['dashboard', 'posts', 'says', 'categories', 'tags', 'pages', 'comments', 'media', 'theme', 'menus', 'settings', 'users', 'backup', 'overview'],
];
$visiblePages = $roleNavMap[$role] ?? ['dashboard', 'posts'];

$filteredNav = [];
foreach ($adminNav as $group => $items) {
    $filtered = array_filter($items, fn($key) => in_array($key, $visiblePages, true), ARRAY_FILTER_USE_KEY);
    if ($filtered) {
        $filteredNav[$group] = $filtered;
    }
}
$adminNav = $filteredNav;

if (!isset($allowedPages[$page])) {
    $page = 'dashboard';
    $forbidden = true;
}

// 加载对应控制器
$controllerFile = __DIR__ . '/controllers/' . $page . '.php';
if (!is_file($controllerFile)) {
    http_response_code(404);
    die('页面不存在');
}

// 定义后台渲染函数：接收已生成的 HTML 内容并套用布局
function admin_render_content(string $html): void
{
    global $page, $adminNav, $isAdmin, $pageTitle, $topbarAction;
    $activePage = $page;
    $nav = $adminNav;
    $admin = $isAdmin;
    $content = $html;
    $topbarAction = $topbarAction ?? '';
    include __DIR__ . '/includes/layout.php';
}

require $controllerFile;
