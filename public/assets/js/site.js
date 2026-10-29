/*
 * Website-Skript: Menü, Kopfzeile beim Scrollen, Filter, Lightbox. Ohne Bibliotheken.
 */
(function () {
  'use strict';

  var root = document.documentElement;
  root.classList.add('js');

  /* Seite hinter Menü oder Lightbox nicht scrollen lassen */
  var lockScroll = function (locked) {
    document.body.style.overflow = locked ? 'hidden' : '';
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

  /* Galerie als Slider: Pfeile, Klick aufs Bild, Pfeiltasten; Wischen macht der Browser (scroll-snap) */
  document.querySelectorAll('[data-slider]').forEach(function (slider) {
    var track = slider.querySelector('.slider__track');
    var count = slider.querySelector('[data-slider-count]');
    var total = track.children.length;
    if (!count || total < 2) return;
    var current = function () { return Math.round(track.scrollLeft / track.clientWidth); };
    var go = function (i) {
      var next = (i + total) % total; // nach dem letzten wieder das erste
      track.scrollTo({ left: next * track.clientWidth });
    };
    track.addEventListener('scroll', function () {
      count.textContent = (current() + 1) + ' / ' + total;
    }, { passive: true });
    slider.querySelector('[data-slider-prev]').addEventListener('click', function () { go(current() - 1); });
    slider.querySelector('[data-slider-next]').addEventListener('click', function () { go(current() + 1); });
    if (slider.hasAttribute('data-slider-click')) {
      track.addEventListener('click', function (e) {
        if (!e.target.closest('a')) go(current() + 1); // Bilder: Klick blättert weiter, Bild mit Link führt zum Link
      });
    }
    track.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowRight') { e.preventDefault(); go(current() + 1); }
      if (e.key === 'ArrowLeft') { e.preventDefault(); go(current() - 1); }
    });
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
      lb.querySelector('[data-lb-close]').focus();
    };
    var close = function () {
      lb.classList.remove('is-open');
      setTimeout(function () { lb.hidden = true; img.removeAttribute('src'); }, 250);
      lockScroll(false);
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
