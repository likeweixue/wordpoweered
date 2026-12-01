<?php
/**
 * 分类管理
 */

declare(strict_types=1);

use App\Models\Category;
use App\Core\Csrf;

$pageTitle = '分类';

// 处理操作
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'create') {
            $name = trim($_POST['name'] ?? '');
            $slug = trim($_POST['slug'] ?? '') ?: preg_replace('/[^a-zA-Z0-9\x{4e00}-\x{9fa5}-]+/u', '-', $name);
            if ($name) {
                Category::create(['name' => $name, 'slug' => trim($slug, '-') ?: 'cat-' . time(), 'description' => $_POST['description'] ?? '']);
                flash('success', '分类已添加。');
            }
        } elseif ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            Category::update($id, [
                'name' => trim($_POST['name'] ?? ''),
                'slug' => trim($_POST['slug'] ?? ''),
                'description' => $_POST['description'] ?? '',
            ]);
            flash('success', '分类已更新。');
        } elseif ($action === 'delete') {
            Category::delete((int)($_POST['id'] ?? 0));
            flash('success', '分类已删除（其下文章已归为未分类）。');
        }
    }
    redirect('admin/index.php?page=categories');
}

$categories = Category::all();
$editing = isset($_GET['edit']) ? Category::find((int)$_GET['edit']) : null;

// 顶栏主操作按钮
$topbarAction = '<button type="button" class="btn btn-sm btn-primary" onclick="wp_toggle_add_category()">+ 新建分类</button>';

ob_start();
?>
<div class="card" id="add-category-card" style="<?php echo $editing ? '' : 'display:none;'; ?>">
    <div class="card-header">
        <span class="card-title"><?php echo $editing ? '编辑分类' : '新建分类'; ?></span>
        <button type="button" class="btn btn-sm btn-secondary" onclick="wp_toggle_add_category()">收起</button>
    </div>
    <form method="post" action="" class="form-row" style="align-items:flex-end;">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="<?php echo $editing ? 'update' : 'create'; ?>">
        <?php if ($editing): ?><input type="hidden" name="id" value="<?php echo $editing['id']; ?>"><?php endif; ?>
        <div class="form-group" style="flex:2;">
            <label>名称</label>
            <input type="text" name="name" value="<?php echo e($editing['name'] ?? ''); ?>" required>
        </div>
        <div class="form-group" style="flex:2;">
            <label>别名 (slug)</label>
            <input type="text" name="slug" value="<?php echo e($editing['slug'] ?? ''); ?>" placeholder="留空自动生成">
        </div>
        <div class="form-group" style="flex:3;">
            <label>描述</label>
            <input type="text" name="description" value="<?php echo e($editing['description'] ?? ''); ?>">
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-primary"><?php echo $editing ? '保存' : '添加'; ?></button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">全部分类</span></div>
    <?php if ($categories): ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>名称</th><th>别名</th><th>描述</th><th>文章数</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><?php echo e($c['name']); ?></td>
                    <td><code><?php echo e($c['slug']); ?></code></td>
                    <td><?php echo e($c['description'] ?? ''); ?></td>
                    <td><?php echo $c['post_count']; ?></td>
                    <td class="actions">
                        <div class="dropdown">
                            <button type="button" class="icon-btn dots-btn" onclick="wp_toggle_dropdown(this)" title="更多操作">
                                <svg viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M12 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 2a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm0 6a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>
                            </button>
                            <div class="dropdown-menu">
                                <a href="<?php echo url('admin/index.php?page=categories&edit=' . $c['id']); ?>" class="dropdown-item">编辑</a>
                                <form method="post" action="">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
                                    <button type="submit" class="dropdown-item danger" onclick="return wp_confirm('删除分类后，其下文章将归为未分类。确定删除？')">删除</button>
                                </form>
                            </div>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div class="empty"><p>还没有分类。</p></div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
