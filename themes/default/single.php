<?php
/**
 * 文章详情模板
 */
use App\Core\Markdown;
?>
<main class="container">
    <div class="post-grid">
        <div class="post-list">
            <article class="single-post">
                <?php if ($post['cover']): ?>
                    <div class="single-cover">
                        <img src="<?php echo url($post['cover']); ?>" alt="<?php echo e($post['title']); ?>">
                    </div>
                <?php endif; ?>

                <h1 class="single-title"><?php echo e($post['title']); ?></h1>
                <div class="single-meta">
                    <?php if ($post['category_name']): ?>
                        <a href="<?php echo url('category/' . $post['category_slug']); ?>" class="meta-cat"><?php echo e($post['category_name']); ?></a>
                    <?php endif; ?>
                    <span class="meta-item"><?php echo e($post['author_name'] ?? '匿名'); ?></span>
                    <span class="meta-item"><?php echo e(date('Y-m-d', strtotime($post['created_at']))); ?></span>
                    <span class="meta-item"><?php echo $post['views']; ?> 阅读</span>
                </div>

                <?php if ($tags): ?>
                    <div class="single-tags">
                        <?php foreach ($tags as $t): ?>
                            <a href="<?php echo url('tag/' . $t['slug']); ?>" class="tag-chip"># <?php echo e($t['name']); ?></a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="single-content">
                    <?php echo render_content($post['content'], $post['content_type'] ?? 'html'); ?>
                </div>
            </article>

            <?php if ($post['comment_status'] === 'open'): ?>
            <section class="comments" id="comments">
                <h3 class="comments-title">评论（<?php echo count($comments); ?>）</h3>

                <?php
                $flashes = flash();
                if ($flashes) {
                    foreach ($flashes as $type => $msgs) {
                        foreach ($msgs as $msg) {
                            echo '<div class="alert alert-' . e($type) . '">' . e($msg) . '</div>';
                        }
                    }
                }
                ?>

                <?php if ($comments): ?>
                    <ul class="comment-list">
                        <?php foreach ($comments as $cm): ?>
                            <li class="comment-item">
                                <div class="comment-avatar"><?php echo e(mb_substr($cm['author_name'], 0, 1)); ?></div>
                                <div class="comment-body">
                                    <div class="comment-head">
                                        <strong><?php echo e($cm['author_name']); ?></strong>
                                        <span><?php echo e($cm['created_at']); ?></span>
                                    </div>
                                    <p><?php echo nl2br(e($cm['content'])); ?></p>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p class="no-comment">还没有评论，来抢沙发吧。</p>
                <?php endif; ?>

                <form method="post" action="" class="comment-form">
                    <?php echo csrf_field(); ?>
                    <div class="form-row">
                        <input type="text" name="author_name" placeholder="昵称 *" required value="<?php echo e(\App\Core\Auth::user()['nickname'] ?? ''); ?>">
                        <input type="email" name="email" placeholder="邮箱（选填）" value="<?php echo e(\App\Core\Auth::user()['email'] ?? ''); ?>">
                    </div>
                    <textarea name="content" rows="4" placeholder="写下你的评论..." required></textarea>
                    <button type="submit" class="btn-submit">发表评论</button>
                </form>
            </section>
            <?php endif; ?>
        </div>

        <aside class="sidebar">
            <?php include __DIR__ . '/parts/sidebar.php'; ?>
        </aside>
    </div>
</main>
