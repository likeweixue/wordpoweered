<?php
/**
 * 商店 - 用户（买家）
 */

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Database;

$pageTitle = '商店用户';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            if ($action === 'block') {
                Database::execute("UPDATE users SET store_status = 'blocked' WHERE id = ?", [$id]);
                flash('success', '已加入拉黑列表。');
            } elseif ($action === 'unblock') {
                Database::execute("UPDATE users SET store_status = 'normal' WHERE id = ?", [$id]);
                flash('success', '已解除拉黑。');
            } elseif ($action === 'vip') {
                Database::execute('UPDATE users SET store_vip = 1 WHERE id = ?', [$id]);
                flash('success', '已设为会员用户。');
            } elseif ($action === 'unvip') {
                Database::execute('UPDATE users SET store_vip = 0 WHERE id = ?', [$id]);
                flash('success', '已取消会员。');
            }
        }
    }
    redirect('admin/index.php?page=store_users&tab=' . ($_POST['tab'] ?? 'all'));
}

$tab = $_GET['tab'] ?? 'all';
if (!in_array($tab, ['all', 'blocked', 'vip'], true)) {
    $tab = 'all';
}
$tabs = ['all' => '全部用户', 'blocked' => '拉黑用户', 'vip' => '会员用户'];

$where = '';
if ($tab === 'blocked') {
    $where = "WHERE u.store_status = 'blocked'";
} elseif ($tab === 'vip') {
    $where = 'WHERE u.store_vip = 1';
}

$users = Database::fetchAll(
    "SELECT u.id, u.username, u.nickname, u.email, u.store_status, u.store_vip, u.created_at,
            (SELECT COUNT(*) FROM store_orders o WHERE o.user_id = u.id) AS order_count,
            (SELECT COALESCE(SUM(o.amount),0) FROM store_orders o WHERE o.user_id = u.id AND o.status IN ('paid','shipped','completed')) AS total_spent
     FROM users u $where
     ORDER BY total_spent DESC, u.id DESC
     LIMIT 200"
);

ob_start();
?>
<div class="card">
    <div class="theme-tabs">
        <?php foreach ($tabs as $key => $label): ?>
            <a href="<?php echo url('admin/index.php?page=store_users&tab=' . $key); ?>" class="theme-tab <?php echo $tab === $key ? 'active' : ''; ?>"><?php echo e($label); ?></a>
        <?php endforeach; ?>
    </div>
    <?php if ($users): ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>用户</th><th>邮箱</th><th>订单数</th><th>累计消费</th><th>标签</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?php echo e($u['nickname'] ?: $u['username']); ?> <span class="hint">@<?php echo e($u['username']); ?></span></td>
                    <td><?php echo e($u['email'] ?: '—'); ?></td>
                    <td><?php echo (int)$u['order_count']; ?></td>
                    <td>¥<?php echo number_format((float)$u['total_spent'], 2); ?></td>
                    <td>
                        <?php if ($u['store_status'] === 'blocked'): ?><span class="badge badge-gray">已拉黑</span><?php endif; ?>
                        <?php if ((int)$u['store_vip'] === 1): ?><span class="badge badge-orange">会员</span><?php endif; ?>
                        <?php if ($u['store_status'] !== 'blocked' && (int)$u['store_vip'] === 0): ?><span class="badge badge-green">普通</span><?php endif; ?>
                    </td>
                    <td class="actions">
                        <?php if ($u['store_status'] === 'blocked'): ?>
                            <form method="post" action="" style="display:inline;">
                                <?php echo csrf_field(); ?><input type="hidden" name="action" value="unblock"><input type="hidden" name="id" value="<?php echo $u['id']; ?>"><input type="hidden" name="tab" value="<?php echo e($tab); ?>">
                                <button type="submit" class="btn btn-sm btn-secondary">解除拉黑</button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="" style="display:inline;" onsubmit="return wp_confirm('拉黑后该用户无法下单，确定？')">
                                <?php echo csrf_field(); ?><input type="hidden" name="action" value="block"><input type="hidden" name="id" value="<?php echo $u['id']; ?>"><input type="hidden" name="tab" value="<?php echo e($tab); ?>">
                                <button type="submit" class="btn btn-sm btn-danger">拉黑</button>
                            </form>
                        <?php endif; ?>
                        <?php if ((int)$u['store_vip'] === 1): ?>
                            <form method="post" action="" style="display:inline;">
                                <?php echo csrf_field(); ?><input type="hidden" name="action" value="unvip"><input type="hidden" name="id" value="<?php echo $u['id']; ?>"><input type="hidden" name="tab" value="<?php echo e($tab); ?>">
                                <button type="submit" class="btn btn-sm btn-secondary">取消会员</button>
                            </form>
                        <?php else: ?>
                            <form method="post" action="" style="display:inline;">
                                <?php echo csrf_field(); ?><input type="hidden" name="action" value="vip"><input type="hidden" name="id" value="<?php echo $u['id']; ?>"><input type="hidden" name="tab" value="<?php echo e($tab); ?>">
                                <button type="submit" class="btn btn-sm btn-secondary">设为会员</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div class="empty"><p>暂无用户。</p></div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
