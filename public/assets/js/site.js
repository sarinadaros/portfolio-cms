/*
 * Website-Skript: Menü, Einblenden beim Scrollen, Filter, Lightbox, Smooth Scrolling.
 * Ohne Bibliotheken ausser Lenis (assets/js/vendor/lenis.min.js) für das weiche Scrollen.
 */
(function () {
  'use strict';

  var root = document.documentElement;
  root.classList.add('js');
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Smooth Scrolling ------------------------------------------------ */
  var lenis = null;
  if (window.Lenis && !reduceMotion) {
    lenis = new window.Lenis({ lerp: 0.1, smoothWheel: true, anchors: true });
    var raf = function (time) {
      lenis.raf(time);
      requestAnimationFrame(raf);
    };
    requestAnimationFrame(raf);
  }
  var lockScroll = function (locked) {
    if (lenis) {
      locked ? lenis.stop() : lenis.start();
    }
  };

  /* Menü auf dem Handy ---------------------------------------------- */
  var toggle = document.querySelector('[data-menu-toggle]');
  if (toggle) {
    var setMenu = function (open) {
      document.body.classList.toggle('menu-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
      lockScroll(open);
    };
    toggle.addEventListener('click', function () {
      setMenu(!document.body.classList.contains('menu-open'));
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && document.body.classList.contains('menu-open')) {
        setMenu(false);
        toggle.focus();
      }
    });
    document.querySelectorAll('[data-nav] a').forEach(function (a) {
      a.addEventListener('click', function () { setMenu(false); });
    });
  }

  /* Kopfzeile beim Runterscrollen ausblenden, beim Hochscrollen zeigen */
  var header = document.querySelector('[data-header]');
  if (header && document.body.classList.contains('header-sticky')) {
    var lastY = window.scrollY;
    var ticking = false;
    window.addEventListener('scroll', function () {
      if (ticking) return;
      ticking = true;
      requestAnimationFrame(function () {
        var y = window.scrollY;
        var hide = y > lastY && y > header.offsetHeight * 2 && !document.body.classList.contains('menu-open');
        header.classList.toggle('is-hidden', hide);
        lastY = y;
        ticking = false;
      });
    }, { passive: true });
  }

  /* Einblenden beim Scrollen ---------------------------------------- */
  var revealItems = document.querySelectorAll('[data-reveal], .card');
  if ('IntersectionObserver' in window && !document.body.classList.contains('no-anim')) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.01 });

    // Karten in einer Reihe leicht nacheinander einblenden
    document.querySelectorAll('[data-project-grid]').forEach(function (grid) {
      grid.querySelectorAll('.card').forEach(function (card, i) {
        card.style.transitionDelay = ((i % 3) * 0.08) + 's';
      });
    });
    revealItems.forEach(function (el) { io.observe(el); });
  } else {
    revealItems.forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* Projektfilter --------------------------------------------------- */
  document.querySelectorAll('.filter').forEach(function (bar) {
    var grid = bar.nextElementSibling;
    if (!grid) return;
    var buttons = bar.querySelectorAll('[data-filter]');
    var apply = function (value) {
      buttons.forEach(function (b) {
        var active = b.getAttribute('data-filter') === value;
        b.classList.toggle('is-active', active);
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      grid.querySelectorAll('.card').forEach(function (card) {
        var cats = (card.getAttribute('data-cats') || '').split(' ');
        var show = value === '' || cats.indexOf(value) !== -1;
        card.hidden = !show;
        if (show) card.classList.add('is-visible');
      });
      if (lenis) lenis.resize();
    };
    buttons.forEach(function (b) {
      b.addEventListener('click', function () {
        var value = b.getAttribute('data-filter');
        apply(value);
        var params = new URLSearchParams(location.search);
        if (value) params.set('kategorie', value); else params.delete('kategorie');
        var qs = params.toString();
        history.replaceState(null, '', location.pathname + (qs ? '?' + qs : ''));
      });
    });
    var start = new URLSearchParams(location.search).get('kategorie');
    if (start && bar.querySelector('[data-filter="' + CSS.escape(start) + '"]')) apply(start);
  });

  /* Lightbox mit Blättern ------------------------------------------- */
  var lb = document.querySelector('[data-lightbox-root]');
  if (lb) {
    var img = lb.querySelector('[data-lb-img]');
    var caption = lb.querySelector('[data-lb-caption]');
    var count = lb.querySelector('[data-lb-count]');
    var items = [];
    var index = 0;
    var lastFocus = null;

    var show = function (i) {
      index = (i + items.length) % items.length;
      var item = items[index];
      img.src = item.getAttribute('href');
      img.alt = item.getAttribute('data-alt') || '';
      caption.textContent = item.getAttribute('data-caption') || '';
      count.textContent = items.length > 1 ? (index + 1) + ' / ' + items.length : '';
      lb.querySelectorAll('.lightbox__nav').forEach(function (b) { b.hidden = items.length < 2; });
      // nächstes Bild schon laden
      var next = items[(index + 1) % items.length];
      if (next) { var pre = new Image(); pre.src = next.getAttribute('href'); }
    };
    var open = function (group, start) {
      items = Array.prototype.slice.call(document.querySelectorAll('[data-lightbox="' + group + '"]'));
      lastFocus = document.activeElement;
      show(items.indexOf(start));
      lb.hidden = false;
      requestAnimationFrame(function () { lb.classList.add('is-open'); });
      lockScroll(true);
      document.body.style.overflow = 'hidden';
      lb.querySelector('[data-lb-close]').focus();
    };
    var close = function () {
      lb.classList.remove('is-open');
      setTimeout(function () { lb.hidden = true; img.removeAttribute('src'); }, 250);
      lockScroll(false);
      document.body.style.overflow = '';
      if (lastFocus) lastFocus.focus();
    };

    document.addEventListener('click', function (e) {
      var link = e.target.closest('[data-lightbox]');
      if (!link) return;
      e.preventDefault();
      open(link.getAttribute('data-lightbox'), link);
    });
    lb.querySelector('[data-lb-close]').addEventListener('click', close);
    lb.querySelector('[data-lb-prev]').addEventListener('click', function () { show(index - 1); });
    lb.querySelector('[data-lb-next]').addEventListener('click', function () { show(index + 1); });
    lb.addEventListener('click', function (e) {
      if (e.target === lb || e.target.classList.contains('lightbox__figure')) close();
    });
    document.addEventListener('keydown', function (e) {
      if (lb.hidden) return;
      if (e.key === 'Escape') close();
      if (e.key === 'ArrowLeft') show(index - 1);
      if (e.key === 'ArrowRight') show(index + 1);
    });

    // Wischen auf dem Handy
    var startX = null;
    lb.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', function (e) {
      if (startX === null) return;
      var dx = e.changedTouches[0].clientX - startX;
      if (Math.abs(dx) > 50) show(index + (dx < 0 ? 1 : -1));
      startX = null;
    });
  }
})();
