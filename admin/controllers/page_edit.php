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
<div class="post-editor-layout">
    <form method="post" action="" id="post-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" value="<?php echo $id; ?>">
        <input type="hidden" name="content" id="post-content">
        <input type="hidden" name="slug" id="post-slug" value="<?php echo e($page['slug'] ?? ''); ?>">
        <input type="hidden" name="status" id="post-status" value="<?php echo e($page['status'] ?? 'published'); ?>">

        <div class="editor-body-wrap">
            <div class="toolbar">
                <button type="button" onclick="wp_exec('bold')" title="加粗"><strong>B</strong></button>
                <button type="button" onclick="wp_exec('italic')" title="斜体"><em>I</em></button>
                <button type="button" onclick="wp_exec('underline')" title="下划线"><u>U</u></button>
                <button type="button" onclick="wp_exec('strikeThrough')" title="删除线"><s>S</s></button>
                <button type="button" onclick="wp_exec('insertUnorderedList')" title="无序列表">• 列表</button>
                <button type="button" onclick="wp_exec('insertOrderedList')" title="有序列表">1. 列表</button>
                <button type="button" onclick="wp_open_code_panel()" title="代码块">&lt;/&gt;</button>
                <button type="button" onclick="wp_insert_collapse()" title="折叠">折叠</button>
                <button type="button" onclick="wp_exec('formatBlock','<blockquote>')" title="引用">引用</button>
                <button type="button" class="heading-toggle" onclick="wp_toggle_heading_panel()" title="标题">标题</button>
                <button type="button" onclick="wp_open_link_panel()" title="链接">链接</button>
                <button type="button" onclick="wp_open_image_panel()" title="图片">图片</button>
                <button type="button" onclick="wp_exec('insertHorizontalRule')" title="分隔线">—</button>
                <button type="button" onclick="wp_exec('removeFormat')" title="清除格式">清除格式</button>
                <button type="button" onclick="wp_exec('undo')" title="撤销">撤销</button>
                <button type="button" onclick="wp_exec('redo')" title="重做">重做</button>

                <span class="toolbar-spacer"></span>

                <button type="button" class="preview-toggle" id="preview-toggle" onclick="wp_toggle_preview()" title="实时预览">
                    <svg viewBox="0 0 24 24" width="16" height="16"><path fill="currentColor" d="M12 4C6 4 1.5 8 1.5 12S6 20 12 20s10.5-4 10.5-8S18 4 12 4zm0 13a5 5 0 1 1 0-10 5 5 0 0 1 0 10zm0-8a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></svg>
                </button>
                <button type="button" class="editor-tab active" data-mode="rich" onclick="wp_switch_editor('rich')">富文本</button>
                <button type="button" class="editor-tab" data-mode="markdown" onclick="wp_switch_editor('markdown')">Markdown</button>
                <button type="button" class="editor-tab" data-mode="bbcode" onclick="wp_switch_editor('bbcode')">BBCode</button>
                <button type="button" class="editor-tab" data-mode="yitext" onclick="wp_switch_editor('yitext')">易文本</button>
            </div>

            <div class="heading-panel" id="heading-panel" style="display:none;">
                <?php for ($hi = 1; $hi <= 10; $hi++): ?>
                    <button type="button" class="heading-item h<?php echo $hi; ?>" onclick="wp_set_heading(<?php echo $hi; ?>)">H<?php echo $hi; ?></button>
                <?php endfor; ?>
            </div>

            <div class="editor-title-wrap">
                <input type="text" name="title" id="post-title-input" class="editor-title-input"
                       value="<?php echo e($page['title'] ?? ''); ?>"
                       placeholder="输入页面标题..." required autofocus>
            </div>

            <div class="editor-pane active" data-mode="rich">
                <div id="rich-editor" class="rich-editor" contenteditable="true" data-placeholder="开始写作..."><?php echo $page['content'] ?? ''; ?></div>
            </div>

            <div class="editor-pane" data-mode="source">
                <div class="source-split" id="source-split">
                    <textarea id="source-editor" class="source-editor" placeholder="开始写作..."><?php echo e($page['content'] ?? ''); ?></textarea>
                    <div class="source-preview" id="source-preview"></div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- 链接/图片地址内置面板 -->
<div class="modal-overlay" id="url-panel" style="display:none;">
    <div class="modal" style="width:440px;">
        <div class="modal-header">
            <span class="card-title" id="url-panel-title">插入链接</span>
            <button type="button" class="modal-close" onclick="wp_close_url_panel()">×</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label id="url-panel-label">链接地址</label>
                <input type="text" id="url-panel-input" placeholder="https://..." onkeydown="if(event.key==='Enter'){event.preventDefault();wp_confirm_url_panel();}">
            </div>
            <div class="form-group" id="url-panel-text-group" style="display:none;">
                <label>显示文字（可选）</label>
                <input type="text" id="url-panel-text" placeholder="链接文字">
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="wp_close_url_panel()">取消</button>
            <button type="button" class="btn btn-primary" onclick="wp_confirm_url_panel()">确定</button>
        </div>
    </div>
</div>

<!-- 代码块面板 -->
<div class="modal-overlay" id="code-panel" style="display:none;">
    <div class="modal" style="width:520px;">
        <div class="modal-header">
            <span class="card-title">插入代码块</span>
            <button type="button" class="modal-close" onclick="wp_close_code_panel()">×</button>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label>语言（可选）</label>
                <input type="text" id="code-lang-input" placeholder="例如：php / js / python">
            </div>
            <div class="form-group">
                <label>代码内容</label>
                <textarea id="code-content-input" rows="8" placeholder="粘贴代码..." style="font-family:monospace;"></textarea>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="wp_close_code_panel()">取消</button>
            <button type="button" class="btn btn-primary" onclick="wp_confirm_code_panel()">插入</button>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();

$topbarAction = '<a href="' . url('admin/index.php?page=pages') . '" class="btn btn-sm btn-secondary">返回</a>'
    . '<button type="button" class="btn btn-sm btn-primary" onclick="wp_sync_content(); document.getElementById(\'post-form\').submit();">保存</button>';

admin_render_content($content);
