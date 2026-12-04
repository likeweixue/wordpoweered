<?php
/**
 * 数据库备份
 */

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Database;

$pageTitle = '备份';

$topbarAction = '<button type="button" class="btn btn-sm btn-primary" onclick="wp_toggle_panel(\'backup-create\')">备份数据</button>';

$backupDir = WP_ROOT . '/backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0755, true);
}

// 执行备份
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::verify($_POST['_token'] ?? '')) {
        flash('error', 'CSRF 校验失败。');
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'backup') {
            try {
                $filename = 'backup_' . date('Ymd_His') . '.sql';
                $filepath = $backupDir . '/' . $filename;

                $db = Database::getInstance();
                $dbName = config('db.database');

                $out = "-- Wordpowered Database Backup\n";
                $out .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
                $out .= "-- Database: {$dbName}\n\n";
                $out .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

                $tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
                foreach ($tables as $table) {
                    // 建表语句
                    $create = $db->query("SHOW CREATE TABLE `$table`")->fetch();
                    $out .= "DROP TABLE IF EXISTS `$table`;\n";
                    $out .= $create['Create Table'] . ";\n\n";

                    // 数据
                    $rows = $db->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
                    if ($rows) {
                        $out .= "INSERT INTO `$table` VALUES\n";
                        $lines = [];
                        foreach ($rows as $row) {
                            $vals = array_map(function ($v) use ($db) {
                                if ($v === null) {
                                    return 'NULL';
                                }
                                return $db->quote((string)$v);
                            }, array_values($row));
                            $lines[] = '(' . implode(', ', $vals) . ')';
                        }
                        $out .= implode(",\n", $lines) . ";\n\n";
                    }
                }
                $out .= "SET FOREIGN_KEY_CHECKS = 1;\n";

                file_put_contents($filepath, $out);
                flash('success', '备份成功：' . $filename);
            } catch (Throwable $e) {
                flash('error', '备份失败：' . $e->getMessage());
            }
        } elseif ($action === 'download') {
            $file = basename($_POST['file'] ?? '');
            $filepath = $backupDir . '/' . $file;
            if (is_file($filepath)) {
                header('Content-Type: application/sql');
                header('Content-Disposition: attachment; filename="' . $file . '"');
                header('Content-Length: ' . filesize($filepath));
                readfile($filepath);
                exit;
            }
        } elseif ($action === 'delete') {
            $file = basename($_POST['file'] ?? '');
            $filepath = $backupDir . '/' . $file;
            if (is_file($filepath)) {
                @unlink($filepath);
                flash('success', '备份文件已删除。');
            }
        }
    }
    redirect('admin/index.php?page=backup');
}

// 列出现有备份
$backups = [];
foreach (glob($backupDir . '/*.sql') as $f) {
    $backups[] = [
        'name' => basename($f),
        'size' => filesize($f),
        'time' => filemtime($f),
    ];
}
usort($backups, fn($a, $b) => $b['time'] <=> $a['time']);

ob_start();
?>
<div class="card" id="backup-create" style="display:none;">
    <div class="card-header"><span class="card-title">创建备份</span></div>
    <p style="color:#888; margin-bottom:16px;">点击下方按钮将当前数据库完整导出为 SQL 文件，保存到 <code>backups/</code> 目录。</p>
    <form method="post" action="">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="backup">
        <button type="submit" class="btn btn-primary">立即备份数据库</button>
    </form>
</div>

<div class="card">
    <div class="card-header"><span class="card-title">已有备份（<?php echo count($backups); ?>）</span></div>
    <?php if ($backups): ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>文件名</th><th>大小</th><th>时间</th><th>操作</th></tr></thead>
            <tbody>
            <?php foreach ($backups as $b): ?>
                <tr>
                    <td><code><?php echo e($b['name']); ?></code></td>
                    <td><?php echo format_bytes((int)$b['size']); ?></td>
                    <td><?php echo date('Y-m-d H:i:s', $b['time']); ?></td>
                    <td class="actions">
                        <form method="post" action="" style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="download">
                            <input type="hidden" name="file" value="<?php echo e($b['name']); ?>">
                            <button type="submit" class="btn btn-sm btn-secondary">下载</button>
                        </form>
                        <form method="post" action="" style="display:inline;">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="file" value="<?php echo e($b['name']); ?>">
                            <button type="submit" class="btn btn-sm btn-danger" onclick="return wp_confirm('确定删除这个备份文件吗？')">删除</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
        <div class="empty"><p>还没有备份文件。</p></div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
admin_render_content($content);
