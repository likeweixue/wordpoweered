<?php
/**
 * 商店 - 促销（全场折扣 / 优惠券）
 */

declare(strict_types=1);

use App\Models\Setting;
use App\Models\StoreCoupon;
use App\Core\Csrf;

$pageTitle = '促销';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'save_global') {
            Setting::save([
                'store_global_discount_enabled' => !empty($_POST['store_global_discount_enabled']) ? '1' : '0',
                // 存「折扣力度」：10 表示 9 折（减 10%）
                'store_global_discount' => max(0, min(99, (float)($_POST['store_global_discount'] ?? 0))),
            ]);
            flash('success', '全场折扣已保存。');
        } elseif ($action === 'save_coupon') {
            $id = (int)($_POST['id'] ?? 0);
            $code = strtoupper(trim((string)($_POST['code'] ?? '')));
            if ($code === '') {
                flash('error', '请填写优惠券码。');
            } else {
                $data = [
                    'code'       => $code,
                    'type'       => ($_POST['type'] ?? 'fixed') === 'percent' ? 'percent' : 'fixed',
                    'value'      => (float)($_POST['value'] ?? 0),
                    'min_amount' => (float)($_POST['min_amount'] ?? 0),
                    'total'      => (int)($_POST['total'] ?? 0),
                    'status'     => !empty($_POST['status']) ? 1 : 0,
                    'expires_at' => trim((string)($_POST['expires_at'] ?? '')) ?: null,
                ];
                if ($id > 0) {
                    StoreCoupon::update($id, $data);
                    flash('success', '优惠券已更新。');
                } else {
                    StoreCoupon::create($data);
                    flash('success', '优惠券已创建。');
                }
            }
        } elseif ($action === 'delete_coupon') {
            StoreCoupon::delete((int)($_POST['id'] ?? 0));
            flash('success', '优惠券已删除。');
        }
    }
    redirect('admin/index.php?page=promotions&tab=' . (($_POST['tab'] ?? 'discount') === 'coupon' ? 'coupon' : 'discount'));
}

$tab = ($_GET['tab'] ?? 'discount') === 'coupon' ? 'coupon' : 'discount';

$coupons = StoreCoupon::all();
$editing = null;
if (!empty($_GET['id'])) {
    $editing = StoreCoupon::find((int)$_GET['id']);
    $tab = 'coupon';
}

ob_start();
?>
<div class="card">
    <div class="card-header">
        <div class="header-actions">
            <a href="<?php echo url('admin/index.php?page=promotions&tab=discount'); ?>" class="btn btn-sm <?php echo $tab === 'discount' ? 'btn-primary' : 'btn-secondary'; ?>">全场折扣</a>
            <a href="<?php echo url('admin/index.php?page=promotions&tab=coupon'); ?>" class="btn btn-sm <?php echo $tab === 'coupon' ? 'btn-primary' : 'btn-secondary'; ?>">优惠券</a>
        </div>
    </div>

    <?php if ($tab === 'discount'): ?>
    <form method="post" action="" style="max-width:520px;">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="save_global">
        <input type="hidden" name="tab" value="discount">
        <div class="form-group">
            <label class="switch-field">
                <span class="switch-field-label">开启全场折扣</span>
                <span class="switch">
                    <input type="checkbox" name="store_global_discount_enabled" value="1" <?php echo setting('store_global_discount_enabled', '0') === '1' ? 'checked' : ''; ?>>
                    <span class="switch-track"></span>
                </span>
            </label>
        </div>
        <div class="form-group">
            <label>折扣力度（%）</label>
            <input type="number" step="0.1" min="0" max="99" name="store_global_discount" value="<?php echo e((string)setting('store_global_discount', '0')); ?>" style="max-width:200px;">
            <div class="hint">例如填 10 表示全场 9 折（优惠 10%），填 20 表示 8 折。</div>
        </div>
        <button type="submit" class="btn btn-primary">保存折扣</button>
    </form>

    <?php else: ?>
    <form method="post" action="" class="inline-form">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="save_coupon">
        <input type="hidden" name="tab" value="coupon">
        <input type="hidden" name="id" value="<?php echo (int)($editing['id'] ?? 0); ?>">
        <input type="text" name="code" placeholder="券码，如 SAVE10" value="<?php echo e($editing['code'] ?? ''); ?>" required>
        <select name="type">
            <option value="fixed" <?php echo ($editing['type'] ?? '') === 'fixed' ? 'selected' : ''; ?>>满减（元）</option>
            <option value="percent" <?php echo ($editing['type'] ?? '') === 'percent' ? 'selected' : ''; ?>>百分比（%）</option>
        </select>
        <input type="number" step="0.01" name="value" placeholder="面值" value="<?php echo e((string)($editing['value'] ?? '')); ?>" style="max-width:110px;">
        <input type="number" step="0.01" name="min_amount" placeholder="最低消费" value="<?php echo e((string)($editing['min_amount'] ?? '0')); ?>" style="max-width:120px;">
        <input type="number" name="total" placeholder="总量(0不限)" value="<?php echo (int)($editing['total'] ?? 0); ?>" style="max-width:120px;">
        <input type="date" name="expires_at" value="<?php echo e(substr((string)($editing['expires_at'] ?? ''), 0, 10)); ?>">
        <label class="switch-field"><span class="switch-field-label">启用</span><span class="switch"><input type="checkbox" name="status" value="1" <?php echo !$editing || (int)$editing['status'] === 1 ? 'checked' : ''; ?>><span class="switch-track"></span></span></label>
        <button type="submit" class="btn btn-sm btn-primary"><?php echo $editing ? '保存修改' : '添加优惠券'; ?></button>
        <?php if ($editing): ?><a href="<?php echo url('admin/index.php?page=promotions&tab=coupon'); ?>" class="btn btn-sm btn-secondary">取消</a><?php endif; ?>
    </form>

    <?php if ($coupons): ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>券码</th><th>类型</th><th>面值</th><th>最低消费</th><th>已用/总量</th><th>到期</th><th>状态</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($coupons as $c): ?>
                <tr>
                    <td><code><?php echo e($c['code']); ?></code></td>
                    <td><?php echo $c['type'] === 'percent' ? '百分比' : '满减'; ?></td>
                    <td><?php echo $c['type'] === 'percent' ? e((string)$c['value']) . '%' : '¥' . number_format((float)$c['value'], 2); ?></td>
                    <td>¥<?php echo number_format((float)$c['min_amount'], 2); ?></td>
                    <td><?php echo (int)$c['used']; ?> / <?php echo (int)$c['total'] === 0 ? '不限' : (int)$c['total']; ?></td>
                    <td><?php echo $c['expires_at'] ? e(substr((string)$c['expires_at'], 0, 10)) : '长期'; ?></td>
                    <td><?php echo (int)$c['status'] === 1 ? '<span class="badge badge-green">启用</span>' : '<span class="badge badge-gray">停用</span>'; ?></td>
                    <td class="actions">
                        <a href="<?php echo url('admin/index.php?page=promotions&id=' . $c['id']); ?>" class="btn btn-sm btn-secondary">编辑</a>
                        <form method="post" action="" style="display:inline;" onsubmit="return wp_confirm('删除该优惠券？')">
                            <?php echo csrf_field(); ?><input type="hidden" name="action" value="delete_coupon"><input type="hidden" name="tab" value="coupon"><input type="hidden" name="id" value="<?php echo $c['id']; ?>">
                            <button type="submit" class="btn btn-sm btn-danger">删除</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div class="empty"><p>还没有优惠券。</p></div>
    <?php endif; ?>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
