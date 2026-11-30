<?php
/**
 * 后台登录页
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Auth;

if (!is_installed()) {
    header('Location: ' . url('install/'));
    exit;
}

if (Auth::check()) {
    header('Location: ' . url('admin/'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!\App\Core\Csrf::verify($_POST['_token'] ?? '')) {
        $error = '会话已过期，请重试。';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if (Auth::attempt($username, $password)) {
            header('Location: ' . url('admin/'));
            exit;
        }
        $error = '用户名或密码错误。';
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>登录 - <?php echo e(setting('site_name', 'Wordpowered')); ?> 后台</title>
<style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "PingFang SC", "Microsoft YaHei", sans-serif; background: #f5f5f5; display: flex; align-items: center; justify-content: center; min-height: 100vh; color: #1c1c1c; }
    .card { background: #fff; border: 1px solid #e5e5e5; border-radius: 12px; padding: 36px; width: 360px; box-shadow: 0 4px 12px rgba(0,0,0,.06); }
    .logo { text-align: center; margin-bottom: 24px; }
    .logo h1 { font-size: 22px; font-weight: 700; }
    .logo p { color: #999; font-size: 12px; margin-top: 2px; }
    .field { margin-bottom: 16px; }
    label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
    input { width: 100%; padding: 10px 12px; border: 1px solid #d9d9d9; border-radius: 6px; font-size: 14px; }
    input:focus { outline: none; border-color: #f6821f; box-shadow: 0 0 0 2px rgba(246,130,31,.15); }
    .btn { width: 100%; padding: 11px; background: #f6821f; color: #fff; border: none; border-radius: 6px; font-size: 15px; font-weight: 600; cursor: pointer; }
    .btn:hover { background: #e57616; }
    .error { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px; font-size: 13px; }
    .back { text-align: center; margin-top: 16px; font-size: 13px; }
    .back a { color: #666; text-decoration: none; }
    .back a:hover { color: #f6821f; }
</style>
</head>
<body>
<div class="card">
    <div class="logo">
        <h1>Wordpowered</h1>
        <p>管理后台登录</p>
    </div>
    <?php if ($error): ?><div class="error"><?php echo e($error); ?></div><?php endif; ?>
    <form method="post" action="">
        <?php echo csrf_field(); ?>
        <div class="field">
            <label>用户名</label>
            <input type="text" name="username" autofocus required>
        </div>
        <div class="field">
            <label>密码</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit" class="btn">登 录</button>
    </form>
    <div class="back"><a href="<?php echo url(); ?>">← 返回站点</a></div>
</div>
</body>
</html>
