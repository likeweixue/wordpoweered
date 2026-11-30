/**
 * Wordpowered 后台脚本
 */

// 富文本编辑器工具栏
function wp_exec(cmd, value) {
    document.execCommand(cmd, false, value || null);
}

// 编辑器切换
function wp_switch_editor(mode) {
    document.querySelectorAll('.editor-tab').forEach(function (t) {
        t.classList.toggle('active', t.dataset.mode === mode);
    });
    document.querySelectorAll('.editor-pane').forEach(function (p) {
        p.classList.toggle('active', p.dataset.mode === mode);
    });
}

// 富文本 -> markdown 同步（切换时）
function wp_sync_rich_to_md() {
    var rich = document.getElementById('rich-editor');
    var md = document.getElementById('markdown-editor');
    if (rich && md) {
        md.value = rich.innerHTML;
    }
}
function wp_sync_md_to_rich() {
    var rich = document.getElementById('rich-editor');
    var md = document.getElementById('markdown-editor');
    if (rich && md) {
        rich.innerHTML = md.value;
    }
}

// 确认删除
function wp_confirm(msg) {
    return confirm(msg || '确定要删除吗？此操作不可撤销。');
}

// 插入图片到富文本编辑器
function wp_insert_image(url) {
    var rich = document.getElementById('rich-editor');
    if (rich) {
        rich.focus();
        document.execCommand('insertImage', false, url);
    }
}

// 点击媒体库项复制链接
function wp_copy_url(url, name) {
    var input = document.createElement('textarea');
    input.value = url;
    document.body.appendChild(input);
    input.select();
    document.execCommand('copy');
    document.body.removeChild(input);
    alert('已复制「' + name + '」的链接：\n' + url);
}

// 全选复选框
document.addEventListener('change', function (e) {
    if (e.target && e.target.id === 'select-all') {
        document.querySelectorAll('.row-checkbox').forEach(function (cb) {
            cb.checked = e.target.checked;
        });
    }
});

// 顶栏"新建"按钮：切换添加表单的显示
function wp_toggle_card(id) {
    var el = document.getElementById(id);
    if (el) {
        var hidden = el.style.display === 'none';
        el.style.display = hidden ? '' : 'none';
        if (hidden) {
            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            var firstInput = el.querySelector('input, select, textarea');
            if (firstInput) firstInput.focus();
        }
    }
}
function wp_toggle_add_category() { wp_toggle_card('add-category-card'); }
function wp_toggle_add_tag() { wp_toggle_card('add-tag-card'); }
function wp_toggle_add_user() { wp_toggle_card('add-user-card'); }

// ===== 文章编辑页 =====
// 同步当前编辑器内容到 hidden 字段
function wp_sync_content() {
    var rich = document.getElementById('rich-editor');
    var md = document.getElementById('markdown-editor');
    var hidden = document.getElementById('post-content');
    if (!hidden) return;
    // 判断当前激活的编辑器
    var activeRich = document.querySelector('.editor-pane[data-mode="rich"].active');
    if (activeRich && rich) {
        hidden.value = rich.innerHTML;
    } else if (md) {
        hidden.value = md.value;
    }
}

// 打开发布设置弹窗
function wp_open_publish() {
    var modal = document.getElementById('publish-modal');
    if (!modal) return;
    // 回填当前值
    var category = document.getElementById('post-category');
    var sel = document.getElementById('publish-category');
    if (category && sel) sel.value = category.value;

    var excerpt = document.getElementById('post-excerpt');
    var exText = document.getElementById('publish-excerpt');
    if (excerpt && exText) exText.value = excerpt.value;

    var cs = document.getElementById('post-comment-status');
    var csSel = document.getElementById('publish-comment-status');
    if (cs && csSel) csSel.value = cs.value;

    modal.style.display = 'flex';
}

function wp_close_publish() {
    var modal = document.getElementById('publish-modal');
    if (modal) modal.style.display = 'none';
}

// 保存草稿
function wp_save_draft() {
    wp_sync_content();
    var status = document.getElementById('post-status');
    if (status) status.value = 'draft';
    document.getElementById('post-form').submit();
}

// 确认发布
function wp_do_publish() {
    wp_sync_content();
    var status = document.getElementById('post-status');
    if (status) status.value = 'published';

    // 分类
    var sel = document.getElementById('publish-category');
    var cat = document.getElementById('post-category');
    if (sel && cat) cat.value = sel.value;

    // 摘要
    var exText = document.getElementById('publish-excerpt');
    var excerpt = document.getElementById('post-excerpt');
    if (exText && excerpt) excerpt.value = exText.value;

    // 评论状态
    var csSel = document.getElementById('publish-comment-status');
    var cs = document.getElementById('post-comment-status');
    if (csSel && cs) cs.value = csSel.value;

    // 标签：重建 hidden
    var container = document.getElementById('post-tags-container');
    if (container) {
        container.innerHTML = '';
        document.querySelectorAll('#publish-tags input[type=checkbox]:checked').forEach(function (cb) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'tag_ids[]';
            input.value = cb.value;
            container.appendChild(input);
        });
    }

    document.getElementById('post-form').submit();
}

// 封面文件选择预览
document.addEventListener('change', function (e) {
    if (e.target && e.target.id === 'cover-file-input') {
        var file = e.target.files[0];
        var nameEl = document.getElementById('cover-file-name');
        var preview = document.getElementById('publish-cover-preview');
        if (file) {
            if (nameEl) nameEl.textContent = file.name;
            if (preview) {
                var reader = new FileReader();
                reader.onload = function (ev) {
                    preview.src = ev.target.result;
                    preview.style.display = '';
                };
                reader.readAsDataURL(file);
            }
        }
    }
});

// 点击弹窗遮罩关闭
document.addEventListener('click', function (e) {
    if (e.target && e.target.classList.contains('modal-overlay')) {
        e.target.style.display = 'none';
    }
});
