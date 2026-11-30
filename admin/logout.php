<?php
/**
 * 退出登录
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Auth;

Auth::logout();
header('Location: ' . url('admin/login.php'));
exit;
