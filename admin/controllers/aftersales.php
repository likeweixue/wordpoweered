<?php
/**
 * 商店 - 售后服务（工单）
 */

declare(strict_types=1);

use App\Models\StoreAftersale;
use App\Core\Csrf;

$pageTitle = '售后服务';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        if ($id > 0 && StoreAftersale::updateStatus($id, $status) > 0) {
            flash('success', '工单状态已更新为「' . StoreAftersale::label($status) . '」。');
        }
    }
    redirect('admin/index.php?page=aftersales&status=' . urlencode((string)($_POST['tab'] ?? 'all')));
}

$tab = (string)($_GET['status'] ?? 'all');
if ($tab !== 'all' && !isset(StoreAftersale::STATUS_LABELS[$tab])) {
    $tab = 'all';
}
$search = trim((string)($_GET['search'] ?? ''));
$pageNum = max(1, (int)($_GET['p'] ?? 1));
$result = StoreAftersale::paginate($pageNum, 20, $tab, ['search' => $search]);
$tickets = $result['items'];
$totalPages = max(1, (int)ceil($result['total'] / 20));
$counts = StoreAftersale::counts();

ob_start();
?>
<div class="card">
    <div class="theme-tabs">
        <a href="<?php echo url('admin/index.php?page=aftersales&status=all'); ?>" class="theme-tab <?php echo $tab === 'all' ? 'active' : ''; ?>">全部<span class="tab-badge"><?php echo $counts['all']; ?></span></a>
        <?php foreach (StoreAftersale::STATUS_LABELS as $key => $label): ?>
            <a href="<?php echo url('admin/index.php?page=aftersales&status=' . $key); ?>" class="theme-tab <?php echo $tab === $key ? 'active' : ''; ?>"><?php echo e($label); ?><span class="tab-badge"><?php echo $counts[$key]; ?></span></a>
        <?php endforeach; ?>
        <?php echo wp_admin_search('aftersales', ['status' => $tab], '搜索订单号 / 商品 / 问题描述', $search); ?>
    </div>

    <?php if ($tickets): ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>订单号</th><th>商品</th><th>用户</th><th>问题描述</th><th>状态</th><th>提交时间</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($tickets as $t): ?>
                <tr>
                    <td><code><?php echo e($t['order_no']); ?></code></td>
                    <td><?php echo e($t['product_title'] ?: '—'); ?></td>
                    <td><?php echo e($t['user_name'] ?? $t['user_username'] ?? '游客'); ?></td>
                    <td style="max-width:320px; white-space:pre-wrap;"><?php echo e($t['content']); ?></td>
                    <td><span class="badge <?php echo StoreAftersale::STATUS_BADGES[$t['status']] ?? 'badge-gray'; ?>"><?php echo e(StoreAftersale::label($t['status'])); ?></span></td>
                    <td><?php echo e($t['created_at']); ?></td>
                    <td class="actions">
                        <?php foreach (StoreAftersale::STATUS_LABELS as $st => $sl): ?>
                            <?php if ($st !== $t['status']): ?>
                                <form method="post" action="" style="display:inline;">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                    <input type="hidden" name="status" value="<?php echo $st; ?>">
                                    <input type="hidden" name="tab" value="<?php echo e($tab); ?>">
                                    <button type="submit" class="btn btn-sm btn-secondary"><?php echo e($sl); ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $pageNum): ?><span class="current"><?php echo $i; ?></span>
            <?php else: ?><a href="<?php echo url('admin/index.php?page=aftersales&status=' . $tab . '&p=' . $i . ($search ? '&search=' . urlencode($search) : '')); ?>"><?php echo $i; ?></a><?php endif; ?>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
    <?php else: ?>
        <div class="empty"><p>暂无售后工单。</p></div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
