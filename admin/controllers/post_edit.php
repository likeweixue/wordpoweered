<?php
/**
 * 文章编辑 / 新增（富文本 + Markdown 双编辑器）
 */

declare(strict_types=1);

use App\Models\Post;
use App\Models\Category;
use App\Models\Tag;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Upload;

$pageTitle = '写文章';

$id = (int)($_GET['id'] ?? 0);
$post = $id > 0 ? Post::find($id) : null;

// 非管理员不能编辑他人文章
if ($post !== null && !Auth::isAdmin() && (int)$post['author_id'] !== Auth::id()) {
    flash('error', '无权编辑该文章。');
    redirect('admin/index.php?page=posts');
}

$categories = Category::all();
$allTags = Tag::all();
$selectedTags = $post ? array_column(Post::tags($post['id']), 'id') : [];

// 处理保存
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
        redirect('admin/index.php?page=posts');
    }

    $title = trim($_POST['title'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $content = $_POST['content'] ?? '';
    $excerpt = trim($_POST['excerpt'] ?? '');
    $status = $_POST['status'] ?? 'draft';
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $commentStatus = $_POST['comment_status'] ?? 'open';
    $tagIds = array_map('intval', $_POST['tag_ids'] ?? []);

    if ($title === '') {
        flash('error', '标题不能为空。');
        redirect('admin/index.php?page=post_edit' . ($id ? '&id=' . $id : ''));
    }

    // 自动生成 slug
    if ($slug === '') {
        $slug = preg_replace('/[^a-zA-Z0-9\x{4e00}-\x{9fa5}-]+/u', '-', $title);
        $slug = trim($slug, '-');
        $slug = $slug ?: 'post-' . time();
    } else {
        $slug = preg_replace('/[^a-zA-Z0-9\x{4e00}-\x{9fa5}-]+/u', '-', $slug);
        $slug = trim($slug, '-');
    }

    // 处理封面上传
    $cover = $post['cover'] ?? '';
    if (!empty($_FILES['cover']) && $_FILES['cover']['error'] === UPLOAD_ERR_OK) {
        $up = Upload::file($_FILES['cover'], 'covers');
        if ($up['success']) {
            $cover = $up['path'];
        } else {
            flash('error', $up['error']);
        }
    }

    $data = [
        'title' => $title,
        'slug' => $slug,
        'content' => $content,
        'excerpt' => $excerpt,
        'status' => $status,
        'category_id' => $categoryId > 0 ? $categoryId : null,
        'comment_status' => $commentStatus,
        'cover' => $cover,
    ];

    if ($post) {
        Post::update($post['id'], $data);
        Post::syncTags($post['id'], $tagIds);
        flash('success', '文章已更新。');
    } else {
        $data['author_id'] = Auth::id();
        $newId = Post::create($data);
        Post::syncTags($newId, $tagIds);
        flash('success', '文章已保存。');
        redirect('admin/index.php?page=post_edit&id=' . $newId);
    }
    redirect('admin/index.php?page=post_edit&id=' . ($post['id'] ?? $newId));
}

ob_start();
?>
<div class="card">
    <div class="card-header">
        <span class="card-title"><?php echo $post ? '编辑文章' : '写新文章'; ?></span>
        <a href="<?php echo url('admin/index.php?page=posts'); ?>" class="btn btn-sm btn-secondary">← 返回列表</a>
    </div>

    <form method="post" action="" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" value="<?php echo $id; ?>">

        <div class="form-group">
            <label>标题 *</label>
            <input type="text" name="title" value="<?php echo e($post['title'] ?? ''); ?>" required placeholder="输入文章标题">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>别名 (slug)</label>
                <input type="text" name="slug" value="<?php echo e($post['slug'] ?? ''); ?>" placeholder="留空自动生成">
            </div>
            <div class="form-group">
                <label>分类</label>
                <select name="category_id">
                    <option value="0">未分类</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php echo ($post['category_id'] ?? 0) == $c['id'] ? 'selected' : ''; ?>><?php echo e($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label>标签</label>
            <div style="display:flex; flex-wrap:wrap; gap:8px;">
                <?php foreach ($allTags as $t): ?>
                    <label class="checkbox" style="padding:5px 10px; border:1px solid #e5e5e5; border-radius:20px; cursor:pointer;">
                        <input type="checkbox" name="tag_ids[]" value="<?php echo $t['id']; ?>" <?php echo in_array($t['id'], $selectedTags) ? 'checked' : ''; ?>>
                        <?php echo e($t['name']); ?>
                    </label>
                <?php endforeach; ?>
                <?php if (!$allTags): ?><span style="color:#999;">暂无标签，可先去「标签」添加</span><?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label>内容</label>
            <div class="editor-tabs">
                <button type="button" class="editor-tab active" data-mode="rich" onclick="wp_switch_editor('rich')">富文本</button>
                <button type="button" class="editor-tab" data-mode="markdown" onclick="wp_switch_editor('markdown')">Markdown</button>
            </div>

            <div class="editor-pane active" data-mode="rich">
                <div class="toolbar">
                    <button type="button" onclick="wp_exec('bold')" title="加粗"><strong>B</strong></button>
                    <button type="button" onclick="wp_exec('italic')" title="斜体"><em>I</em></button>
                    <button type="button" onclick="wp_exec('underline')" title="下划线"><u>U</u></button>
                    <button type="button" onclick="wp_exec('strikeThrough')" title="删除线"><s>S</s></button>
                    <button type="button" onclick="wp_exec('insertUnorderedList')" title="无序列表">• 列表</button>
                    <button type="button" onclick="wp_exec('insertOrderedList')" title="有序列表">1. 列表</button>
                    <button type="button" onclick="wp_exec('formatBlock','<blockquote>')" title="引用">引用</button>
                    <button type="button" onclick="wp_exec('formatBlock','<h2>')" title="标题">H2</button>
                    <button type="button" onclick="wp_exec('formatBlock','<h3>')" title="小标题">H3</button>
                    <button type="button" onclick="var u=prompt('链接地址:'); if(u) wp_exec('createLink', u)" title="链接">链接</button>
                    <button type="button" onclick="var u=prompt('图片地址:'); if(u) wp_exec('insertImage', u)" title="图片">图片</button>
                    <button type="button" onclick="wp_exec('insertHorizontalRule')" title="分隔线">—</button>
                    <button type="button" onclick="wp_exec('removeFormat')" title="清除格式">清除格式</button>
                    <button type="button" onclick="wp_exec('undo')" title="撤销">撤销</button>
                    <button type="button" onclick="wp_exec('redo')" title="重做">重做</button>
                </div>
                <div id="rich-editor" class="rich-editor" contenteditable="true"><?php echo $post['content'] ?? ''; ?></div>
            </div>

            <div class="editor-pane" data-mode="markdown">
                <textarea id="markdown-editor" class="markdown-editor" name="content" placeholder="使用 Markdown 语法编写..."><?php echo e($post['content'] ?? ''); ?></textarea>
                <div class="hint">切换回富文本时，将按 Markdown 源文本同步。</div>
            </div>
        </div>

        <div class="form-group">
            <label>摘要（可选）</label>
            <textarea name="excerpt" rows="3" placeholder="文章摘要，留空则自动截取"><?php echo e($post['excerpt'] ?? ''); ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>封面图</label>
                <input type="file" name="cover" accept="image/*">
                <?php if (!empty($post['cover'])): ?>
                    <div class="hint" style="margin-top:8px;">
                        <img src="<?php echo url($post['cover']); ?>" style="max-width:160px; border-radius:6px; border:1px solid #e5e5e5;">
                    </div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label>状态</label>
                <select name="status">
                    <option value="draft" <?php echo ($post['status'] ?? '') === 'draft' ? 'selected' : ''; ?>>草稿</option>
                    <option value="published" <?php echo ($post['status'] ?? '') === 'published' ? 'selected' : ''; ?>>发布</option>
                </select>
            </div>
            <div class="form-group">
                <label>评论</label>
                <select name="comment_status">
                    <option value="open" <?php echo ($post['comment_status'] ?? 'open') === 'open' ? 'selected' : ''; ?>>允许评论</option>
                    <option value="closed" <?php echo ($post['comment_status'] ?? '') === 'closed' ? 'selected' : ''; ?>>关闭评论</option>
                </select>
            </div>
        </div>

        <div style="display:flex; gap:10px;">
            <button type="submit" class="btn btn-primary" name="publish" value="1">保存</button>
            <a href="<?php echo url('admin/index.php?page=posts'); ?>" class="btn btn-secondary">取消</a>
        </div>
    </form>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
