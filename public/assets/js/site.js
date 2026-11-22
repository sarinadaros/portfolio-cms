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

  /* Startseite: Herz-Intro bei jedem Laden */
  if (document.body.classList.contains('is-home') && document.body.classList.contains('anim')) {
    var intro = document.querySelector('[data-home-intro]');
    if (intro) {
      // Das Intro bleibt (unsichtbar) im HTML: site.css wartet damit den Start des Heros ab
      // Klick aufs Intro: sofort weiter
      intro.addEventListener('click', function () { intro.classList.add('is-leaving'); });
    }
  }

  /* Hero zuoberst auf der Seite: Bild genau bis zum unteren Bildschirmrand (site.css nutzt --hero-fit) */
  var fitHeroes = document.querySelectorAll('.blocks > .block--hero:first-child .hero-block__img');
  if (fitHeroes.length) {
    var fitHero = function () {
      fitHeroes.forEach(function (img) {
        var top = img.getBoundingClientRect().top + window.scrollY;
        img.style.setProperty('--hero-fit', Math.max(240, Math.round(window.innerHeight - top)) + 'px');
      });
    };
    fitHero();
    window.addEventListener('resize', fitHero);
  }

  /* Parallax (site.css «Parallax»): grosse Einzelbilder bewegen sich in ihrem Rahmen langsamer als die Seite,
     die Box im Hero (mit «Animation») etwas schneller. Gemessen wird, wie weit ein Element von der
     Bildschirmmitte entfernt ist (-1 oben draussen, 0 Mitte, 1 unten draussen). Auf dem Handy halb so stark. */
  var parFrames = document.querySelectorAll('.parallax');
  var parBoxes = document.querySelectorAll('.hero-block--parallax');
  if ((parFrames.length || parBoxes.length) && document.body.classList.contains('anim') && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    var narrow = window.matchMedia('(max-width: 800px)');
    var parPos = function (rect) {
      var p = (rect.top + rect.height / 2 - window.innerHeight / 2) / ((window.innerHeight + rect.height) / 2);
      return Math.max(-1, Math.min(1, p));
    };
    var parallax = function () {
      var k = narrow.matches ? 0.5 : 1;
      parFrames.forEach(function (frame) {
        var rect = frame.getBoundingClientRect();
        if (rect.bottom < 0 || rect.top > window.innerHeight) return; // nicht im Bild
        // höchstens so weit, wie die Vergrösserung (--par-zoom in site.css) oben und unten Platz lässt
        var room = ((parseFloat(getComputedStyle(frame).getPropertyValue('--par-zoom')) || 1.15) - 1) / 2 * 0.95;
        frame.style.setProperty('--par', (-parPos(rect) * rect.height * room * k).toFixed(1) + 'px');
      });
      parBoxes.forEach(function (hero) {
        var rect = hero.getBoundingClientRect();
        if (rect.bottom < 0 || rect.top > window.innerHeight) return;
        hero.style.setProperty('--par-box', (parPos(rect) * 80 * k).toFixed(1) + 'px');
      });
    };
    var parTick = false;
    window.addEventListener('scroll', function () {
      if (!parTick) { parTick = true; requestAnimationFrame(function () { parTick = false; parallax(); }); }
    }, { passive: true });
    window.addEventListener('resize', parallax);
    window.addEventListener('load', parallax);
    parallax();
  }

  /* Nächstes Projekt: die Linien zeichnen sich, sobald der Bereich zur Hälfte zu sehen ist (site.css «is-drawn») */
  var nextProject = document.querySelector('[data-next-project]');
  if (nextProject) {
    if ('IntersectionObserver' in window) {
      var nextIo = new IntersectionObserver(function (entries) {
        if (!entries[0].isIntersecting) return;
        nextProject.classList.add('is-drawn');
        nextIo.disconnect();
      }, { threshold: 0.5 });
      nextIo.observe(nextProject);
    } else {
      nextProject.classList.add('is-drawn');
    }
  }

  /* Animationen beim Scrollen: Blöcke blenden sanft ein, Linien zeichnen sich (nur mit Einstellung, ohne «Bewegung reduzieren») */
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (document.body.classList.contains('anim') && !reduceMotion && 'IntersectionObserver' in window) {
    var targets = document.querySelectorAll('.entry-head, .blocks > .block:not(.no-anim), .block-row > .block:not(.no-anim), .entry-meta, .site-footer');
    // Beim Laden erscheinen nur Blöcke in der oberen Bildschirmhälfte. Alles darunter wartet aufs erste Scrollen,
    // auch wenn es schon knapp zu sehen ist (z. B. «Was ich mache» auf «Über mich»).
    // Seiten, die gar nicht scrollen, zeigen alles gleich.
    var scrolledOnce = window.scrollY > 0 || document.documentElement.scrollHeight <= window.innerHeight + 2;
    var waiting = [];
    var showBlock = function (t) {
      revealIo.unobserve(t); // nur einmal einblenden
      // Bilder erst fertig laden lassen, sonst gleitet eine leere Fläche herein und das Foto springt nach
      // (wirkt wie Stocken, v. a. auf dem Handy). Höchstens 0,8 Sekunden warten.
      var imgs = Array.prototype.filter.call(t.querySelectorAll('img'), function (img) { return !img.complete; });
      if (!imgs.length || !('decode' in imgs[0])) { t.classList.add('is-in'); return; }
      imgs.forEach(function (img) { img.loading = 'eager'; });
      var go = function () { t.classList.add('is-in'); };
      var timer = setTimeout(go, 800);
      Promise.all(imgs.map(function (img) { return img.decode().catch(function () {}); })).then(function () { clearTimeout(timer); go(); });
    };
    var revealIo = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        if (!scrolledOnce && !en.target.hasAttribute('data-first-view')) { waiting.push(en.target); return; }
        showBlock(en.target);
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    var firstScrollReveal = function () {
      scrolledOnce = true;
      waiting.forEach(function (t, i) { t.style.setProperty('--reveal-delay', (i * 0.12) + 's'); showBlock(t); });
      waiting = [];
      window.removeEventListener('scroll', firstScrollReveal);
    };
    if (!scrolledOnce) window.addEventListener('scroll', firstScrollReveal, { passive: true });
    var firstView = 0; // Blöcke in der oberen Hälfte blenden beim Laden kurz nacheinander ein
    // Auf dem Handy alles, was beim Laden schon zu sehen ist (sonst wirkt die Seite unter Titel und Banner leer)
    var firstViewPart = window.matchMedia('(max-width: 800px)').matches ? 1 : 0.5;
    targets.forEach(function (t) {
      if (t.querySelector('[data-collage]')) return; // Collage hat eine eigene Animation (Spalten fliegen beim Laden als Bänder ein)
      if (t.querySelector('.hero-block--parallax')) return; // Hero mit eigener Animation
      if (t.getBoundingClientRect().top < window.innerHeight * firstViewPart) {
        t.setAttribute('data-first-view', '');
        t.style.setProperty('--reveal-delay', (firstView * 0.12) + 's');
        firstView++;
      } else if (t.parentNode.classList.contains('block-row')) {
        // Blöcke nebeneinander leicht nacheinander
        t.style.setProperty('--reveal-delay', (Array.prototype.indexOf.call(t.parentNode.children, t) * 0.12) + 's');
      }
      t.classList.add('reveal');
      revealIo.observe(t);
    });
  }
  // Ab hier steuern «reveal» und «is-in» das Einblenden (site.css versteckt die Blöcke vorher schon)
  document.documentElement.classList.add('reveal-ready');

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

  /*
   * Ein Element sanft in die Bildschirmmitte holen (selbst animiert, nicht «smooth» vom Browser,
   * weil weitere Scroll-Bewegungen das sonst sofort abbrechen). Gibt false zurück, wenn es schon mittig ist.
   */
  var gliding = false;
  // Ziel-Position, damit der Bereich von «topEl» (z. B. die Trennlinie) bis zum Ende von «el» mittig steht
  var centerTarget = function (el, topEl) {
    var box = el.getBoundingClientRect();
    var top = topEl ? Math.min(topEl.getBoundingClientRect().top, box.top) : box.top;
    var max = document.documentElement.scrollHeight - window.innerHeight;
    // Passt alles auf den Bildschirm: mittig. Sonst die Linie oben ins Bild, damit sie sichtbar bleibt.
    var y = box.bottom - top <= window.innerHeight - 32
      ? (top + box.bottom) / 2 - window.innerHeight / 2
      : top - 16;
    return Math.max(0, Math.min(max, window.scrollY + y));
  };
  var glideTo = function (to) {
    var from = window.scrollY;
    if (Math.abs(to - from) <= 20) return false;
    gliding = true;
    var start = performance.now();
    var step = function (now) {
      var t = Math.min(1, (now - start) / 700);
      var ease = t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
      window.scrollTo(0, from + (to - from) * ease);
      if (t < 1) requestAnimationFrame(step); else gliding = false;
    };
    requestAnimationFrame(step);
    return true;
  };
  // Element mittig holen; steht direkt davor eine Trennlinie, bleibt sie mit im Bild
  var centerOnScreen = function (el) {
    var block = el.closest('.block');
    var prev = block && block.previousElementSibling;
    var line = prev && prev.classList.contains('block--divider') ? prev : null;
    return glideTo(centerTarget(el, line));
  };

  /* Herz auf der Trennlinie: erster Klick holt den nächsten Block (z. B. die Projekte) samt Linie in die Bildschirmmitte,
     steht er schon dort, fährt ein weiterer Klick wieder ganz nach oben */
  document.querySelectorAll('[data-divider-next]').forEach(function (button) {
    button.addEventListener('click', function () {
      var section = button.closest('.block');
      var next = section && section.nextElementSibling;
      if (!next) return;
      var collage = next.querySelector('[data-collage]');
      if (!centerOnScreen(collage || next)) glideTo(0); // schon mittig: wieder nach oben
    });
  });

  /*
   * Collage als Spur im Slalom: Alle Kacheln (Projekte, zum Schluss «Dein Projekt?») liegen hintereinander auf einer Spur.
   * Die Spur läuft durch die Spalten: in Spalte 1 nach oben, in Spalte 2 nach unten, in Spalte 3 nach oben usw.
   * Reihenfolge wie in der Übersicht im Admin: Projekt 1 zieht vorne, die anderen folgen, zum Schluss «Dein Projekt?». Jede Kachel kommt nur einmal vor; beim Wechsel in die nächste Spalte ist sie kurz geteilt.
   * Jede Spalte enthält dafür eine unsichtbare Kopie aller Kacheln, gezeigt wird nur, was gerade in der Spalte liegt.
   * Die Spur rückt in ruhigen Schritten weiter (ein Platz, dann Pause); im Stand sind alle Kacheln ganz zu sehen.
   * Bewegt man die Maus darüber, wartet sie mit dem nächsten Schritt. Scrollen bewegt ganz normal die Seite.
   * Ohne Animation («Bewegung reduzieren» oder Einstellung aus) bleibt die ruhige Collage aus blocks.php.
   */
  document.querySelectorAll('[data-collage]').forEach(function (collage) {
    var cols = Array.prototype.slice.call(collage.querySelectorAll('.collage__col'));
    // Reihenfolge lesen: Kachel k steht in Spalte k % Spalten, Zeile k / Spalten
    var seq = [];
    for (var row = 0, found = true; found; row++) {
      found = false;
      cols.forEach(function (c) {
        var tile = c.querySelector('.collage__track').children[row];
        if (tile) { seq.push(tile); found = true; }
      });
    }
    var seqAll = seq.slice();

    /* Filter nach Kategorie: klein über die Trennlinie davor setzen (falls vorhanden). «Dein Projekt?» bleibt immer. */
    // f = Auswahl { cat: [...], client: [...], year: [...] } (leer = alle). Innerhalb einer Gruppe genügt eines
    // der Angekreuzten, über die Gruppen hinweg muss jede Gruppe passen. «Dein Projekt?» bleibt immer.
    var matches = function (tile, f) {
      if (!tile.hasAttribute('data-cats')) return true;
      var cats = tile.getAttribute('data-cats').split(' ');
      if (f.cat && f.cat.length && !f.cat.some(function (c) { return cats.indexOf(c) >= 0; })) return false;
      if (f.client && f.client.length && f.client.indexOf(tile.getAttribute('data-client')) < 0) return false;
      if (f.year && f.year.length && f.year.indexOf(tile.getAttribute('data-year')) < 0) return false;
      return true;
    };
    var onFilter = function (f) { // ruhige Collage: nicht passende Kacheln ausblenden
      seqAll.forEach(function (tile) { tile.style.display = matches(tile, f) ? '' : 'none'; });
    };
    // Anzahl Projekte und Filter als Infozeile auf die Trennlinie davor setzen:
    // links «Animation anhalten» (weiter unten, nur wenn die Spur läuft), Mitte Herz, rechts «11 Projekte · Filter»
    var section = collage.closest('.block');
    var countEl = section && section.querySelector('[data-project-count]');
    var bar = section && section.querySelector('[data-project-filter]');
    var prev = section && section.previousElementSibling;
    var holder = null;
    // nur wenn bei der Trennlinie «Anzahl und Filter» gewählt ist
    if (prev && prev.classList.contains('block--divider') && prev.querySelector('[data-divider-filter]')) {
      holder = prev.querySelector('.divider-icon');
      if (!holder) { // Trennlinie ohne Herz: Linie einpacken, damit die Infozeile darüber stehen kann
        var hr = prev.querySelector('.divider');
        holder = document.createElement('div');
        holder.className = 'divider-icon divider-icon--plain';
        hr.parentNode.insertBefore(holder, hr);
        holder.appendChild(hr);
      }
      var meta = document.createElement('div'); // rechts: Anzahl und Filter nebeneinander
      meta.className = 'project-meta';
      if (countEl) meta.appendChild(countEl);
      if (bar) meta.appendChild(bar);
      holder.appendChild(meta);
      holder.classList.add('has-filter');
    }
    // Anzahl beim Filtern mitzählen («Dein Projekt?» zählt nicht)
    var updateCount = function (f) {
      if (!countEl) return;
      var n = seqAll.filter(function (t) { return t.hasAttribute('data-cats') && matches(t, f); }).length;
      countEl.textContent = (n === 1 ? countEl.dataset.one : countEl.dataset.many).replace('%d', n);
    };
    if (bar) {
      // Knopf «Filter» öffnet die Seitenleiste von rechts (site.css «is-open»). Sie hängt am Ende der Seite,
      // damit sie über allem liegt. Esc, × oder ein Klick auf die abgedunkelte Seite schliessen sie.
      var toggle = bar.querySelector('.project-filter__toggle');
      var drawer = bar.querySelector('.project-filter__drawer');
      var label = bar.querySelector('[data-filter-label]');
      var done = drawer.querySelector('[data-filter-done]');
      var baseLabel = label.textContent;
      document.body.appendChild(drawer);
      var closeTimer = null;
      var open = function (yes) {
        clearTimeout(closeTimer);
        toggle.setAttribute('aria-expanded', yes ? 'true' : 'false');
        if (yes) {
          drawer.hidden = false;
          void drawer.offsetWidth; // erst sichtbar machen, dann hereingleiten lassen
          drawer.classList.add('is-open');
          document.documentElement.style.overflow = 'hidden'; // Seite dahinter scrollt nicht mit
          drawer.querySelector('.project-filter__close').focus();
        } else {
          drawer.classList.remove('is-open');
          document.documentElement.style.overflow = '';
          closeTimer = setTimeout(function () { drawer.hidden = true; }, reduceMotion ? 0 : 500);
          toggle.focus();
        }
      };
      toggle.addEventListener('click', function () { open(true); });
      drawer.querySelectorAll('[data-filter-close]').forEach(function (el) { el.addEventListener('click', function () { open(false); }); });
      done.addEventListener('click', function () { open(false); });
      document.addEventListener('keydown', function (e) {
        if (drawer.hidden) return;
        if (e.key === 'Escape') { open(false); return; }
        // Tab bleibt in der Leiste
        if (e.key === 'Tab') {
          var items = drawer.querySelectorAll('button, input');
          var first = items[0];
          var last = items[items.length - 1];
          if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
          else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
      });
      // Jedes Häkchen filtert sofort
      var apply = function () {
        var f = { cat: [], client: [], year: [] };
        var active = 0;
        drawer.querySelectorAll('[data-filter-key]:checked').forEach(function (box) {
          f[box.getAttribute('data-filter-key')].push(box.value);
          active++;
        });
        label.textContent = baseLabel + (active ? ' (' + active + ')' : ''); // z. B. «Filter (2)»
        // Anzahl auch bei jeder Gruppe, z. B. «Kategorie (2)»
        drawer.querySelectorAll('[data-group-label]').forEach(function (name) {
          var n = name.parentNode.querySelectorAll('input:checked').length;
          name.textContent = name.getAttribute('data-group-label') + (n ? ' (' + n + ')' : '');
        });
        // Knopf unten: «4 Projekte anzeigen»
        var count = seqAll.filter(function (t) { return t.hasAttribute('data-cats') && matches(t, f); }).length;
        done.textContent = (count === 1 ? done.dataset.one : done.dataset.many).replace('%d', count);
        updateCount(f);
        onFilter(f);
      };
      drawer.addEventListener('change', apply);
      // Zurücksetzen: alle Häkchen weg, Leiste bleibt offen
      drawer.querySelector('[data-filter-clear]').addEventListener('click', function () {
        drawer.querySelectorAll('[data-filter-key]').forEach(function (box) { box.checked = false; });
        apply();
      });
      var startCount = seqAll.filter(function (t) { return t.hasAttribute('data-cats'); }).length;
      done.textContent = (startCount === 1 ? done.dataset.one : done.dataset.many).replace('%d', startCount);
    }

    var mobile = window.matchMedia('(max-width: 760px)');
    // Handy: ruhiges Raster mit 2 Spalten ohne Bewegung (die Spur lohnt sich nur auf grossen Bildschirmen)
    if (!document.body.classList.contains('anim') || reduceMotion || !seq.length || mobile.matches) {
      if (mobile.matches && cols.length > 2) { // ohne Animation auf dem Handy: einfach auf 2 Spalten verteilen
        cols.slice(2).forEach(function (c) { c.remove(); });
        cols.slice(0, 2).forEach(function (c, ci) {
          c.querySelector('.collage__track').replaceChildren.apply(c.querySelector('.collage__track'), seq.filter(function (t, k) { return k % 2 === ci; }));
          c.style.setProperty('--n', Math.ceil(seq.length / 2));
        });
        collage.style.setProperty('--cols', 2);
      }
      return;
    }

    // Plätze in den Spalten: versetzte Höhen (Gewicht pro Platz). Die Kacheln wandern von Platz zu Platz
    // und nehmen dabei die Grösse des Platzes an. Im Stand liegt jede Kachel ganz auf einem Platz.
    var weights = [0.8, 1.25, 0.95, 1.1, 1.3, 0.8, 1.15, 0.85, 0.9, 0.95, 0.8, 1.15];
    var PAUSE = 2.5; // Sekunden Stillstand zwischen zwei Schritten
    var STEP = 4.5; // Sekunden für einen Schritt von selbst: sanft los, sanft abbremsen (wie ruhiges Atmen)
    var tween = null; // laufender Schritt: von, nach, Start, Dauer
    var RAMP = 0.25; // Anteil zum Anfahren und Abbremsen
    var glideCurve = function (t) {
      var v = 1 / (1 - RAMP); // Tempo in der gleichmässigen Mitte
      var up = function (x) { return v * (x / 2 - RAMP / (2 * Math.PI) * Math.sin(Math.PI * x / RAMP)); };
      if (t < RAMP) return up(t);
      if (t > 1 - RAMP) return 1 - up(1 - t);
      return v * (RAMP / 2 + t - RAMP);
    };
    var goTo = function (to, seconds) {
      tween = { from: offset, to: to, start: performance.now(), dur: seconds * 1000 };
      target = to;
    };

    // Liste der Links für Screenreader und Tastatur (wird bei jedem Aufbau neu gefüllt)
    var list = document.createElement('ul');
    list.className = 'sr-only collage__a11y';

    var lanes = [];
    var slots = []; // je Platz: Spalte, Lage (y) und Höhe
    var laneH = 0;
    var gap = 0;
    var offset = 0; // aktuelle Stellung der Spur (in Plätzen)
    var target = 0; // Ziel-Stellung (ganze Zahl = alle Kacheln ganz sichtbar)
    var rest = 0; // Sekunden seit dem letzten Stillstand

    // Scrollen über der Collage scrollt ganz normal die Seite; die Spur läuft von selbst weiter
    // Bewegt man die Maus über der Collage, wartet die Spur mit dem nächsten Schritt (damit man in Ruhe klicken kann);
    // ruht die Maus, läuft sie nach der Pause weiter
    collage.addEventListener('mousemove', function () { rest = 0; });

    // Plätze berechnen: Spalten gleich hoch, Kacheln verteilt (die ersten Spalten bekommen bei Rest eine mehr)
    var layout = function () {
      var n = lanes.length;
      var len = seq.length;
      var width = lanes[0].el.clientWidth;
      gap = parseFloat(getComputedStyle(collage).columnGap) || 0;
      var rows = Math.ceil(len / n);
      laneH = rows * width * 1.5 + (rows - 1) * gap; // so hoch wie möglich: grosse Bilder bis Hochformat 2:3, die Seite scrollt dafür
      // Gewichte je Spalte; keine Kachel höher als 2:3 (sonst die ganze Collage etwas niedriger machen)
      var laneWeights = [];
      for (var c0 = 0; c0 < n; c0++) {
        var cnt = Math.floor(len / n) + (c0 < len % n ? 1 : 0);
        var w0 = [];
        for (var k0 = 0; k0 < cnt; k0++) w0.push(weights[(c0 * 3 + k0) % weights.length]);
        laneWeights.push(w0);
        var s0 = w0.reduce(function (a, b) { return a + b; }, 0);
        laneH = Math.min(laneH, width * 1.5 * s0 / Math.max.apply(null, w0) + (cnt - 1) * gap);
      }
      slots = [];
      for (var c = 0; c < n; c++) {
        var count = laneWeights[c].length;
        var ws = laneWeights[c];
        var sum = ws.reduce(function (a, b) { return a + b; }, 0);
        var free = laneH - (count - 1) * gap;
        var heights = ws.map(function (w) { return free * w / sum; });
        // Reihenfolge auf der Spur: gerade Spalten von oben nach unten, ungerade von unten nach oben (Slalom)
        var tops = [];
        var y = 0;
        heights.forEach(function (h) { tops.push(y); y += h + gap; });
        var order = heights.map(function (h, k) { return { lane: c, y: tops[k], h: h }; });
        if (c % 2 === 1) order.reverse();
        slots = slots.concat(order);
        lanes[c].el.style.height = laneH + 'px';
      }
    };

    var build = function () {
      var n = Math.min(cols.length, seq.length);
      collage.replaceChildren();
      collage.classList.add('collage--slalom');
      collage.style.setProperty('--cols', n);
      lanes = [];
      for (var c = 0; c < n; c++) {
        var lane = document.createElement('div');
        lane.className = 'collage__col';
        lane.style.setProperty('--i', c);
        var copies = seq.map(function (tile) {
          var copy = tile.cloneNode(true);
          copy.setAttribute('aria-hidden', 'true');
          copy.setAttribute('tabindex', '-1');
          lane.appendChild(copy);
          return copy;
        });
        collage.appendChild(lane);
        lanes.push({ el: lane, tiles: copies });
      }
      list.replaceChildren();
      seq.forEach(function (tile) {
        var li = document.createElement('li');
        var a = document.createElement('a');
        a.href = tile.getAttribute('href');
        a.textContent = tile.textContent.trim();
        li.appendChild(a);
        list.appendChild(li);
      });
      collage.appendChild(list);
      layout();
    };

    // Filter in der Spur: kurz ausblenden, mit den passenden Kacheln neu aufbauen (die Spalten fliegen wieder ein)
    onFilter = function (f) {
      collage.classList.add('is-switching');
      setTimeout(function () {
        seq = seqAll.filter(function (tile) { return matches(tile, f); });
        offset = target = rest = 0;
        tween = null;
        build();
        collage.classList.remove('is-switching');
      }, 300);
    };

    // Richtung der Spur in einer Spalte: gerade Spalten laufen auf der Spur nach unten, ungerade nach oben
    var laneDir = function (lane) { return lane % 2 === 0 ? 1 : -1; };

    /* Knopf «Animation anhalten / abspielen»: links auf der Trennlinie (sonst direkt über der Collage).
       Angehalten bleibt die Spur stehen; ein Schritt, der gerade läuft, gleitet noch zu Ende (Kacheln ganz sichtbar). */
    var paused = false;
    var pauseBtn = document.createElement('button');
    pauseBtn.type = 'button';
    pauseBtn.className = 'collage-pause';
    var ICON_PAUSE = '<path d="M3 1v10M9 1v10" stroke="currentColor" stroke-width="1.4"/>';
    var ICON_PLAY = '<path d="M3 1l7 5-7 5z" fill="currentColor"/>';
    var setPaused = function (yes) {
      paused = yes;
      pauseBtn.setAttribute('aria-pressed', yes ? 'true' : 'false');
      pauseBtn.innerHTML = '<svg viewBox="0 0 12 12" aria-hidden="true">' + (yes ? ICON_PLAY : ICON_PAUSE) + '</svg>';
      var text = document.createElement('span');
      text.textContent = yes ? collage.dataset.play : collage.dataset.pause;
      pauseBtn.appendChild(text);
      rest = 0;
    };
    setPaused(false);
    pauseBtn.addEventListener('click', function () { setPaused(!paused); });
    if (holder) holder.appendChild(pauseBtn);
    else collage.parentNode.insertBefore(pauseBtn, collage);

    var last = 0;
    var frame = function (now) {
      var dt = last ? Math.min(0.1, (now - last) / 1000) : 0;
      last = now;
      var len = seq.length;
      if (tween) {
        // Schritt: im ersten Viertel sanft anfahren, dann gleichmässig gleiten, im letzten Viertel sanft abbremsen.
        // So startet und endet es ohne Ruck und ist in der Mitte nicht schneller als nötig.
        var k = Math.min(1, (now - tween.start) / tween.dur);
        offset = tween.from + (tween.to - tween.from) * glideCurve(k);
        if (k >= 1) { offset = tween.to; tween = null; rest = 0; }
      } else {
        // Von selbst: nach der Pause einen Schritt weiter (wartet, solange man die Maus über der Collage bewegt)
        if (!paused) rest += dt;
        if (rest > PAUSE) goTo(target + 1, STEP);
      }
      seq.forEach(function (t, i) {
        // Projekt 1 zieht vorne: Stellung auf der Spur sinkt, wenn die Spur weiterrückt
        var p = (((i - offset) % len) + len) % len;
        var a = Math.floor(p);
        var f = p - a;
        var A = slots[a];
        var B = slots[(a + 1) % len];
        var show = {}; // Spalte -> [y, h, Deckkraft]
        if (A.lane === B.lane && a + 1 < len) {
          // innerhalb einer Spalte: Lage und Grösse weich zwischen den beiden Plätzen
          // (die Nachbarn tun dasselbe, darum bleibt der Abstand immer gleich und nichts überlappt)
          show[A.lane] = [A.y + (B.y - A.y) * f, A.h + (B.h - A.h) * f, 1];
        } else {
          // Wechsel in die nächste Spalte (Kurve): aus der einen hinaus, in die andere hinein.
          // In jeder Spalte mit der Grösse des dortigen Platzes, damit es nicht mit den Nachbarn überlappt.
          // Vom Ende der Spur zurück an den Anfang (liegt nicht daneben): sanft aus- und einblenden statt springen.
          var wrap = a + 1 >= len;
          show[A.lane] = [A.y + laneDir(A.lane) * f * (A.h + gap), A.h, wrap ? 1 - f : 1];
          if (f > 0) show[B.lane] = [B.y - laneDir(B.lane) * (1 - f) * (B.h + gap), B.h, wrap ? f : 1];
        }
        lanes.forEach(function (lane, c) {
          var tile = lane.tiles[i];
          var g = show[c];
          tile.style.visibility = g ? '' : 'hidden';
          if (g) {
            tile.style.height = g[1].toFixed(2) + 'px';
            tile.style.transform = 'translateY(' + g[0].toFixed(2) + 'px)';
            tile.style.opacity = g[2] < 1 ? g[2].toFixed(3) : '';
          }
        });
      });
      requestAnimationFrame(frame);
    };

    build();
    requestAnimationFrame(frame);
    window.addEventListener('resize', function () { if (lanes.length) layout(); });
    mobile.addEventListener('change', function () { location.reload(); }); // Fenster auf Handy-Grösse: ruhiges Raster laden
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
        f.style.setProperty('--draw-delay', (0.15 + i * 0.3) + 's'); // ganz kurz warten, dann Name, E-Mail, Nachricht
        f.style.setProperty('--split', (f.offsetWidth / Math.max(1, f.offsetWidth + f.offsetHeight)).toFixed(3));
      });
      form.classList.add('contact--draw');
      var drawIo = new IntersectionObserver(function (entries) {
        if (!entries[0].isIntersecting) return;
        form.classList.add('is-drawn');
        drawIo.disconnect();
      });
      drawIo.observe(form);
    });
  }

  /* Testimonial: Beim ersten Erscheinen zeichnet sich der Rahmen (zwei Striche treffen sich unten rechts, wie im
     Kontaktformular), das Foto blendet ein und wird leicht grösser, danach erscheint das Zitat.
     Mehrere Testimonials als Slider: alle zusammen beim ersten Erscheinen des Sliders, nicht bei jedem Blättern. */
  if (document.body.classList.contains('anim') && !reduceMotion && 'IntersectionObserver' in window) {
    var drawTargets = [];
    document.querySelectorAll('.testimonial').forEach(function (box) {
      box.style.setProperty('--split', (box.offsetWidth / Math.max(1, box.offsetWidth + box.offsetHeight)).toFixed(3));
      box.classList.add('testimonial--draw');
      var target = box.closest('.slider') || box;
      if (drawTargets.indexOf(target) < 0) drawTargets.push(target);
    });
    var testimonialIo = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        var boxes = en.target.classList.contains('testimonial') ? [en.target] : en.target.querySelectorAll('.testimonial');
        Array.prototype.forEach.call(boxes, function (b) { b.classList.add('is-drawn'); });
        testimonialIo.unobserve(en.target);
      });
    }, { rootMargin: '0px 0px -15% 0px' });
    drawTargets.forEach(function (t) { testimonialIo.observe(t); });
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

  /* Loop-Videos: Knopf unten rechts schaltet den Ton ein und aus. Über «document», damit es auch bei
     Videos im Slider klappt, die site.js für die Endlos-Schleife kopiert. Ton an bei einem Video = alle anderen leise. */
  document.querySelectorAll('[data-video-sound]').forEach(function (b) { b.hidden = false; });
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-video-sound]');
    if (!btn) return;
    var video = btn.parentNode.querySelector('video');
    var on = video.muted;
    document.querySelectorAll('[data-video-sound]').forEach(function (other) {
      var v = other.parentNode.querySelector('video');
      var yes = other === btn ? on : false;
      v.muted = !yes;
      other.setAttribute('aria-pressed', yes ? 'true' : 'false');
      other.setAttribute('aria-label', yes ? other.dataset.off : other.dataset.on);
    });
    if (on) video.play().catch(function () {});
  });

  /* Handy und Tablet (ohne Maus): Projektkacheln wie zwei Klicks. Erstes Antippen zeigt den Titel
     in der Akzentfarbe (Klasse «is-tapped», sieht aus wie das Darüberfahren), zweites Antippen öffnet das Projekt.
     Antippen woanders blendet den Titel wieder aus. Die Kachel «Dein Projekt?» öffnet sofort. */
  if (window.matchMedia('(hover: none)').matches) {
    var tapped = null;
    document.addEventListener('click', function (e) {
      var tile = e.target.closest('.collage__item:not(.collage__item--cta), .gallery__item--link');
      if (tile && tile !== tapped) {
        e.preventDefault();
        if (tapped) tapped.classList.remove('is-tapped');
        tapped = tile;
        tile.classList.add('is-tapped');
        return;
      }
      if (!tile && tapped) {
        tapped.classList.remove('is-tapped');
        tapped = null;
      }
    });
  }
})();
