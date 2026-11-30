<?php
/**
 * 菜单管理
 */

declare(strict_types=1);

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Category;
use App\Models\Page;
use App\Core\Csrf;

$pageTitle = '菜单';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'add_menu') {
            $name = trim($_POST['name'] ?? '');
            if ($name) {
                $slug = 'menu-' . time();
                Menu::create(['name' => $name, 'slug' => $slug]);
                flash('success', '菜单已创建。');
            }
        } elseif ($action === 'delete_menu') {
            Menu::delete((int)($_POST['menu_id'] ?? 0));
            flash('success', '菜单已删除。');
        } elseif ($action === 'add_item') {
            $menuId = (int)($_POST['menu_id'] ?? 0);
            MenuItem::create([
                'menu_id' => $menuId,
                'parent_id' => (int)($_POST['parent_id'] ?? 0),
                'title' => trim($_POST['title'] ?? ''),
                'url' => trim($_POST['url'] ?? '#'),
                'type' => $_POST['type'] ?? 'custom',
                'target' => $_POST['target'] ?? '_self',
                'sort_order' => (int)($_POST['sort_order'] ?? 0),
            ]);
            flash('success', '菜单项已添加。');
        } elseif ($action === 'delete_item') {
            MenuItem::delete((int)($_POST['item_id'] ?? 0));
            flash('success', '菜单项已删除。');
        }
    }
    redirect('admin/index.php?page=menus&menu=' . ($_POST['menu_id'] ?? ''));
}

$menus = Menu::all();
$currentMenuId = isset($_GET['menu']) ? (int)$_GET['menu'] : ($menus[0]['id'] ?? 0);
$items = $currentMenuId ? Menu::items($currentMenuId) : [];
$categories = Category::all();
$pages = Page::all('published');

ob_start();
?>
<div class="card">
    <div class="card-header"><span class="card-title">菜单管理</span></div>

    <div style="display:flex; gap:12px; flex-wrap:wrap;">
        <?php foreach ($menus as $m): ?>
            <a href="<?php echo url('admin/index.php?page=menus&menu=' . $m['id']); ?>"
               class="btn btn-sm <?php echo $currentMenuId === (int)$m['id'] ? 'btn-primary' : 'btn-secondary'; ?>">
                <?php echo e($m['name']); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <hr style="border:none; border-top:1px solid #eee; margin:16px 0;">

    <div class="form-row" style="align-items:flex-end;">
        <form method="post" action="" class="form-row" style="flex:2;">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="add_menu">
            <div class="form-group" style="flex:1; margin-bottom:0;">
                <label>新建菜单名称</label>
                <input type="text" name="name" placeholder="例如：页脚菜单">
            </div>
            <button type="submit" class="btn btn-secondary">创建菜单</button>
        </form>
        <?php if ($currentMenuId): ?>
        <form method="post" action="" style="flex:1; text-align:right;">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="action" value="delete_menu">
            <input type="hidden" name="menu_id" value="<?php echo $currentMenuId; ?>">
            <button type="submit" class="btn btn-danger" onclick="return wp_confirm('删除菜单将同时删除其下所有菜单项，确定？')">删除当前菜单</button>
        </form>
        <?php endif; ?>
    </div>
</div>

