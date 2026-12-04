<?php
/**
 * 商店 - 全局（概览 / 支付设置 / 编号设置）
 */

declare(strict_types=1);

use App\Models\Product;
use App\Models\Setting;
use App\Models\StoreOrder;
use App\Core\Csrf;
use App\Core\Serial;

$pageTitle = '商店';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $tab = $_POST['tab'] ?? 'overview';
        if ($tab === 'payment') {
            Setting::save([
                'store_alipay_qr'   => wp_media_value('store_alipay_qr', (string)setting('store_alipay_qr', ''), 'store'),
                'store_wechat_qr'   => wp_media_value('store_wechat_qr', (string)setting('store_wechat_qr', ''), 'store'),
                'store_pay_note'    => trim((string)($_POST['store_pay_note'] ?? '')),
                'store_pay_enabled' => !empty($_POST['store_pay_enabled']) ? '1' : '0',
            ]);
        } elseif ($tab === 'numbering') {
            $modes = array_keys(Serial::MODES);
            $pm = in_array($_POST['store_product_no_mode'] ?? '', $modes, true) ? $_POST['store_product_no_mode'] : 'increment';
            $om = in_array($_POST['store_order_no_mode'] ?? '', $modes, true) ? $_POST['store_order_no_mode'] : 'timestamp';
            Setting::save([
                'store_product_no_mode'   => $pm,
                'store_product_no_prefix' => trim((string)($_POST['store_product_no_prefix'] ?? '')),
                'store_order_no_mode'     => $om,
                'store_order_no_prefix'   => trim((string)($_POST['store_order_no_prefix'] ?? '')),
            ]);
        }
        flash('success', '设置已保存。');
    }
    redirect('admin/index.php?page=store&tab=' . ($_POST['tab'] ?? 'overview'));
}

$tab = $_GET['tab'] ?? 'overview';
$tabs = [
    'overview'  => '概览',
    'payment'   => '支付设置',
    'numbering' => '编号设置',
];

$stats = StoreOrder::stats();
$productTotal = Product::count('all');
$productPublished = Product::count('published');
$recentOrders = StoreOrder::paginate(1, 8, 'all')['items'];

ob_start();
?>
<div class="card">
    <div class="theme-tabs">
        <?php foreach ($tabs as $key => $label): ?>
            <a href="<?php echo url('admin/index.php?page=store&tab=' . $key); ?>" class="theme-tab <?php echo $tab === $key ? 'active' : ''; ?>"><?php echo e($label); ?></a>
        <?php endforeach; ?>
    </div>

    <?php if ($tab === 'overview'): ?>
        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <div class="stat-value"><?php echo $productTotal; ?></div>
                    <div class="stat-label">商品总数</div>
                    <div class="stat-sub">已上架 <?php echo $productPublished; ?> 个</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stats['orderCount']; ?></div>
                    <div class="stat-label">订单总数</div>
                    <div class="stat-sub">待处理 <?php echo $stats['pendingCount']; ?> 个</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <div class="stat-value">¥<?php echo number_format($stats['monthSales'], 2); ?></div>
                    <div class="stat-label">本月销售额</div>
                    <div class="stat-sub">累计 ¥<?php echo number_format($stats['totalSales'], 2); ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <div class="stat-value"><?php echo $stats['buyerCount']; ?></div>
                    <div class="stat-label">买家数</div>
                    <div class="stat-sub">已完成 <?php echo $stats['completedCount']; ?> 单</div>
                </div>
            </div>
        </div>

        <h3 style="margin:22px 0 12px; font-size:15px;">最近订单</h3>
        <?php if ($recentOrders): ?>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>订单号</th><th>商品</th><th>买家</th><th>金额</th><th>状态</th><th>时间</th><th>操作</th></tr></thead>
                <tbody>
                <?php foreach ($recentOrders as $o): ?>
                    <tr>
                        <td><code><?php echo e($o['order_no']); ?></code></td>
                        <td><?php echo e($o['product_title']); ?></td>
                        <td><?php echo e($o['buyer_name'] ?? $o['buyer_username'] ?? '游客'); ?></td>
                        <td>¥<?php echo number_format((float)$o['amount'], 2); ?></td>
                        <td><span class="badge <?php echo $o['status'] === 'completed' ? 'badge-green' : ($o['status'] === 'cancelled' ? 'badge-gray' : 'badge-orange'); ?>"><?php echo e(StoreOrder::label($o['status'])); ?></span></td>
                        <td><?php echo e($o['created_at']); ?></td>
                        <td><a href="<?php echo url('admin/index.php?page=store_orders&focus=' . (int)$o['id']); ?>" class="btn btn-sm btn-secondary">查看</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <div class="empty"><p>还没有订单。</p></div>
        <?php endif; ?>

    <?php elseif ($tab === 'payment'): ?>
        <form method="post" action="" enctype="multipart/form-data">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="tab" value="payment">
            <div class="form-group">
                <label class="switch-field">
                    <span class="switch-field-label">启用商店支付</span>
                    <span class="switch">
                        <input type="checkbox" name="store_pay_enabled" value="1" <?php echo setting('store_pay_enabled', '1') === '1' ? 'checked' : ''; ?>>
                        <span class="switch-track"></span>
                    </span>
                </label>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>支付宝收款码</label>
                    <?php echo wp_media_field('store_alipay_qr', (string)setting('store_alipay_qr', ''), '上传支付宝收款码'); ?>
                    <input type="hidden" name="store_alipay_qr" id="store_alipay_qr-input" value="<?php echo e((string)setting('store_alipay_qr', '')); ?>">
                </div>
                <div class="form-group">
                    <label>微信收款码</label>
                    <?php echo wp_media_field('store_wechat_qr', (string)setting('store_wechat_qr', ''), '上传微信收款码'); ?>
                    <input type="hidden" name="store_wechat_qr" id="store_wechat_qr-input" value="<?php echo e((string)setting('store_wechat_qr', '')); ?>">
                </div>
            </div>
            <div class="form-group">
                <label>支付说明</label>
                <textarea name="store_pay_note" rows="3" placeholder="例如：付款后请填写交易单号，管理员核实后发货。"><?php echo e((string)setting('store_pay_note', '')); ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">保存支付设置</button>
        </form>

    <?php else: ?>
        <form method="post" action="">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="tab" value="numbering">
            <div class="form-row">
                <div class="form-group">
                    <label>商品号生成方式</label>
                    <select name="store_product_no_mode">
                        <?php $pm = setting('store_product_no_mode', 'increment'); foreach (Serial::MODES as $k => $label): ?>
                            <option value="<?php echo e($k); ?>" <?php echo $pm === $k ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>商品号前缀（可选）</label>
                    <input type="text" name="store_product_no_prefix" value="<?php echo e((string)setting('store_product_no_prefix', '')); ?>" placeholder="例如 P-">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>订单号生成方式</label>
                    <select name="store_order_no_mode">
                        <?php $om = setting('store_order_no_mode', 'timestamp'); foreach (Serial::MODES as $k => $label): ?>
                            <option value="<?php echo e($k); ?>" <?php echo $om === $k ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>订单号前缀（可选）</label>
                    <input type="text" name="store_order_no_prefix" value="<?php echo e((string)setting('store_order_no_prefix', '')); ?>" placeholder="例如 WP">
                </div>
            </div>
            <div class="hint" style="margin-bottom:14px;">修改后仅影响之后新建的商品与订单，已有编号保持不变。</div>
            <button type="submit" class="btn btn-primary">保存编号设置</button>
        </form>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
