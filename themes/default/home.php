<?php
/**
 * 首页模板
 * 顶部菜单栏 → 轮播图 → 文章列表
 */
$themeSlug = setting('theme', 'default');
$carouselShow = setting('theme_' . $themeSlug . '_carousel', '1') === '1';
?>
<?php if ($slides && $carouselShow): ?>
<div class="carousel" id="carousel">
    <?php foreach ($slides as $i => $slide): ?>
        <div class="slide <?php echo $i === 0 ? 'active' : ''; ?>" style="background-image:url('<?php echo url($slide['cover']); ?>');">
            <div class="slide-overlay">
                <div class="container">
                    <div class="slide-content">
                        <span class="slide-category"><?php echo e($slide['category_name'] ?? '文章'); ?></span>
                        <h2><a href="<?php echo url('article/' . $slide['slug']); ?>"><?php echo e($slide['title']); ?></a></h2>
                        <p><?php echo e(excerpt($slide['content'], 100)); ?></p>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (count($slides) > 1): ?>
        <button class="carousel-btn prev" onclick="carouselMove(-1)">‹</button>
        <button class="carousel-btn next" onclick="carouselMove(1)">›</button>
        <div class="carousel-dots">
            <?php foreach ($slides as $i => $s): ?>
                <span class="dot <?php echo $i === 0 ? 'active' : ''; ?>" onclick="carouselGo(<?php echo $i; ?>)"></span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<main class="container">
    <div class="post-grid">
        <div class="post-list">
            <?php if ($posts): ?>
                <?php foreach ($posts as $post): ?>
                    <article class="post-card">
                        <?php if ($post['cover']): ?>
                            <a href="<?php echo url('article/' . $post['slug']); ?>" class="post-cover">
                                <img src="<?php echo url($post['cover']); ?>" alt="<?php echo e($post['title']); ?>">
                            </a>
                        <?php endif; ?>
                        <div class="post-body">
                            <h2 class="post-title">
                                <a href="<?php echo url('article/' . $post['slug']); ?>"><?php echo e($post['title']); ?></a>
                            </h2>
                            <div class="post-meta">
                                <?php if ($post['category_name']): ?>
                                    <a href="<?php echo url('category/' . $post['category_slug']); ?>" class="meta-cat"><?php echo e($post['category_name']); ?></a>
                                <?php endif; ?>
                                <span class="meta-item"><?php echo e($post['author_name'] ?? '匿名'); ?></span>
                                <span class="meta-item"><?php echo time_ago($post['created_at']); ?></span>
                                <span class="meta-item"><?php echo $post['views']; ?> 阅读</span>
                            </div>
                            <p class="post-excerpt"><?php echo e(excerpt($post['content'], 160)); ?></p>
                            <a href="<?php echo url('article/' . $post['slug']); ?>" class="read-more">阅读全文 →</a>
                        </div>
                    </article>
                <?php endforeach; ?>

                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i === $pageNum): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="<?php echo e(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) . '?p=' . $i); ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state">
                    <h2>暂无文章</h2>
                    <p>还没有发布任何文章。</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</main>
