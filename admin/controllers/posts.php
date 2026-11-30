<?php
/**
 * 文章管理：列表
 */

declare(strict_types=1);

use App\Models\Post;
use App\Models\Category;
use App\Core\Auth;
use App\Core\Csrf;

$pageTitle = '文章';

$status = $_GET['status'] ?? 'all';
$search = trim($_GET['search'] ?? '');
$pageNum = max(1, (int)($_GET['p'] ?? 1));
$perPage = 20;

// 处理删除
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        if ($_POST['action'] === 'delete' && !empty($_POST['id'])) {
            Post::delete((int)$_POST['id']);
            flash('success', '文章已删除。');
        } elseif ($_POST['action'] === 'bulk_delete' && !empty($_POST['ids'])) {
            foreach ($_POST['ids'] as $id) {
                Post::delete((int)$id);
            }
            flash('success', '已批量删除所选文章。');
        }
    }
    redirect('admin/index.php?page=posts&status=' . urlencode($status));
}

$result = Post::paginate($pageNum, $perPage, $status, null, $search);
$posts = $result['items'];
$total = $result['total'];
$totalPages = max(1, (int)ceil($total / $perPage));

// 非管理员只看自己的文章
if (!Auth::isAdmin()) {
    $posts = array_filter($posts, fn($p) => (int)$p['author_id'] === Auth::id());
}

// 顶栏主操作按钮
$topbarAction = '<a href="' . url('admin/index.php?page=post_edit') . '" class="btn btn-sm btn-primary">+ 写文章</a>';

ob_start();
?>
<div class="card">
    <div class="card-header">
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <a href="<?php echo url('admin/index.php?page=posts'); ?>" class="btn btn-sm <?php echo $status === 'all' ? 'btn-primary' : 'btn-secondary'; ?>">全部</a>
            <a href="<?php echo url('admin/index.php?page=posts&status=published'); ?>" class="btn btn-sm <?php echo $status === 'published' ? 'btn-primary' : 'btn-secondary'; ?>">已发布</a>
            <a href="<?php echo url('admin/index.php?page=posts&status=draft'); ?>" class="btn btn-sm <?php echo $status === 'draft' ? 'btn-primary' : 'btn-secondary'; ?>">草稿</a>
            <form method="get" action="<?php echo url('admin/index.php'); ?>" style="display:flex; gap:6px; margin-left:8px; align-items:center;">
                <input type="hidden" name="page" value="posts">
                <input type="hidden" name="status" value="<?php echo e($status); ?>">
                <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="搜索标题或内容..." class="search-input-sm">
                <button type="submit" class="btn btn-sm btn-secondary search-btn-sm">搜索</button>
            </form>
        </div>
    </div>

    <?php if ($posts): ?>
    <form method="post" action="">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="bulk_delete">
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:36px;"><input type="checkbox" id="select-all"></th>
                        <th>标题</th>
                        <th>分类</th>
                        <th>状态</th>
                        <th>浏览量</th>
                        <th>发布时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($posts as $p): ?>
                    <tr>
                        <td><input type="checkbox" name="ids[]" value="<?php echo $p['id']; ?>" class="row-checkbox"></td>
                        <td>
                            <a href="<?php echo url('admin/index.php?page=post_edit&id=' . $p['id']); ?>"><?php echo e($p['title']); ?></a>
                            <?php if ($p['cover']): ?><span style="color:#f6821f; font-size:12px;">🖼</span><?php endif; ?>
                        </td>
                        <td><?php echo e($p['category_name'] ?? '—'); ?></td>
                        <td><?php echo $p['status'] === 'published' ? '<span class="badge badge-green">已发布</span>' : '<span class="badge badge-gray">草稿</span>'; ?></td>
                        <td><?php echo $p['views']; ?></td>
                        <td><?php echo e($p['created_at']); ?></td>
                        <td class="actions">
                            <a href="<?php echo url('admin/index.php?page=post_edit&id=' . $p['id']); ?>" class="btn btn-sm btn-secondary">编辑</a>
                            <button type="submit" name="id" value="<?php echo $p['id']; ?>" onclick="return wp_confirm('确定删除这篇文章吗？')" class="btn btn-sm btn-danger" formaction="<?php echo url('admin/index.php?page=posts&status=' . urlencode($status)); ?>">删除</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top:12px;">
            <button type="submit" onclick="return wp_confirm('确定删除所选文章吗？')" class="btn btn-sm btn-danger">批量删除</button>
        </div>
    </form>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $pageNum): ?>
                <span class="current"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="<?php echo url('admin/index.php?page=posts&status=' . urlencode($status) . '&search=' . urlencode($search) . '&p=' . $i); ?>"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

    <?php else: ?>
        <div class="empty"><p>没有找到文章。</p></div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
