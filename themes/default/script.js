/* Wordpowered 默认主题脚本 */

// 搜索框展开
function toggleSearch() {
    var box = document.getElementById('search-box');
    if (box) {
        box.classList.toggle('open');
        if (box.classList.contains('open')) {
            var input = box.querySelector('input');
            if (input) input.focus();
        }
    }
}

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
