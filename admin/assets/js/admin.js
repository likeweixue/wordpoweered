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
