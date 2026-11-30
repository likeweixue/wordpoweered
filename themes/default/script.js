/* Wordpowered 默认主题脚本 */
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
