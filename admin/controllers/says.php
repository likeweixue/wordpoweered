<?php
/**
 * 说说管理
 */

declare(strict_types=1);

use App\Models\Say;
use App\Core\Auth;
use App\Core\Csrf;

$pageTitle = '说说';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'create') {
            $content = trim($_POST['content'] ?? '');
            if ($content !== '') {
                Say::create(['content' => $content, 'author_id' => Auth::id()]);
                flash('success', '说说已发布。');
            }
        } elseif ($action === 'delete' && !empty($_POST['id'])) {
            Say::delete((int)$_POST['id']);
            flash('success', '说说已删除。');
        }
    }
    redirect('admin/index.php?page=says');
}

$pageNum = max(1, (int)($_GET['p'] ?? 1));
$result = Say::paginate($pageNum, 20);
$says = $result['items'];
$total = $result['total'];
$totalPages = max(1, (int)ceil($total / 20));

ob_start();
?>
<div class="card">
    <div class="card-header"><span class="card-title">发布说说</span></div>
    <form method="post" action="">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="create">
        <div class="form-group">
            <textarea name="content" rows="3" placeholder="分享新鲜事..." required></textarea>
        </div>
        <button type="submit" class="btn btn-primary">发布</button>
    </form>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">全部说说（<?php echo $total; ?>）</span></div>
    <?php if ($says): ?>
    <div class="say-list">
        <?php foreach ($says as $s): ?>
            <div class="say-item">
                <div class="say-content"><?php echo nl2br(e($s['content'])); ?></div>
                <div class="say-meta">
                    <span><?php echo e($s['author_name'] ?? '匿名'); ?></span>
                    <span><?php echo e($s['created_at']); ?></span>
                    <form method="post" action="" style="display:inline;" onsubmit="return wp_confirm('确定删除这条说说吗？')">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                        <button type="submit" class="btn btn-sm btn-danger">删除</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i === $pageNum): ?>
                <span class="current"><?php echo $i; ?></span>
            <?php else: ?>
                <a href="<?php echo url('admin/index.php?page=says&p=' . $i); ?>"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
    <?php else: ?>
        <div class="empty"><p>还没有说说。</p></div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
