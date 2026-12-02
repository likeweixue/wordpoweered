<?php
/**
 * 「我的」个人资料页
 */

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Models\User;

$pageTitle = '我的';

$user = User::find(Auth::id()) ?: Auth::user();

// 顶栏「写文章」按钮
$topbarAction = '<a href="' . url('admin/index.php?page=post_edit') . '" class="btn btn-sm btn-primary">+ 写文章</a>';

// 修改资料
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'update_profile') {
            $nickname = trim($_POST['nickname'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $bio = trim($_POST['bio'] ?? '');
            $avatar = trim($_POST['avatar'] ?? '');

            if ($nickname === '') {
                flash('error', '显示名称不能为空。');
            } else {
                $data = ['nickname' => $nickname, 'email' => $email, 'bio' => $bio, 'avatar' => $avatar];
                // 如果填写了新密码则更新
                $newPassword = $_POST['password'] ?? '';
                if ($newPassword !== '') {
                    if (strlen($newPassword) < 6) {
                        flash('error', '密码至少 6 位。');
                        redirect('admin/index.php?page=profile');
                    }
                    $data['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
                }
                User::update((int)$user['id'], $data);
                // 刷新会话中的用户信息
                $fresh = User::find((int)$user['id']);
                $_SESSION['user'] = $fresh;
                flash('success', '资料已更新。');
            }
        }
    }
    redirect('admin/index.php?page=profile');
}

ob_start();
?>
<div class="card">
    <div class="profile-head">
        <?php if (!empty($user['avatar'])): ?>
            <img src="<?php echo e($user['avatar']); ?>" class="profile-avatar" alt="<?php echo e($user['nickname']); ?>">
        <?php else: ?>
            <span class="profile-avatar profile-avatar-text"><?php echo e(mb_substr($user['nickname'] ?? 'U', 0, 1)); ?></span>
        <?php endif; ?>
        <div class="profile-info">
            <div class="profile-name"><?php echo e($user['nickname'] ?: $user['username']); ?></div>
            <div class="profile-username">@<?php echo e($user['username']); ?></div>
            <?php if (!empty($user['bio'])): ?>
                <div class="profile-bio"><?php echo e($user['bio']); ?></div>
            <?php endif; ?>
        </div>
        <button type="button" class="btn btn-sm btn-primary" onclick="wp_open_edit_profile()">编辑资料</button>
    </div>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">个人信息</span></div>
    <table class="data-table">
        <tbody>
            <tr><td style="width:120px; font-weight:600;">显示名称</td><td><?php echo e($user['nickname'] ?: '—'); ?></td></tr>
            <tr><td style="font-weight:600;">用户名</td><td><?php echo e($user['username']); ?></td></tr>
            <tr><td style="font-weight:600;">电子邮箱</td><td><?php echo e($user['email'] ?: '无'); ?></td></tr>
            <tr><td style="font-weight:600;">角色</td><td><span class="badge badge-green"><?php echo e($user['role']); ?></span></td></tr>
            <tr><td style="font-weight:600;">简介</td><td><?php echo e($user['bio'] ?: '无'); ?></td></tr>
            <tr><td style="font-weight:600;">注册时间</td><td><?php echo e($user['created_at']); ?></td></tr>
        </tbody>
    </table>
</div>

<!-- 编辑资料弹窗 -->
<div class="modal-overlay" id="edit-profile-modal" style="display:none;">
    <div class="modal" style="width:480px;">
        <div class="modal-header">
            <span class="card-title">编辑资料</span>
            <button type="button" class="modal-close" onclick="wp_close_edit_profile()">×</button>
        </div>
        <form method="post" action="">
            <div class="modal-body">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="update_profile">
                <div class="form-group">
                    <label>显示名称 *</label>
                    <input type="text" name="nickname" value="<?php echo e($user['nickname']); ?>" required>
                </div>
                <div class="form-group">
                    <label>电子邮箱</label>
                    <input type="email" name="email" value="<?php echo e($user['email']); ?>">
                </div>
                <div class="form-group">
                    <label>头像地址（URL，留空用昵称首字）</label>
                    <input type="text" name="avatar" value="<?php echo e($user['avatar']); ?>" placeholder="https://...">
                </div>
                <div class="form-group">
                    <label>简介</label>
                    <textarea name="bio" rows="3" placeholder="介绍一下自己..."><?php echo e($user['bio']); ?></textarea>
                </div>
                <div class="form-group">
                    <label>新密码（留空则不修改）</label>
                    <input type="password" name="password" placeholder="至少 6 位">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="wp_close_edit_profile()">取消</button>
                <button type="submit" class="btn btn-primary">保存</button>
            </div>
        </form>
    </div>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
