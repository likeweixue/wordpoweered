<?php
/**
 * 前台入口
 * 路由：首页 / 文章页 /article/{slug} / 分类 /category/{slug} / 标签 /tag/{slug} / 页面 /page/{slug} / 搜索 /search
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Models\Post;
use App\Models\Category;
use App\Models\Tag;
use App\Models\Page;
use App\Models\Menu;
use App\Models\Comment;
use App\Core\Markdown;
use App\Core\Csrf;

// 渲染分类归档（/category/{slug} 与短链 /{slug} 共用）
function render_category_archive(array $category): void
{
    $perPage = (int)setting('posts_per_page', '10');
    $pageNum = max(1, (int)($_GET['p'] ?? 1));
    $result = Post::paginate($pageNum, $perPage, 'published', $category['id']);
    $posts = $result['items'];
    $totalPages = max(1, (int)ceil($result['total'] / $perPage));
    $archiveCategories = Category::all();
    render_template('header', ['pageTitle' => $category['name']]);
    render_template('archive', compact('posts', 'pageNum', 'totalPages', 'category', 'archiveCategories'));
    render_template('footer');
}

// 渲染标签归档（/tag/{slug} 与短链 /{slug} 共用）
function render_tag_archive(array $tag): void
{
    $perPage = (int)setting('posts_per_page', '10');
    $pageNum = max(1, (int)($_GET['p'] ?? 1));
    $total = (int)\App\Core\Database::fetch(
        "SELECT COUNT(*) AS c FROM post_tag pt JOIN posts p ON p.id = pt.post_id WHERE pt.tag_id = ? AND p.status = 'published'",
        [$tag['id']]
    )['c'];
    $offset = ($pageNum - 1) * $perPage;
    $posts = \App\Core\Database::fetchAll(
        "SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM post_tag pt
         JOIN posts p ON p.id = pt.post_id
         LEFT JOIN categories c ON p.category_id = c.id
         WHERE pt.tag_id = ? AND p.status = 'published'
         ORDER BY p.created_at DESC LIMIT $perPage OFFSET $offset",
        [$tag['id']]
    );
    $totalPages = max(1, (int)ceil($total / $perPage));
    $archiveCategories = Category::all();
    render_template('header', ['pageTitle' => '标签：' . $tag['name']]);
    render_template('archive', compact('posts', 'pageNum', 'totalPages', 'tag', 'archiveCategories'));
    render_template('footer');
}

if (!is_installed()) {
    header('Location: ' . url('install/'));
    exit;
}

// 解析请求路径
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($requestUri, PHP_URL_PATH) ?: '/';

// 兼容子目录部署：若 SCRIPT_NAME 含子目录前缀则剥离
$scriptName = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
$baseDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
// 去掉可能因重写而带的 /public 尾巴
if (str_ends_with($baseDir, '/public')) {
    $baseDir = substr($baseDir, 0, -7);
}
if ($baseDir !== '' && $baseDir !== '/' && str_starts_with($path, $baseDir)) {
    $path = substr($path, strlen($baseDir));
}
$path = '/' . trim($path, '/');
if ($path === '') {
    $path = '/';
}

// 加载主题
$theme = setting('theme', 'default');
$themeDir = WP_THEMES . '/' . $theme;

// 前台公共函数
function render_template(string $template, array $data = []): void
{
    global $themeDir;
    extract($data, EXTR_SKIP);
    $file = $themeDir . '/' . $template . '.php';
    if (is_file($file)) {
        include $file;
    } else {
        echo '模板文件不存在：' . $template;
    }
}

// 当前站点信息
$siteName = setting('site_name', 'Wordpowered');
$siteDesc = setting('site_description', '');

// 路由分发
if ($path === '/' || $path === '/index.php') {
    // 首页
    $perPage = (int)setting('posts_per_page', '10');
    $pageNum = max(1, (int)($_GET['p'] ?? 1));
    $result = Post::paginate($pageNum, $perPage, 'published');
    $posts = $result['items'];
    $total = $result['total'];
    $totalPages = max(1, (int)ceil($total / $perPage));

    // 轮播图：优先使用主题自定义轮播图，否则取有封面的最新 3 篇文章
    $themeSlug = setting('theme', 'default');
    $customSlides = json_decode(setting('theme_' . $themeSlug . '_carousel_images', '[]'), true) ?: [];
    if ($customSlides) {
        $slides = [];
        foreach ($customSlides as $cs) {
            $slides[] = [
                'cover' => $cs['url'] ?? '',
                'title' => $cs['title'] ?? '',
                'subtitle' => $cs['subtitle'] ?? '',
                'slug' => $cs['link'] ?? '',
                'category_name' => '',
                'content' => '',
                'is_custom' => true,
            ];
        }
        $slides = array_values(array_filter($slides, fn($s) => !empty($s['cover'])));
    } else {
        $slides = array_values(array_filter($posts, fn($p) => !empty($p['cover'])));
        $slides = array_slice($slides, 0, 3);
    }

    // 轮播图全局设置
    $carouselHeight = setting('theme_' . $themeSlug . '_carousel_height', '400');
    $carouselFit = setting('theme_' . $themeSlug . '_carousel_fit', 'cover');
    $carouselTextAlign = setting('theme_' . $themeSlug . '_carousel_align', 'center');
    $carouselTextColor = setting('theme_' . $themeSlug . '_carousel_text_color', '#ffffff');
    $carouselTitleSize = setting('theme_' . $themeSlug . '_carousel_title_size', '32');
    $carouselSubtitleSize = setting('theme_' . $themeSlug . '_carousel_subtitle_size', '18');
    $carouselTitle = setting('theme_' . $themeSlug . '_carousel_title', '');
    $carouselSubtitle = setting('theme_' . $themeSlug . '_carousel_subtitle', '');

    // 若自定义轮播图未单独设置标题，则套用全局标题
    if ($customSlides) {
        foreach ($slides as $i => $s) {
            if ($s['is_custom'] ?? false) {
                if (empty($s['title']) && $carouselTitle !== '') {
                    $slides[$i]['title'] = $carouselTitle;
                }
                if (empty($s['subtitle']) && $carouselSubtitle !== '') {
                    $slides[$i]['subtitle'] = $carouselSubtitle;
                }
            }
        }
    }

    // 没有背景图，但设置了轮播标题/副标题时，生成一张无背景的「假轮播」，让文字正常显示
    if (empty($slides) && ($carouselTitle !== '' || $carouselSubtitle !== '')) {
        $slides = [[
            'cover' => '',
            'title' => $carouselTitle,
            'subtitle' => $carouselSubtitle,
            'slug' => '',
            'category_name' => '',
            'content' => '',
            'is_custom' => true,
            'is_plain' => true,
        ]];
    }

    render_template('header', ['pageTitle' => $siteName]);
    render_template('home', compact('posts', 'slides', 'pageNum', 'totalPages', 'carouselHeight', 'carouselFit', 'carouselTextAlign', 'carouselTextColor', 'carouselTitleSize', 'carouselSubtitleSize'));
    render_template('footer');

} elseif (preg_match('#^/article/([^/]+)$#', $path, $m)) {
    // 文章详情
    $post = Post::findBySlug(rawurldecode($m[1]));
    if ($post === null) {
        http_response_code(404);
        render_template('header', ['pageTitle' => '文章不存在']);
        echo '<div class="container"><div class="not-found"><h2>404</h2><p>文章不存在或已删除。</p><a href="' . url() . '">返回首页</a></div></div>';
        render_template('footer');
        exit;
    }
    Post::incrementViews($post['id']);
    $tags = Post::tags($post['id']);
    $commentOpen = $post['comment_status'] === 'open' && setting('comment_enabled', '1') === '1';
    $comments = $commentOpen ? Comment::byPost($post['id']) : [];

    // 处理评论提交
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $commentOpen) {
        if (!Csrf::verify($_POST['_token'] ?? '')) {
            flash('error', '会话已过期，请重试。');
        } elseif (setting('comment_login_required', '0') === '1' && !\App\Core\Auth::check()) {
            flash('error', '请先登录后再发表评论。');
        } else {
            $authorName = trim($_POST['author_name'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $email = trim($_POST['email'] ?? '');
            if ($authorName === '' || $content === '') {
                flash('error', '请填写昵称和评论内容。');
            } else {
                Comment::create([
                    'post_id' => $post['id'],
                    'user_id' => \App\Core\Auth::id() ?: null,
                    'author_name' => $authorName,
                    'email' => $email,
                    'content' => $content,
                ]);
                flash('success', '评论已提交' . (setting('comment_auto_approve', '1') === '1' ? '' : '，待审核后显示') . '。');
            }
        }
        redirect('article/' . $post['slug'] . '#comments');
    }

    render_template('header', ['pageTitle' => $post['title'], 'isContentPage' => true]);
    render_template('single', compact('post', 'tags', 'comments'));
    render_template('footer');

} elseif (preg_match('#^/category/([^/]+)$#', $path, $m)) {
    // 分类归档
    $category = Category::findBySlug(rawurldecode($m[1]));
    if ($category === null) {
        http_response_code(404);
        render_template('header', ['pageTitle' => '分类不存在']);
        echo '<div class="container"><div class="not-found"><h2>404</h2><p>分类不存在。</p></div></div>';
        render_template('footer');
        exit;
    }
    render_category_archive($category);

} elseif (preg_match('#^/tag/([^/]+)$#', $path, $m)) {
    // 标签归档
    $tag = Tag::findBySlug(rawurldecode($m[1]));
    if ($tag === null) {
        http_response_code(404);
        render_template('header', ['pageTitle' => '标签不存在']);
        echo '<div class="container"><div class="not-found"><h2>404</h2><p>标签不存在。</p></div></div>';
        render_template('footer');
        exit;
    }
    render_tag_archive($tag);

} elseif (preg_match('#^/page/([^/]+)$#', $path, $m)) {
    // 独立页面
    $page = Page::findBySlug(rawurldecode($m[1]));
    if ($page === null) {
        http_response_code(404);
        render_template('header', ['pageTitle' => '页面不存在']);
        echo '<div class="container"><div class="not-found"><h2>404</h2><p>页面不存在。</p></div></div>';
        render_template('footer');
        exit;
    }
    render_template('header', ['pageTitle' => $page['title'], 'isContentPage' => true]);
    render_template('page', compact('page'));
    render_template('footer');

} elseif ($path === '/says') {
    // 说说
    $perPage = 20;
    $pageNum = max(1, (int)($_GET['p'] ?? 1));
    $result = \App\Models\Say::paginate($pageNum, $perPage);
    $says = $result['items'];
    $totalPages = max(1, (int)ceil($result['total'] / $perPage));

    render_template('header', ['pageTitle' => '说说']);
    render_template('says', compact('says', 'pageNum', 'totalPages'));
    render_template('footer');

} elseif ($path === '/search') {
    // 搜索
    $q = trim($_GET['q'] ?? '');
    $perPage = (int)setting('posts_per_page', '10');
    $pageNum = max(1, (int)($_GET['p'] ?? 1));
    $result = Post::paginate($pageNum, $perPage, 'published', null, $q);
    $posts = $result['items'];
    $totalPages = max(1, (int)ceil($result['total'] / $perPage));

    render_template('header', ['pageTitle' => '搜索：' . $q]);
    render_template('archive', compact('posts', 'pageNum', 'totalPages', 'q'));
    render_template('footer');

} elseif (preg_match('#^/([^/]+)$#', $path, $m)) {
    // 短链：/{分类别名} 或 /{标签别名}（前面所有精确路由优先，互不影响）
    $slug = rawurldecode($m[1]);
    $shortCategory = Category::findBySlug($slug);
    if ($shortCategory !== null) {
        render_category_archive($shortCategory);
    } else {
        $shortTag = Tag::findBySlug($slug);
        if ($shortTag !== null) {
            render_tag_archive($shortTag);
        } else {
            http_response_code(404);
            render_template('header', ['pageTitle' => '页面不存在']);
            echo '<div class="container"><div class="not-found"><h2>404</h2><p>页面不存在。</p><a href="' . url() . '">返回首页</a></div></div>';
            render_template('footer');
        }
    }

} else {
    echo '<div class="container"><div class="not-found"><h2>404</h2><p>页面不存在。</p><a href="' . url() . '">返回首页</a></div></div>';
    render_template('footer');
}
