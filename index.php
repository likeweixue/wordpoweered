<?php
/**
 * 项目根入口（兼容 Nginx 将站点根目录指向项目根的部署方式）
 *
 * 作用：
 * 1. 未安装时自动跳转到 /install/ 安装向导（修复根目录 403 不跳转的问题）。
 * 2. 已安装时交由 public/index.php 处理前台路由。
 *
 * 注意：此处不加载 app/bootstrap.php，因为未安装时 config/config.php 可能不存在，
 * 直接加载会触发 require 致命错误。
 */

declare(strict_types=1);

$configFile = __DIR__ . '/config/config.php';
$installed = false;

if (is_file($configFile)) {
    $cfg = require $configFile;
    $installed = !empty($cfg['db']['database']) && !empty($cfg['db']['username']);
}

if (!$installed) {
    // 计算站点基路径（兼容子目录部署），然后跳转到安装向导
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $base = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    // 去掉可能因重写而带上的 /public 尾巴
    if (str_ends_with($base, '/public')) {
        $base = substr($base, 0, -7);
    }
    header('Location: ' . $base . '/install/');
    exit;
}

// 已安装：交给前台入口处理路由
require __DIR__ . '/public/index.php';
