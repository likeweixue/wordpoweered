<?php
/**
 * 附件（媒体库）管理
 */

declare(strict_types=1);

use App\Models\Attachment;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Upload;

$pageTitle = '附件';

// 上传
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $up = Upload::file($_FILES['file']);
        if ($up['success']) {
            Attachment::create([
                'filename' => $_FILES['file']['name'],
                'path' => $up['path'],
                'mime' => $_FILES['file']['type'] ?? '',
                'size' => $_FILES['file']['size'] ?? 0,
                'user_id' => Auth::id(),
            ]);
            flash('success', '文件上传成功。');
        } else {
            flash('error', $up['error']);
        }
    }
    redirect('admin/index.php?page=media');
}

// 删除
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $att = Attachment::delete((int)($_POST['id'] ?? 0));
        if ($att) {
            $filePath = WP_PUBLIC . '/' . $att['path'];
            if (is_file($filePath)) {
                @unlink($filePath);
            }
            flash('success', '附件已删除。');
        }
    }
    redirect('admin/index.php?page=media');
}

$pageNum = max(1, (int)($_GET['p'] ?? 1));
$result = Attachment::paginate($pageNum, 24);
$attachments = $result['items'];
$total = $result['total'];
$totalPages = max(1, (int)ceil($total / 24));

// 判断是否为图片
function is_image(string $path): bool
{
    return (bool)preg_match('/\.(jpg|jpeg|png|gif|webp|svg|bmp|ico)$/i', $path);
}

ob_start();
?>
<div class="card">
    <div class="card-header">
        <span class="card-title">上传文件</span>
    </div>
    <form method="post" action="" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <div style="display:flex; gap:12px; align-items:flex-end;">
            <div class="form-group" style="flex:1; margin-bottom:0;">
                <input type="file" name="file" required>
            </div>
            <button type="submit" class="btn btn-primary">上传</button>
        </div>
        <div class="hint">支持图片、文档、压缩包、音视频，单文件最大 50MB。</div>
    </form>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">媒体库（<?php echo $total; ?>）</span></div>
    <?php if ($attachments): ?>
    <div class="media-grid">
        <?php foreach ($attachments as $att): ?>
            <div class="media-item" onclick="wp_copy_url('<?php echo url($att['path']); ?>', '<?php echo e(addslashes($att['filename'])); ?>')">
                <div class="media-thumb">
                    <?php if (is_image($att['path'])): ?>
                        <img src="<?php echo url($att['path']); ?>" alt="<?php echo e($att['filename']); ?>">
                    <?php else: ?>
                        <span class="file-icon">📄</span>
                    <?php endif; ?>
                </div>
                <div class="media-name" title="<?php echo e($att['filename']); ?>"><?php echo e($att['filename']); ?></div>
                <div style="padding:0 10px 10px; font-size:11px; color:#aaa; display:flex; justify-content:space-between;">
                    <span><?php echo format_bytes((int)$att['size']); ?></span>
                    <span><?php echo e(date('Y-m-d', strtotime($att['created_at']))); ?></span>
                </div>
                <div style="padding:0 10px 10px;">
                    <form method="post" action="" onclick="event.stopPropagation();">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $att['id']; ?>">
                        <button type="submit" class="btn btn-sm btn-danger" style="width:100%;" onclick="return wp_confirm('确定删除这个附件吗？')">删除</button>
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
                <a href="<?php echo url('admin/index.php?page=media&p=' . $i); ?>"><?php echo $i; ?></a>
            <?php endif; ?>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

    <?php else: ?>
        <div class="empty"><p>还没有上传任何文件。</p></div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