<?php if ($currentMenuId): ?>
<div class="card">
    <div class="card-header"><span class="card-title">添加菜单项</span></div>
    <form method="post" action="">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="add_item">
        <input type="hidden" name="menu_id" value="<?php echo $currentMenuId; ?>">
        <div class="form-row">
            <div class="form-group">
                <label>标题</label>
                <input type="text" name="title" placeholder="菜单显示文字" required>
            </div>
            <div class="form-group">
                <label>链接类型</label>
                <select name="type" id="item-type" onchange="wp_menu_type_change()">
                    <option value="custom">自定义链接</option>
                    <option value="category">分类</option>
                    <option value="page">页面</option>
                </select>
            </div>
        </div>
        <div class="form-group" id="url-group">
            <label>链接地址</label>
            <input type="text" name="url" placeholder="https:// 或 /">
        </div>
        <div class="form-group" id="object-group" style="display:none;">
            <label>选择对象</label>
            <select name="object_id" id="object-select">
                <option value="">请选择</option>
            </select>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>父级菜单</label>
                <select name="parent_id">
                    <option value="0">（无，顶级）</option>
                    <?php foreach ($items as $it): ?>
                        <option value="<?php echo $it['id']; ?>"><?php echo e($it['title']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>打开方式</label>
                <select name="target">
                    <option value="_self">当前窗口</option>
                    <option value="_blank">新窗口</option>
                </select>
            </div>
            <div class="form-group">
                <label>排序</label>
                <input type="number" name="sort_order" value="0">
            </div>
        </div>
        <button type="submit" class="btn btn-primary">添加菜单项</button>
    </form>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">菜单结构</span></div>
    <?php if ($items): ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>标题</th><th>链接</th><th>类型</th><th>排序</th><th>操作</th></tr></thead>
            <tbody>
            <?php
            // 按层级展示
            $parentMap = [];
            foreach ($items as $it) {
                $parentMap[$it['id']] = $it;
            }
            foreach ($items as $it):
                $depth = 0;
                $pid = $it['parent_id'];
                while ($pid > 0 && isset($parentMap[$pid])) {
                    $depth++;
                    $pid = $parentMap[$pid]['parent_id'];
                }
            ?>
                <tr>
                    <td style="padding-left:<?php echo 14 + $depth * 24; ?>px;">
                        <?php if ($depth > 0): ?>└ <?php endif; ?><?php echo e($it['title']); ?>
                    </td>
                    <td><code><?php echo e($it['url']); ?></code></td>
                    <td><?php echo e($it['type']); ?></td>
                    <td><?php echo $it['sort_order']; ?></td>
                    <td class="actions">
                        <form method="post" action="" style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="delete_item">
                            <input type="hidden" name="menu_id" value="<?php echo $currentMenuId; ?>">
                            <input type="hidden" name="item_id" value="<?php echo $it['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger" onclick="return wp_confirm('删除该菜单项？')">删除</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div class="empty"><p>该菜单还没有菜单项。</p></div>
    <?php endif; ?>
</div>
<?php endif; ?>

<script>
// 分类与页面数据（供菜单选择）
var wp_menu_data = {
    category: <?php echo json_encode(array_map(fn($c) => ['id' => $c['id'], 'name' => $c['name'], 'url' => '/category/' . $c['slug']], $categories), JSON_UNESCAPED_UNICODE); ?>,
    page: <?php echo json_encode(array_map(fn($p) => ['id' => $p['id'], 'name' => $p['title'], 'url' => '/page/' . $p['slug']], $pages), JSON_UNESCAPED_UNICODE); ?>
};
function wp_menu_type_change() {
    var type = document.getElementById('item-type').value;
    var urlGroup = document.getElementById('url-group');
    var objGroup = document.getElementById('object-group');
    var select = document.getElementById('object-select');
    if (type === 'custom') {
        urlGroup.style.display = '';
        objGroup.style.display = 'none';
    } else {
        urlGroup.style.display = 'none';
        objGroup.style.display = '';
        var data = wp_menu_data[type] || [];
        select.innerHTML = '<option value="">请选择</option>';
        data.forEach(function (d) {
            var opt = document.createElement('option');
            opt.value = d.id;
            opt.textContent = d.name;
            opt.dataset.url = d.url;
            select.appendChild(opt);
        });
    }
}
document.addEventListener('DOMContentLoaded', function () {
    var select = document.getElementById('object-select');
    if (select) {
        select.addEventListener('change', function () {
            var opt = select.options[select.selectedIndex];
            var urlInput = document.querySelector('input[name="url"]');
            if (opt.dataset.url && urlInput) {
                urlInput.value = opt.dataset.url;
            }
        });
    }
});
</script>
<?php
$content = ob_get_clean();
admin_render_content($content);
