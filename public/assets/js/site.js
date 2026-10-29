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
    var nav = slider.querySelector('.slider__nav');
    // Schritt = Breite einer Folie inkl. Abstand (bei mehreren nebeneinander kleiner als die ganze Spur)
    var step = function () {
      var a = track.children[0].getBoundingClientRect();
      var b = track.children[1].getBoundingClientRect();
      return Math.max(1, b.left - a.left);
    };
    var last = function () { return Math.max(0, total - Math.round(track.clientWidth / step())); };
    var current = function () { return Math.min(Math.round(track.scrollLeft / step()), last()); };
    var go = function (i) {
      var next = i > last() ? 0 : (i < 0 ? last() : i); // nach dem letzten wieder das erste
      track.scrollTo({ left: next * step() });
    };
    var update = function () {
      // Passen alle auf einmal hinein: keine Pfeile nötig
      nav.hidden = track.scrollWidth <= track.clientWidth + 2;
      count.textContent = (current() + 1) + ' / ' + total;
    };
    // über eine Hülle aufrufen, damit das Karussell unten «update» ersetzen kann
    track.addEventListener('scroll', function () { update(); }, { passive: true });
    window.addEventListener('resize', function () { update(); });
    update();

    /*
     * Video-Slider und Projekt-Karussell als Endlos-Schleife: Am Ende wird das erste Video unsichtbar hinten angehängt
     * (am Anfang das letzte vorne), dann gleitet der Slider weiter. So gibt es keinen Sprung zurück zum Anfang.
     * Die Nummer zeigt weiterhin das ursprüngliche Video (data-i).
     */
    if (slider.classList.contains('slider--videos') || slider.hasAttribute('data-slider-loop')) {
      Array.prototype.forEach.call(track.children, function (c, i) { c.setAttribute('data-i', i + 1); });
      var jump = function (fn) {
        track.style.scrollBehavior = 'auto'; // ohne Animation umstellen
        fn();
        track.style.scrollBehavior = '';
      };
      // Einrasten (scroll-snap) während des Gleitens aus, sonst kämpfen Einrasten und Animation und es ruckelt
      var snapTimer = null;
      var snapOff = function () {
        track.style.scrollSnapType = 'none';
        clearTimeout(snapTimer);
        snapTimer = setTimeout(function () { track.style.scrollSnapType = ''; }, 700);
      };
      var busy = false; // schnelles Mehrfachklicken: erst weiter, wenn das Gleiten fertig ist
      var slide = function (dir) {
        if (busy) return;
        busy = true;
        setTimeout(function () { busy = false; }, 450);
        var w = step();
        snapOff();
        if (dir > 0 && track.scrollLeft + track.clientWidth >= track.scrollWidth - 2) {
          jump(function () { track.appendChild(track.firstElementChild); track.scrollLeft -= w; });
        } else if (dir < 0 && track.scrollLeft < 2) {
          jump(function () { track.insertBefore(track.lastElementChild, track.firstElementChild); track.scrollLeft += w; });
        }
        // Ziel genau auf eine Folie runden, damit nichts halb stehen bleibt
        var target = Math.round((track.scrollLeft + dir * w) / w) * w;
        track.scrollTo({ left: target, behavior: 'smooth' });
      };
      current = function () { return Math.round(track.scrollLeft / step()); };
      update = function () {
        nav.hidden = track.scrollWidth <= track.clientWidth + 2;
        var first = track.children[Math.min(current(), total - 1)];
        count.textContent = (first ? first.getAttribute('data-i') : 1) + ' / ' + total;
      };
      go = function (i) { slide(i > current() ? 1 : -1); };
      update();

      // Mausrad über den Bildern blättert das Karussell (nach unten = weiter, nach oben = zurück).
      // Waagrechtes Wischen auf dem Trackpad macht der Browser selbst.
      track.addEventListener('wheel', function (e) {
        if (Math.abs(e.deltaY) <= Math.abs(e.deltaX) || Math.abs(e.deltaY) < 4) return;
        e.preventDefault();
        slide(e.deltaY > 0 ? 1 : -1);
      }, { passive: false });

      // Projekt-Karussell: Maus über einem Pfeil = läuft von selbst weiter, solange die Maus dort bleibt
      if (slider.hasAttribute('data-slider-loop')) {
        var hoverTimer = null;
        var stopHover = function () { clearInterval(hoverTimer); hoverTimer = null; };
        [['[data-slider-prev]', -1], ['[data-slider-next]', 1]].forEach(function (pair) {
          var b = slider.querySelector(pair[0]);
          b.addEventListener('mouseenter', function () {
            stopHover();
            hoverTimer = setInterval(function () { slide(pair[1]); }, 900);
          });
          b.addEventListener('mouseleave', stopHover);
          b.addEventListener('click', stopHover);
        });
      }
    }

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

  /* Kontaktformular (Formspree): senden ohne Seitenwechsel, Meldung direkt im Formular */
  document.querySelectorAll('[data-contact]').forEach(function (form) {
    var status = form.querySelector('.contact__status');
    var button = form.querySelector('button[type=submit]');
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      status.textContent = form.getAttribute('data-sending');
      status.classList.remove('is-error');
      button.disabled = true;
      fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } })
        .then(function (res) {
          if (!res.ok) throw new Error('send');
          form.reset();
          status.textContent = form.getAttribute('data-thanks');
        })
        .catch(function () {
          status.textContent = form.getAttribute('data-error');
          status.classList.add('is-error');
        })
        .then(function () { button.disabled = false; });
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
