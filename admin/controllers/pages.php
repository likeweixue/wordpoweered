<?php
/**
 * 页面管理（独立页面）
 */

declare(strict_types=1);

use App\Models\Page;
use App\Core\Auth;
use App\Core\Csrf;

$pageTitle = '页面';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'delete') {
            Page::delete((int)($_POST['id'] ?? 0));
            flash('success', '页面已删除。');
        }
    }
    redirect('admin/index.php?page=pages');
}

$pages = Page::all('all');

// 顶栏主操作按钮
$topbarAction = '<a href="' . url('admin/index.php?page=page_edit') . '" class="btn btn-sm btn-primary">+ 新建页面</a>';

ob_start();
?>
<div class="card">
    <div class="card-header">
        <span class="card-title">全部页面</span>
    </div>
    <?php if ($pages): ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>标题</th><th>别名</th><th>状态</th><th>更新时间</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($pages as $p): ?>
                <tr>
                    <td><a href="<?php echo url('admin/index.php?page=page_edit&id=' . $p['id']); ?>"><?php echo e($p['title']); ?></a></td>
                    <td><code><?php echo e($p['slug']); ?></code></td>
                    <td><?php echo $p['status'] === 'published' ? '<span class="badge badge-green">已发布</span>' : '<span class="badge badge-gray">草稿</span>'; ?></td>
                    <td><?php echo e($p['updated_at']); ?></td>
                    <td class="actions">
                        <a href="<?php echo url('page/' . e($p['slug'])); ?>" target="_blank" class="btn btn-sm btn-secondary">查看</a>
                        <a href="<?php echo url('admin/index.php?page=page_edit&id=' . $p['id']); ?>" class="btn btn-sm btn-secondary">编辑</a>
                        <form method="post" action="" style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger" onclick="return wp_confirm('确定删除这个页面吗？')">删除</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div class="empty"><p>还没有页面。</p></div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
