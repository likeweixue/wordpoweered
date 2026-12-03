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
$filterCategory = (int)($_GET['category'] ?? 0);
$filterTag = (int)($_GET['tag'] ?? 0);
$filterAuthor = (int)($_GET['author'] ?? 0);
$filterVisibility = $_GET['visibility'] ?? '';

// 个人中心态：self=1 或非管理员，只看自己的文章，侧栏保持精简
$selfMode = (($_GET['self'] ?? '') === '1') || !Auth::isAdmin();
$selfSuffix = $selfMode ? '&self=1' : '';

// 处理操作
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'delete' && !empty($_POST['id'])) {
            Post::delete((int)$_POST['id']);
            flash('success', '文章已删除。');
        } elseif ($action === 'bulk_delete' && !empty($_POST['ids'])) {
            foreach ($_POST['ids'] as $id) {
                Post::delete((int)$id);
            }
            flash('success', '已批量删除所选文章。');
        } elseif ($action === 'toggle_visibility' && !empty($_POST['id'])) {
            $p = Post::find((int)$_POST['id']);
            if ($p) {
                $newStatus = $p['status'] === 'published' ? 'draft' : 'published';
                Post::update($p['id'], ['status' => $newStatus]);
                flash('success', $newStatus === 'published' ? '文章已设为公开。' : '文章已设为私密。');
            }
        } elseif ($action === 'unpublish' && !empty($_POST['id'])) {
            Post::update((int)$_POST['id'], ['status' => 'draft']);
            flash('success', '文章已取消发布。');
        }
    }
    redirect('admin/index.php?page=posts&status=' . urlencode($status) . $selfSuffix);
}

$filters = [];
if ($filterAuthor > 0) $filters['author_id'] = $filterAuthor;
if ($filterTag > 0) $filters['tag_id'] = $filterTag;
if ($filterVisibility !== '') $filters['visibility'] = $filterVisibility;

// 个人中心态（self=1）或非管理员：只看自己的文章
if ($selfMode) {
    $filters['author_id'] = Auth::id();
}

$result = Post::paginate($pageNum, $perPage, $status, $filterCategory > 0 ? $filterCategory : null, $search, $filters);
$posts = $result['items'];
$total = $result['total'];
$totalPages = max(1, (int)ceil($total / $perPage));

// 筛选用数据
$allCategories = Category::all();
$allTags = \App\Models\Tag::all();
$allUsers = \App\Models\User::all();

// 顶栏主操作按钮
$topbarAction = '<a href="' . url('admin/index.php?page=post_edit' . $selfSuffix) . '" class="btn btn-sm btn-primary">+ 写文章</a>';

