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
$isNew = $post === null;
?>
<div class="post-editor-full">
    <form method="post" action="" enctype="multipart/form-data" id="post-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <input type="hidden" name="status" id="post-status" value="<?php echo e($post['status'] ?? 'draft'); ?>">
        <input type="hidden" name="content" id="post-content">
        <input type="hidden" name="slug" id="post-slug" value="<?php echo e($post['slug'] ?? ''); ?>">
        <input type="hidden" name="excerpt" id="post-excerpt" value="<?php echo e($post['excerpt'] ?? ''); ?>">
        <input type="hidden" name="category_id" id="post-category" value="<?php echo e($post['category_id'] ?? 0); ?>">
        <input type="hidden" name="comment_status" id="post-comment-status" value="<?php echo e($post['comment_status'] ?? 'open'); ?>">
        <input type="hidden" name="cover" id="post-cover" value="<?php echo e($post['cover'] ?? ''); ?>">
        <input type="file" name="cover" id="cover-file-input" accept="image/*" style="display:none;">
        <div id="post-tags-container">
            <?php foreach ($selectedTags as $tid): ?>
                <input type="hidden" name="tag_ids[]" value="<?php echo $tid; ?>">
            <?php endforeach; ?>
        </div>

        <!-- 标题 -->
        <div class="editor-title-wrap">
            <input type="text" name="title" id="post-title-input" class="editor-title-input"
                   value="<?php echo e($post['title'] ?? ''); ?>"
                   placeholder="输入文章标题..." required autofocus>
        </div>

        <!-- 正文编辑器 -->
        <div class="editor-body-wrap">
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
                <div id="rich-editor" class="rich-editor" contenteditable="true" data-placeholder="开始写作..."><?php echo $post['content'] ?? ''; ?></div>
            </div>

            <div class="editor-pane" data-mode="markdown">
                <textarea id="markdown-editor" class="markdown-editor" placeholder="开始写作..."><?php echo e($post['content'] ?? ''); ?></textarea>
            </div>
        </div>
    </form>
</div>

<!-- 发布设置弹窗 -->
<div class="modal-overlay" id="publish-modal" style="display:none;">
    <div class="modal">
        <div class="modal-header">
            <span class="card-title">发布设置</span>
            <button type="button" class="modal-close" onclick="wp_close_publish()">×</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label>分类</label>
                <select id="publish-category">
                    <option value="0">未分类</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo $c['id']; ?>"><?php echo e($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>标签</label>
                <div class="tag-select" id="publish-tags">
                    <?php if ($allTags): ?>
                        <?php foreach ($allTags as $t): ?>
                            <label class="checkbox tag-pill">
                                <input type="checkbox" value="<?php echo $t['id']; ?>" <?php echo in_array($t['id'], $selectedTags) ? 'checked' : ''; ?>>
                                <?php echo e($t['name']); ?>
                            </label>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span style="color:#999;">暂无标签，可先去「标签」添加</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-group">
                <label>摘要（可选）</label>
                <textarea id="publish-excerpt" rows="3" placeholder="文章摘要，留空则自动截取"></textarea>
            </div>
            <div class="form-group">
                <label>封面图</label>
                <label for="cover-file-input" class="btn btn-sm btn-secondary" style="cursor:pointer;">选择封面图片</label>
                <span class="hint" id="cover-file-name" style="margin-left:8px;"></span>
                <?php if (!empty($post['cover'])): ?>
                    <div class="hint" style="margin-top:8px;">
                        <img src="<?php echo url($post['cover']); ?>" id="publish-cover-preview" style="max-width:160px; border-radius:6px; border:1px solid #e5e5e5;">
                    </div>
                <?php else: ?>
                    <div class="hint" style="margin-top:8px;"><img id="publish-cover-preview" style="display:none; max-width:160px; border-radius:6px; border:1px solid #e5e5e5;"></div>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label>评论</label>
                <select id="publish-comment-status">
                    <option value="open">允许评论</option>
                    <option value="closed">关闭评论</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="wp_close_publish()">取消</button>
            <button type="button" class="btn btn-primary" onclick="wp_do_publish()">发布</button>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();

// 顶栏按钮：保存草稿 + 发布（编辑页铺满，不放 card 内）
$topbarAction = '<a href="' . url('admin/index.php?page=posts') . '" class="btn btn-sm btn-secondary">返回</a>'
    . '<button type="button" class="btn btn-sm btn-secondary" onclick="wp_save_draft()">保存草稿</button>'
    . '<button type="button" class="btn btn-sm btn-primary" onclick="wp_open_publish()">发布</button>';

admin_render_content($content);
