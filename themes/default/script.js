/* Wordpowered 默认主题脚本 */

// 搜索模态框展开/收起
function toggleSearchPanel() {
    var modal = document.getElementById('search-modal');
    if (modal) {
        var showing = modal.style.display === 'flex';
        modal.style.display = showing ? 'none' : 'flex';
        if (!showing) {
            var input = modal.querySelector('input');
            if (input) setTimeout(function () { input.focus(); }, 50);
        }
    }
}
// 点击遮罩关闭搜索
document.addEventListener('click', function (e) {
    if (e.target && e.target.id === 'search-modal') {
        e.target.style.display = 'none';
    }
});
// Esc 关闭搜索
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        var modal = document.getElementById('search-modal');
        if (modal) modal.style.display = 'none';
    }
});

// 暗色/明亮切换
function toggleDarkMode() {
    var isDark = document.body.classList.toggle('dark-mode');
    try {
        localStorage.setItem('wp-dark-mode', isDark ? '1' : '0');
    } catch (e) {}
}
// 恢复暗色偏好
(function () {
    try {
        if (localStorage.getItem('wp-dark-mode') === '1') {
            document.body.classList.add('dark-mode');
        }
    } catch (e) {}
})();

(function () {
    var carousel = document.getElementById('carousel');
    if (!carousel) return;
    var slides = carousel.querySelectorAll('.slide');
    var dots = carousel.querySelectorAll('.dot');
    var current = 0;
    var timer = null;

    function show(index) {
        if (index < 0) index = slides.length - 1;
        if (index >= slides.length) index = 0;
        current = index;
        slides.forEach(function (s, i) { s.classList.toggle('active', i === index); });
        dots.forEach(function (d, i) { d.classList.toggle('active', i === index); });
    }

    function next() { show(current + 1); }
    function prev() { show(current - 1); }

    function start() { if (slides.length > 1) timer = setInterval(next, 5000); }
    function stop() { if (timer) clearInterval(timer); }

    carousel.addEventListener('mouseenter', stop);
    carousel.addEventListener('mouseleave', start);

    window.carouselMove = function (dir) { dir > 0 ? next() : prev(); };
    window.carouselGo = function (i) { show(i); };

    start();
})();