ob_start();
?>
<div class="card">
    <div class="card-header">
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:nowrap; overflow:hidden; min-width:0;">
            <a href="<?php echo url('admin/index.php?page=posts' . $selfSuffix); ?>" class="btn btn-sm <?php echo $status === 'all' ? 'btn-primary' : 'btn-secondary'; ?>">全部</a>
            <a href="<?php echo url('admin/index.php?page=posts&status=published' . $selfSuffix); ?>" class="btn btn-sm <?php echo $status === 'published' ? 'btn-primary' : 'btn-secondary'; ?>">已发布</a>
            <a href="<?php echo url('admin/index.php?page=posts&status=draft' . $selfSuffix); ?>" class="btn btn-sm <?php echo $status === 'draft' ? 'btn-primary' : 'btn-secondary'; ?>">草稿</a>
            <form method="get" action="<?php echo url('admin/index.php'); ?>" style="display:flex; gap:6px; margin-left:8px; align-items:center;">
                <input type="hidden" name="page" value="posts">
                <input type="hidden" name="status" value="<?php echo e($status); ?>">
                <?php if ($selfMode): ?><input type="hidden" name="self" value="1"><?php endif; ?>
                <input type="text" name="search" value="<?php echo e($search); ?>" placeholder="搜索标题或内容..." class="search-input-sm">
                <button type="submit" class="btn btn-sm btn-secondary search-btn-sm">搜索</button>
            </form>
            <span style="flex:1;"></span>
            <!-- 筛选器 -->
            <form method="get" action="<?php echo url('admin/index.php'); ?>" style="display:flex; gap:6px; align-items:center;">
                <input type="hidden" name="page" value="posts">
                <input type="hidden" name="status" value="<?php echo e($status); ?>">
                <?php if ($selfMode): ?><input type="hidden" name="self" value="1"><?php endif; ?>
                <select name="category" class="search-input-sm" style="width:auto;" onchange="this.form.submit()">
                    <option value="0">全部分类</option>
                    <?php foreach ($allCategories as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo $filterCategory === (int)$c['id'] ? 'selected' : ''; ?>><?php echo e($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="tag" class="search-input-sm" style="width:auto;" onchange="this.form.submit()">
                    <option value="0">全部标签</option>
                    <?php foreach ($allTags as $t): ?>
                        <option value="<?php echo $t['id']; ?>" <?php echo $filterTag === (int)$t['id'] ? 'selected' : ''; ?>><?php echo e($t['name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (Auth::isAdmin()): ?>
                <select name="author" class="search-input-sm" style="width:auto;" onchange="this.form.submit()">
                    <option value="0">全部用户</option>
                    <?php foreach ($allUsers as $u): ?>
                        <option value="<?php echo $u['id']; ?>" <?php echo $filterAuthor === (int)$u['id'] ? 'selected' : ''; ?>><?php echo e($u['nickname'] ?? $u['username']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
                <select name="visibility" class="search-input-sm" style="width:auto;" onchange="this.form.submit()">
                    <option value="">全部可见性</option>
                    <option value="published" <?php echo $filterVisibility === 'published' ? 'selected' : ''; ?>>公开</option>
                    <option value="draft" <?php echo $filterVisibility === 'draft' ? 'selected' : ''; ?>>私密</option>
                </select>
            </form>
        </div>
    </div>

    <?php if ($posts): ?>
    <form method="post" action="">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="bulk_delete">
        <div class="bulk-bar" id="bulk-bar" style="display:none;">
            <span id="bulk-count">已选 0 项</span>
            <button type="submit" onclick="return wp_confirm('确定删除所选文章吗？')" class="btn btn-sm btn-danger">批量删除</button>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width:36px;"><input type="checkbox" id="select-all"></th>
                        <th style="width:64px;">封面</th>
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
                        <td class="col-cover"><?php if ($p['cover']): ?><img src="<?php echo e(url($p['cover'])); ?>" alt="" loading="lazy"><?php endif; ?></td>
                        <td>
                            <?php
                            if ($p['status'] !== 'published') {
                                $dotClass = 'dot-red'; $dotTitle = '草稿（未发布 / 隐藏）';
                            } elseif (!empty($p['draft_content'])) {
                                $dotClass = 'dot-blue'; $dotTitle = '有未发布的更新';
                            } else {
                                $dotClass = 'dot-green'; $dotTitle = '已发布';
                            }
                            ?>
                            <span class="status-dot <?php echo $dotClass; ?>" title="<?php echo e($dotTitle); ?>"></span>
                            <a href="<?php echo url('admin/index.php?page=post_edit&id=' . $p['id'] . $selfSuffix); ?>"><?php echo e($p['title']); ?></a>
                            <?php if ($p['status'] === 'published'): ?>
                                <a href="<?php echo url('article/' . e($p['slug'])); ?>" target="_blank" class="title-arrow" title="查看前台页面">
                                    <svg viewBox="0 0 24 24" width="14" height="14"><path fill="currentColor" d="M14 4h6v6h-2V7.4l-8.3 8.3-1.4-1.4L16.6 6H14V4zM4 20h16v-2H4v2z"/></svg>
                                </a>
                            <?php endif; ?>
                        </td>
                        <td><?php echo e($p['category_name'] ?? '—'); ?></td>
                        <td><?php echo $p['status'] === 'published' ? '<span class="badge badge-green">已发布</span>' : '<span class="badge badge-gray">草稿</span>'; ?></td>
                        <td><?php echo $p['views']; ?></td>
                        <td><?php echo e($p['created_at']); ?></td>
                        <td class="actions">
                            <button type="submit" name="action" value="toggle_visibility" class="icon-btn eye-btn <?php echo $p['status'] === 'published' ? 'is-public' : ''; ?>" title="<?php echo $p['status'] === 'published' ? '公开（点击设为私密）' : '私密（点击设为公开）'; ?>">
                                <svg viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M12 4C6 4 1.5 8 1.5 12S6 20 12 20s10.5-4 10.5-8S18 4 12 4zm0 13a5 5 0 1 1 0-10 5 5 0 0 1 0 10zm0-8a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></svg>
                                <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                            </button>
                            <div class="dropdown">
                                <button type="button" class="icon-btn dots-btn" onclick="wp_toggle_dropdown(this)" title="更多操作">
                                    <svg viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M12 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 2a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm0 6a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>
                                </button>
                                <div class="dropdown-menu">
                                    <a href="<?php echo url('admin/index.php?page=post_edit&id=' . $p['id'] . $selfSuffix); ?>" class="dropdown-item">编辑</a>
                                    <a href="<?php echo url('article/' . e($p['slug'])); ?>" target="_blank" class="dropdown-item">查看</a>
                                    <?php if ($p['status'] === 'published'): ?>
                                        <button type="submit" name="action" value="unpublish" class="dropdown-item danger" onclick="return wp_confirm('确定取消发布这篇文章吗？')">
                                            <input type="hidden" name="id" value="<?php echo $p['id']; ?>">取消发布
                                        </button>
                                    <?php endif; ?>
                                    <button type="submit" name="action" value="delete" class="dropdown-item danger" onclick="return wp_confirm('确定删除这篇文章吗？')">
                                        <input type="hidden" name="id" value="<?php echo $p['id']; ?>">删除
                                    </button>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $pageNum): ?>
                <span class="current"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="<?php echo url('admin/index.php?page=posts&status=' . urlencode($status) . '&search=' . urlencode($search) . '&p=' . $i . $selfSuffix); ?>"><?php echo $i; ?></a>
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
