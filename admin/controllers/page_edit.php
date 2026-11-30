<?php
/**
 * 页面编辑 / 新建
 */

declare(strict_types=1);

use App\Models\Page;
use App\Core\Auth;
use App\Core\Csrf;

$pageTitle = '编辑页面';

$id = (int)($_GET['id'] ?? 0);
$page = $id > 0 ? Page::find($id) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '') ?: preg_replace('/[^a-zA-Z0-9\x{4e00}-\x{9fa5}-]+/u', '-', $title);
        $slug = trim($slug, '-') ?: 'page-' . time();
        $content = $_POST['content'] ?? '';
        $status = $_POST['status'] ?? 'published';

        $data = ['title' => $title, 'slug' => $slug, 'content' => $content, 'status' => $status];
        if ($page) {
            Page::update($page['id'], $data);
            flash('success', '页面已更新。');
            redirect('admin/index.php?page=page_edit&id=' . $page['id']);
        } else {
            $data['author_id'] = Auth::id();
            $newId = Page::create($data);
            flash('success', '页面已创建。');
            redirect('admin/index.php?page=page_edit&id=' . $newId);
        }
    }
    redirect('admin/index.php?page=pages');
}

ob_start();
?>
<div class="card">
    <div class="card-header">
        <span class="card-title"><?php echo $page ? '编辑页面' : '新建页面'; ?></span>
        <a href="<?php echo url('admin/index.php?page=pages'); ?>" class="btn btn-sm btn-secondary">← 返回列表</a>
    </div>

    <form method="post" action="">
        <?php echo csrf_field(); ?>
        <div class="form-group">
            <label>标题 *</label>
            <input type="text" name="title" value="<?php echo e($page['title'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label>别名 (slug)</label>
            <input type="text" name="slug" value="<?php echo e($page['slug'] ?? ''); ?>" placeholder="留空自动生成">
        </div>
        <div class="form-group">
            <label>内容</label>
            <div class="editor-tabs">
                <button type="button" class="editor-tab active" data-mode="rich" onclick="wp_switch_editor('rich')">富文本</button>
                <button type="button" class="editor-tab" data-mode="markdown" onclick="wp_switch_editor('markdown')">Markdown</button>
            </div>
            <div class="editor-pane active" data-mode="rich">
                <div class="toolbar">
                    <button type="button" onclick="wp_exec('bold')"><strong>B</strong></button>
                    <button type="button" onclick="wp_exec('italic')"><em>I</em></button>
                    <button type="button" onclick="wp_exec('underline')"><u>U</u></button>
                    <button type="button" onclick="wp_exec('insertUnorderedList')">• 列表</button>
                    <button type="button" onclick="wp_exec('insertOrderedList')">1. 列表</button>
                    <button type="button" onclick="wp_exec('formatBlock','<blockquote>')">引用</button>
                    <button type="button" onclick="wp_exec('formatBlock','<h2>')">H2</button>
                    <button type="button" onclick="var u=prompt('链接地址:'); if(u) wp_exec('createLink', u)">链接</button>
                    <button type="button" onclick="var u=prompt('图片地址:'); if(u) wp_exec('insertImage', u)">图片</button>
                    <button type="button" onclick="wp_exec('removeFormat')">清除格式</button>
                </div>
                <div id="rich-editor" class="rich-editor" contenteditable="true"><?php echo $page['content'] ?? ''; ?></div>
            </div>
            <div class="editor-pane" data-mode="markdown">
                <textarea id="markdown-editor" class="markdown-editor" name="content"><?php echo e($page['content'] ?? ''); ?></textarea>
            </div>
        </div>
        <div class="form-group">
            <label>状态</label>
            <select name="status">
                <option value="published" <?php echo ($page['status'] ?? 'published') === 'published' ? 'selected' : ''; ?>>发布</option>
                <option value="draft" <?php echo ($page['status'] ?? '') === 'draft' ? 'selected' : ''; ?>>草稿</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">保存</button>
        <a href="<?php echo url('admin/index.php?page=pages'); ?>" class="btn btn-secondary">取消</a>
    </form>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
