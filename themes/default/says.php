<?php
/**
 * 说说列表模板（轻量动态流）
 */
?>
<main class="container">
    <div class="say-page">
        <h1 class="say-page-title">说说</h1>
        <?php if ($says): ?>
            <div class="say-feed">
                <?php foreach ($says as $s): ?>
                    <article class="say-feed-item">
                        <div class="say-feed-head">
                            <span class="say-avatar"><?php echo e(mb_substr($s['author_name'] ?? '匿', 0, 1)); ?></span>
                            <span class="say-author"><?php echo e($s['author_name'] ?? '匿名'); ?></span>
                            <span class="say-time"><?php echo e(date('Y-m-d H:i', strtotime($s['created_at']))); ?></span>
                        </div>
                        <div class="say-feed-content"><?php echo nl2br(e($s['content'])); ?></div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php if ($i === $pageNum): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="<?php echo url('says') . '?p=' . $i; ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state"><p>还没有说说。</p></div>
        <?php endif; ?>
    </div>
</main>
