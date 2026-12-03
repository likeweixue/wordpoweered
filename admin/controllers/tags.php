<?php
/**
 * 标签管理
 */

declare(strict_types=1);

use App\Models\Tag;
use App\Core\Csrf;

$pageTitle = '标签';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'create') {
            $name = trim($_POST['name'] ?? '');
            $slug = trim($_POST['slug'] ?? '') ?: preg_replace('/[^a-zA-Z0-9\x{4e00}-\x{9fa5}-]+/u', '-', $name);
            if ($name) {
                Tag::create(['name' => $name, 'slug' => trim($slug, '-') ?: 'tag-' . time()]);
                flash('success', '标签已添加。');
            }
        } elseif ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            Tag::update($id, ['name' => trim($_POST['name'] ?? ''), 'slug' => trim($_POST['slug'] ?? '')]);
            flash('success', '标签已更新。');
        } elseif ($action === 'delete') {
            Tag::delete((int)($_POST['id'] ?? 0));
            flash('success', '标签已删除。');
        }
    }
    redirect('admin/index.php?page=tags');
}

$tags = Tag::all();
$editing = isset($_GET['edit']) ? Tag::find((int)$_GET['edit']) : null;

// 顶栏主操作按钮
$topbarAction = '<button type="button" class="btn btn-sm btn-primary" onclick="wp_toggle_add_tag()">+ 新建标签</button>';

ob_start();
?>
<div class="card" id="add-tag-card" style="<?php echo $editing ? '' : 'display:none;'; ?>">
    <div class="card-header">
        <span class="card-title"><?php echo $editing ? '编辑标签' : '新建标签'; ?></span>
        <button type="button" class="btn btn-sm btn-secondary" onclick="wp_toggle_add_tag()">收起</button>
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
        <div class="form-group">
            <button type="submit" class="btn btn-primary"><?php echo $editing ? '保存' : '添加'; ?></button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">全部标签</span></div>
    <?php if ($tags): ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>名称</th><th>别名</th><th>文章数</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($tags as $t): ?>
                <tr>
                    <td><span class="badge badge-orange"># <?php echo e($t['name']); ?></span> <a href="<?php echo url('tag/' . rawurlencode($t['slug'])); ?>" target="_blank" class="go-front" title="打开前台标签"><svg viewBox="0 0 24 24" width="13" height="13"><path fill="currentColor" d="M14 3h7v7h-2V6.41l-9.29 9.3-1.42-1.42 9.3-9.29H14V3zM5 5h6v2H7v10h10v-4h2v6H5V5z"/></svg></a></td>
                    <td><code><?php echo e($t['slug']); ?></code></td>
                    <td><?php echo $t['post_count']; ?></td>
                    <td class="actions">
                        <div class="dropdown">
                            <button type="button" class="icon-btn dots-btn" onclick="wp_toggle_dropdown(this)" title="更多操作">
                                <svg viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M12 8a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm0 2a2 2 0 1 0 0 4 2 2 0 0 0 0-4zm0 6a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>
                            </button>
                            <div class="dropdown-menu">
                                <a href="<?php echo url('admin/index.php?page=tags&edit=' . $t['id']); ?>" class="dropdown-item">编辑</a>
                                <form method="post" action="">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                                    <button type="submit" class="dropdown-item danger" onclick="return wp_confirm('确定删除这个标签吗？')">删除</button>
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
        <div class="empty"><p>还没有标签。</p></div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
