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
      // Projekt-Karussell (nur Bilder): stufenlos mit dem Rad mitlaufen, an den Enden unsichtbar umhängen (Endlos-Schleife).
      // Video-Karussell: schrittweise, weil verschobene Videos neu laden.
      var wheelTimer = null;
      var boost = function () {}; // wird beim laufenden Band unten gesetzt
      var keepLoop = function () {
        var w = step();
        if (track.scrollLeft + track.clientWidth >= track.scrollWidth - w / 2) {
          track.appendChild(track.firstElementChild);
          track.scrollLeft -= w;
        } else if (track.scrollLeft <= w / 2) {
          track.insertBefore(track.lastElementChild, track.firstElementChild);
          track.scrollLeft += w;
        }
      };
      track.addEventListener('wheel', function (e) {
        var delta = Math.abs(e.deltaY) > Math.abs(e.deltaX) ? e.deltaY : 0;
        if (Math.abs(delta) < 1) return; // waagrecht wischen macht der Browser selbst
        e.preventDefault();
        if (!slider.hasAttribute('data-slider-loop')) { slide(delta > 0 ? 1 : -1); return; }
        // Laufendes Band: Scrollen gibt Schwung (nach unten schneller vorwärts, nach oben zurück)
        if (slider.classList.contains('is-running')) { boost(delta); return; }
        // Während des Drehens: ohne Einrasten und ohne Animation, damit es direkt der Hand folgt
        track.style.scrollSnapType = 'none';
        track.style.scrollBehavior = 'auto';
        track.scrollLeft += delta;
        keepLoop();
        clearTimeout(wheelTimer);
        wheelTimer = setTimeout(function () {
          if (slider.classList.contains('is-running')) return; // Endlos-Band läuft einfach weiter
          // Nach dem Drehen sanft auf das nächste Projekt einrasten
          track.style.scrollBehavior = '';
          var w = step();
          track.scrollTo({ left: Math.round(track.scrollLeft / w) * w, behavior: 'smooth' });
          setTimeout(function () { track.style.scrollSnapType = ''; }, 400);
        }, 160);
      }, { passive: false });

      /*
       * Projekt-Karussell als Endlos-Band: läuft ständig langsam nach links weiter, ohne anzuhalten.
       * Beim Darüberfahren etwas langsamer (damit man ein Projekt anklicken kann), nach Pfeil, Mausrad
       * oder Wischen kurz Pause, dann geht es weiter. Wer «Bewegung reduzieren» eingestellt hat: kein Laufen.
       */
      var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (slider.hasAttribute('data-slider-loop') && !reduced && !nav.hidden) {
        slider.classList.add('is-running');
        var speed = 0.6;        // Pixel pro Bild (bei 60 Bildern pro Sekunde etwa 36 px/s)
        var factor = 1;
        var pausedUntil = 0;
        var rest = 0;           // Bruchteile eines Pixels sammeln, damit es gleichmässig läuft
        var extra = 0;          // Schwung vom Scrollen, klingt langsam wieder ab
        boost = function (delta) {
          extra = Math.max(-40, Math.min(40, extra + delta * 0.12));
        };
        var pause = function (ms) { pausedUntil = Date.now() + ms; };
        slider.addEventListener('mouseenter', function () { factor = 0.4; });
        slider.addEventListener('mouseleave', function () { factor = 1; });
        slider.addEventListener('click', function (e) { if (e.target.closest('[data-slider-prev], [data-slider-next]')) pause(1200); });
        track.addEventListener('touchstart', function () { pause(3000); }, { passive: true });
        track.addEventListener('focusin', function () { pause(4000); });
        var run = function () {
          extra *= 0.94; // Schwung nimmt ab, bis wieder das normale Tempo gilt
          if (Math.abs(extra) < 0.05) extra = 0;
          if ((Date.now() > pausedUntil || extra !== 0) && !document.hidden) {
            rest += speed * factor + extra;
            var px = rest > 0 ? Math.floor(rest) : Math.ceil(rest);
            if (px !== 0) {
              rest -= px;
              track.style.scrollSnapType = 'none';
              track.style.scrollBehavior = 'auto';
              track.scrollLeft += px;
              keepLoop();
            }
          }
          requestAnimationFrame(run);
        };
        requestAnimationFrame(run);
      }

      // Projekt-Karussell: Maus über einem Pfeil = läuft von selbst weiter, solange die Maus dort bleibt
      if (slider.hasAttribute('data-slider-loop') && !slider.classList.contains('is-running')) {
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

  /* Animationen beim Scrollen: Blöcke blenden sanft ein, Linien zeichnen sich (nur mit Einstellung, ohne «Bewegung reduzieren») */
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (document.body.classList.contains('anim') && !reduceMotion && 'IntersectionObserver' in window) {
    var targets = document.querySelectorAll('.blocks > .block:not(.no-anim), .block-row > .block:not(.no-anim), .entry-meta, .site-footer');
    var revealIo = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        en.target.classList.add('is-in');
        revealIo.unobserve(en.target); // nur einmal einblenden
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    targets.forEach(function (t) {
      // Was beim Laden schon sichtbar ist (z. B. Hero), nicht ausblenden
      if (t.getBoundingClientRect().top < window.innerHeight * 0.9) return;
      if (t.querySelector('[data-collage]')) return; // Collage hat eine eigene Animation (Spalten fliegen beim Laden als Bänder ein)
      // Blöcke nebeneinander leicht nacheinander
      if (t.parentNode.classList.contains('block-row')) {
        t.style.setProperty('--reveal-delay', (Array.prototype.indexOf.call(t.parentNode.children, t) * 0.12) + 's');
      }
      t.classList.add('reveal');
      revealIo.observe(t);
    });
  }

  /*
   * Linien zeichnen sich beim Scrollen: Die Länge folgt der Position auf dem Bildschirm.
   * Eine Linie beginnt zu wachsen, wenn sie unten ins Bild kommt, und ist ganz, wenn sie etwa in der Mitte ist.
   */
  if (document.body.classList.contains('anim') && !reduceMotion) {
    var lines = Array.prototype.slice.call(document.querySelectorAll('.text-toggle, .site-footer'));
    if (lines.length) {
      document.body.classList.add('lines-scroll');
      var ticking2 = false;
      var drawLines = function () {
        ticking2 = false;
        var h = window.innerHeight;
        var atEnd = window.scrollY + h >= document.documentElement.scrollHeight - 2;
        lines.forEach(function (l) {
          var r = l.getBoundingClientRect();
          var p;
          if (l.classList.contains('site-footer')) {
            // Footer liegt ganz unten: ganz gezeichnet, sobald der Footer fast ganz sichtbar ist (oder am Seitenende)
            p = atEnd ? 1 : (h - r.top) / Math.max(1, Math.min(r.height * 0.9, h * 0.5));
          } else {
            p = (h - r.bottom) / (h * 0.5); // aufklappbare Texte: ganz, wenn die Linie etwa in der Mitte ist
          }
          l.style.setProperty('--line-p', Math.min(1, Math.max(0, p)).toFixed(3));
        });
      };
      window.addEventListener('scroll', function () {
        if (!ticking2) { ticking2 = true; requestAnimationFrame(drawLines); }
      }, { passive: true });
      window.addEventListener('resize', drawLines);
      drawLines();
    }
  }

  /* Collage: ruhig, ohne Bewegung. Auf dem Handy (2 Spalten) werden die Spalten 3 und 4 auf 1 und 2 verteilt. */
  document.querySelectorAll('[data-collage]').forEach(function (collage) {
    var cols = Array.prototype.slice.call(collage.querySelectorAll('.collage__col'));
    if (window.matchMedia('(max-width: 760px)').matches && cols.length > 2) {
      cols.slice(2).forEach(function (c, i) {
        // Beide Exemplare (Original und Kopie für den Loop) in die entsprechende Spalte 1 oder 2 verschieben
        var targets = cols[i % 2].querySelectorAll('.collage__track');
        c.querySelectorAll('.collage__track').forEach(function (t, k) {
          Array.prototype.slice.call(t.children).forEach(function (it) { targets[k].appendChild(it); });
        });
        c.remove();
      });
      collage.style.setProperty('--cols', 2);
      // Höhe der Spalten an die neue Anzahl Kacheln anpassen
      collage.querySelectorAll('.collage__col').forEach(function (c) { c.style.setProperty('--n', c.querySelector('.collage__track').children.length); });
    }
  });

  /* Kontakt-Knopf unten rechts: erscheint beim ersten Scrollen (auch auf kurzen Seiten, die gar nicht scrollen)
     und bleibt da. Versteckt nur, solange das Kontaktformular selbst zu sehen ist. */
  var floatContact = document.querySelector('[data-float-contact]');
  if (floatContact) {
    var nearEnd = false;
    var scrolled = window.scrollY > 0;
    var showFloat = function () {
      if (window.scrollY > 0) scrolled = true;
      floatContact.classList.toggle('is-visible', scrolled && !nearEnd);
    };
    var firstScroll = function () { scrolled = true; showFloat(); };
    window.addEventListener('wheel', firstScroll, { passive: true, once: true });
    window.addEventListener('touchmove', firstScroll, { passive: true, once: true });
    if ('IntersectionObserver' in window) {
      var seen = new Set();
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) { if (en.isIntersecting) seen.add(en.target); else seen.delete(en.target); });
        nearEnd = seen.size > 0;
        showFloat();
      });
      document.querySelectorAll('[data-contact]').forEach(function (el) { io.observe(el); });
    }
    window.addEventListener('scroll', showFloat, { passive: true });
    showFloat();
  }

  /* Kontaktformular: Die Rahmen der Felder zeichnen sich von selbst, kurz nachdem das Formular zu sehen ist
     (beim Laden oder, wenn es weiter unten steht, sobald man dorthin kommt). Die Felder starten versetzt. */
  if (document.body.classList.contains('anim') && !reduceMotion && 'IntersectionObserver' in window) {
    document.querySelectorAll('[data-contact]').forEach(function (form) {
      form.querySelectorAll('.contact__field input, .contact__field textarea').forEach(function (f, i) {
        f.style.setProperty('--draw-delay', (0.6 + i * 0.45) + 's'); // kurz warten, dann Name, E-Mail, Nachricht
        f.style.setProperty('--split', (f.offsetWidth / Math.max(1, f.offsetWidth + f.offsetHeight)).toFixed(3));
      });
      form.classList.add('contact--draw');
      var drawIo = new IntersectionObserver(function (entries) {
        if (!entries[0].isIntersecting) return;
        form.classList.add('is-drawn');
        drawIo.disconnect();
      }, { rootMargin: '0px 0px -10% 0px' });
      drawIo.observe(form);
    });
  }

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
