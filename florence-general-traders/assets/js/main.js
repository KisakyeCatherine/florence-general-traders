// Florence General Traders - small progressive-enhancement scripts (no external libraries)
document.addEventListener('DOMContentLoaded', function () {
  // Mobile menu
  var toggle = document.querySelector('.nav-toggle');
  var menu = document.getElementById('menu');
  if (toggle && menu) {
    toggle.addEventListener('click', function () {
      var open = menu.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Confirm before destructive admin actions: <form data-confirm="Delete this?">
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });

  // Live price preview on product pages: wholesale price applies at the minimum quantity
  var q = document.getElementById('qty');
  var out = document.getElementById('live-price');
  if (q && out) {
    var retail = parseInt(q.dataset.retail, 10);
    var whole = parseInt(q.dataset.wholesale, 10);
    var min = parseInt(q.dataset.min, 10);
    var fmt = function (n) { return n.toLocaleString('en-US'); };
    var update = function () {
      var n = Math.max(1, parseInt(q.value, 10) || 1);
      var useWhole = whole > 0 && n >= min;
      var unit = useWhole ? whole : retail;
      out.textContent = 'UGX ' + fmt(unit) + ' each (' + (useWhole ? 'wholesale' : 'retail') + ') - total UGX ' + fmt(unit * n);
    };
    q.addEventListener('input', update);
    update();
  }

  // Auto-hide success alerts
  document.querySelectorAll('.alert-ok').forEach(function (a) {
    setTimeout(function () { a.style.display = 'none'; }, 6000);
  });

  // Homepage hero carousel
  var slider = document.querySelector('[data-hero-slider]');
  if (slider) {
    var slides = Array.prototype.slice.call(slider.querySelectorAll('[data-hero-slide]'));
    var dots = Array.prototype.slice.call(slider.querySelectorAll('[data-hero-dot]'));
    var current = 0;
    var timer = null;
    var delay = 5500;
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var loadSlideImage = function (index) {
      var slide = slides[(index + slides.length) % slides.length];
      if (slide.getAttribute('data-image-loaded') !== 'false') return;
      var image = slide.querySelector('[data-hero-image]');
      var source = image.getAttribute('data-hero-image');
      slide.setAttribute('data-image-loaded', 'loading');
      var preload = new Image();
      preload.onload = function () {
        image.style.backgroundImage = 'url("' + source + '")';
        slide.setAttribute('data-image-loaded', 'true');
      };
      preload.onerror = function () { slide.setAttribute('data-image-loaded', 'error'); };
      preload.src = source;
    };
    var showSlide = function (index) {
      current = (index + slides.length) % slides.length;
      loadSlideImage(current);
      loadSlideImage(current + 1);
      slides.forEach(function (slide, i) {
        var active = i === current;
        slide.classList.toggle('is-active', active);
        slide.setAttribute('aria-hidden', active ? 'false' : 'true');
      });
      dots.forEach(function (dot, i) {
        var active = i === current;
        dot.classList.toggle('is-active', active);
        dot.setAttribute('aria-current', active ? 'true' : 'false');
      });
    };
    var stopTimer = function () {
      if (timer !== null) window.clearInterval(timer);
      timer = null;
    };
    var startTimer = function () {
      stopTimer();
      if (!reducedMotion && slides.length > 1 && !document.hidden) {
        timer = window.setInterval(function () { showSlide(current + 1); }, delay);
      }
    };

    loadSlideImage(current);
    loadSlideImage(current + 1);
    var previous = slider.querySelector('[data-hero-prev]');
    var next = slider.querySelector('[data-hero-next]');
    if (previous) previous.addEventListener('click', function () { showSlide(current - 1); startTimer(); });
    if (next) next.addEventListener('click', function () { showSlide(current + 1); startTimer(); });
    dots.forEach(function (dot) {
      dot.addEventListener('click', function () {
        showSlide(parseInt(dot.getAttribute('data-hero-dot'), 10));
        startTimer();
      });
    });
    slider.addEventListener('mouseenter', stopTimer);
    slider.addEventListener('mouseleave', startTimer);
    slider.addEventListener('focusin', stopTimer);
    slider.addEventListener('focusout', function (event) {
      if (!slider.contains(event.relatedTarget)) startTimer();
    });
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) stopTimer();
      else startTimer();
    });
    startTimer();
  }
});
