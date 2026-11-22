/* Gemeinsame Helfer für alle Admin-Seiten */
(function () {
  'use strict';
  var CMS = window.CMS || (window.CMS = {});
  // Grundwerte (Adresse, CSRF-Token, Englisch an/aus) aus admin/_layout.php
  var config = document.getElementById('cms-config');
  if (config) Object.assign(CMS, JSON.parse(config.textContent));

  if (!CMS.en) document.body.classList.add('no-en');

  /** Anfrage an admin/api.php */
  CMS.api = function (action, data, method) {
    method = method || (data ? 'POST' : 'GET');
    var url = CMS.base + '/admin/api.php?action=' + encodeURIComponent(action);
    var opts = { method: method, headers: { 'X-CSRF-Token': CMS.csrf }, credentials: 'same-origin' };
    if (method === 'GET' && data) {
      url += '&' + new URLSearchParams(data).toString();
    } else if (data) {
      var fd = data instanceof FormData ? data : new FormData();
      if (!(data instanceof FormData)) {
        Object.keys(data).forEach(function (k) {
          var v = data[k];
          if (Array.isArray(v)) v.forEach(function (x) { fd.append(k + '[]', x); });
          else fd.append(k, v === null || v === undefined ? '' : v);
        });
      }
      opts.body = fd;
    }
    return fetch(url, opts).then(function (res) {
      return res.text().then(function (text) {
        var json;
        try { json = JSON.parse(text); } catch (e) { json = { error: text.slice(0, 200) || 'Unerwartete Antwort vom Server.' }; }
        if (!res.ok || json.error) throw new Error(json.error || ('Fehler ' + res.status));
        return json;
      });
    });
  };

  /** Datei hochladen mit Fortschritt */
  CMS.upload = function (file, folderId, onProgress) {
    return new Promise(function (resolve, reject) {
      var fd = new FormData();
      fd.append('file', file);
      fd.append('folder_id', folderId || '');
      var xhr = new XMLHttpRequest();
      xhr.open('POST', CMS.base + '/admin/api.php?action=upload');
      xhr.setRequestHeader('X-CSRF-Token', CMS.csrf);
      xhr.upload.onprogress = function (e) {
        if (e.lengthComputable && onProgress) onProgress(e.loaded / e.total);
      };
      xhr.onload = function () {
        var json;
        try { json = JSON.parse(xhr.responseText); } catch (e) {
          json = { error: xhr.status === 413 ? 'Datei zu gross für den Server.' : 'Upload fehlgeschlagen (' + xhr.status + ').' };
        }
        if (xhr.status >= 400 || json.error) reject(new Error(json.error || 'Upload fehlgeschlagen.'));
        else resolve(json.item);
      };
      xhr.onerror = function () { reject(new Error('Verbindung unterbrochen.')); };
      xhr.send(fd);
    });
  };

  CMS.el = function (tag, attrs, children) {
    var el = document.createElement(tag);
    if (attrs) {
      Object.keys(attrs).forEach(function (k) {
        var v = attrs[k];
        if (v === null || v === undefined || v === false) return;
        if (k === 'class') el.className = v;
        else if (k === 'text') el.textContent = v;
        else if (k === 'html') el.innerHTML = v;
        else if (k.slice(0, 2) === 'on') el.addEventListener(k.slice(2), v);
        else if (v === true) el.setAttribute(k, '');
        else el.setAttribute(k, v);
      });
    }
    (children || []).forEach(function (c) {
      if (c === null || c === undefined || c === false) return;
      el.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
    });
    return el;
  };

  CMS.toast = function (message, type) {
    var t = CMS.el('div', { class: 'flash flash--' + (type || 'ok'), role: 'status', text: message });
    t.style.cssText = 'position:fixed;right:1rem;bottom:1rem;z-index:999;margin:0;box-shadow:0 6px 24px rgb(0 0 0 / .15)';
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, type === 'error' ? 6000 : 2500);
  };

  /** Textfelder wachsen mit dem Inhalt */
  CMS.autosize = function (ta) {
    var fit = function () { ta.style.height = 'auto'; ta.style.height = ta.scrollHeight + 'px'; };
    ta.addEventListener('input', fit);
    requestAnimationFrame(fit);
  };
  document.querySelectorAll('textarea[data-autosize]').forEach(CMS.autosize);

  /* Seitenleiste auf dem Handy */
  document.querySelectorAll('[data-sidebar-toggle]').forEach(function (b) {
    b.addEventListener('click', function () { document.body.classList.toggle('sidebar-open'); });
  });

  /*
   * Rückfrage direkt im CMS (statt Browser-Fenster): blendet neben dem Knopf
   * «Frage · Löschen · Abbrechen» ein. onYes wird nur nach «Löschen» ausgeführt.
   */
  CMS.confirmInline = function (anchor, message, onYes, yesLabel) {
    document.querySelectorAll('.inline-confirm').forEach(function (bar) { bar.remove(); });
    var bar = CMS.el('span', { class: 'inline-confirm', role: 'alert' }, [
      CMS.el('span', { text: message }),
      CMS.el('button', { type: 'button', class: 'btn btn--small btn--danger', text: yesLabel || 'Löschen', onclick: function () {
        bar.remove();
        onYes();
      } }),
      CMS.el('button', { type: 'button', class: 'btn btn--small btn--ghost', 'data-cancel': '', text: 'Abbrechen', onclick: function () {
        bar.remove();
        anchor.focus();
      } })
    ]);
    bar.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { bar.remove(); anchor.focus(); }
    });
    anchor.insertAdjacentElement('afterend', bar);
    bar.querySelector('[data-cancel]').focus();
  };

  /* Knöpfe mit data-confirm (z. B. Papierkorb, Kategorie löschen): erst nach «Löschen» wirklich absenden */
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-confirm]');
    if (!b) return;
    if (b.getAttribute('data-confirmed') === '1') {
      b.removeAttribute('data-confirmed');
      return; // bestätigt: normal weiter
    }
    e.preventDefault();
    e.stopImmediatePropagation();
    CMS.confirmInline(b, b.getAttribute('data-confirm'), function () {
      b.setAttribute('data-confirmed', '1');
      b.click(); // nochmals klicken, jetzt bestätigt (Formular wird mit diesem Knopf abgeschickt)
    });
  }, true);

  /* Meldungen nach einiger Zeit ausblenden */
  document.querySelectorAll('.content ~ .flash, .main > .flash').forEach(function (f) {
    if (!f.classList.contains('flash--error') && !f.classList.contains('flash--warn')) {
      setTimeout(function () { f.style.transition = 'opacity .4s'; f.style.opacity = '0'; setTimeout(function () { f.remove(); }, 400); }, 3500);
    }
  });

  /** Einfaches Sortieren per Ziehen (Listen, Galerie) */
  CMS.sortable = function (container, itemSelector, onEnd) {
    var dragging = null;
    container.addEventListener('dragstart', function (e) {
      var item = e.target.closest(itemSelector);
      if (!item || item.parentNode !== container) return;
      if (e.target.closest('input, textarea, [contenteditable="true"]')) { e.preventDefault(); return; }
      dragging = item;
      item.classList.add('is-dragging');
      e.dataTransfer.effectAllowed = 'move';
      try { e.dataTransfer.setData('text/plain', 'sort'); } catch (err) { /* IE */ }
    });
    container.addEventListener('dragover', function (e) {
      if (!dragging) return;
      e.preventDefault();
      var over = e.target.closest(itemSelector);
      if (!over || over === dragging || over.parentNode !== container) return;
      var rect = over.getBoundingClientRect();
      var horizontal = getComputedStyle(container).display === 'grid' && rect.width < container.clientWidth * 0.8;
      var after = horizontal ? (e.clientX > rect.left + rect.width / 2) : (e.clientY > rect.top + rect.height / 2);
      container.insertBefore(dragging, after ? over.nextSibling : over);
    });
    container.addEventListener('dragend', function () {
      if (!dragging) return;
      dragging.classList.remove('is-dragging');
      dragging = null;
      if (onEnd) onEnd();
    });
  };

  /*
   * Formulare mit data-unsaved (Einstellungen, Profil): Punkt am Speichern-Knopf oben rechts
   * bei ungespeicherten Änderungen, Cmd+S speichert, Warnung beim Verlassen.
   * (Editor, Corporate Design Manual und Header haben das schon in ihrem eigenen Skript.)
   */
  var watched = document.querySelector('form[data-unsaved]');
  if (watched) {
    var unsaved = false;
    var markUnsaved = function () {
      unsaved = true;
      document.querySelectorAll('[data-save]').forEach(function (b) { b.classList.add('is-dirty'); });
    };
    watched.addEventListener('input', markUnsaved);
    watched.addEventListener('change', markUnsaved);
    watched.addEventListener('submit', function () { unsaved = false; });
    document.addEventListener('keydown', function (e) {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 's') {
        e.preventDefault();
        if (watched.requestSubmit) watched.requestSubmit(); else watched.submit();
      }
    });
    window.addEventListener('beforeunload', function (e) {
      if (unsaved) { e.preventDefault(); e.returnValue = ''; }
    });
  }

  /* Fehlt beim Speichern ein Wert in einem zugeklappten Bereich: Bereich aufklappen, damit man das Feld sieht */
  document.addEventListener('invalid', function (e) {
    var box = e.target.closest && e.target.closest('details');
    if (box) box.open = true;
  }, true);

  /* Aufklapp-Menüs (z. B. «+ Neu» bei Projekten) schliessen, wenn man daneben klickt */
  document.addEventListener('click', function (e) {
    document.querySelectorAll('details[data-close-outside][open]').forEach(function (d) {
      if (!d.contains(e.target)) d.open = false;
    });
  });

  /* Übersicht: Reihenfolge speichern */
  document.querySelectorAll('[data-sortable]').forEach(function (list) {
    CMS.sortable(list, '.list__row', function () {
      var ids = Array.prototype.map.call(list.querySelectorAll('.list__row'), function (r) { return r.getAttribute('data-id'); });
      CMS.api('sort', { type: list.getAttribute('data-sortable'), ids: ids })
        .then(function () { CMS.toast('Reihenfolge gespeichert'); })
        .catch(function (err) { CMS.toast(err.message, 'error'); });
    });
  });

  /* Seitenleiste: «Seiten» und «Projekte» auf- und zuklappen; der Zustand bleibt in diesem Browser gespeichert */
  document.querySelectorAll('[data-group-toggle]').forEach(function (button) {
    var key = 'cms_sidebar_' + button.getAttribute('data-group-toggle');
    var body = document.getElementById(button.getAttribute('aria-controls'));
    if (!body) return;
    var set = function (open) {
      body.hidden = !open;
      button.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    var stored = null;
    try { stored = localStorage.getItem(key); } catch (e) { /* ohne Speicher: Standard aus dem HTML */ }
    if (stored === 'closed') set(false);
    // Offen, wenn so gespeichert oder wenn gerade ein Eintrag dieser Gruppe bearbeitet wird
    if (stored === 'open' || body.querySelector('[aria-current="page"]')) set(true);
    button.addEventListener('click', function () {
      var open = body.hidden;
      set(open);
      try { localStorage.setItem(key, open ? 'open' : 'closed'); } catch (e) { /* egal */ }
    });
  });

  /* Seitenleiste breiter oder schmaler ziehen (am rechten Rand); Breite bleibt in diesem Browser gespeichert */
  var resizer = document.querySelector('[data-sidebar-resize]');
  if (resizer) {
    var root = document.documentElement;
    var MIN = 200, MAX = 520, DEFAULT = 264;
    var setWidth = function (w) {
      w = Math.round(Math.max(MIN, Math.min(MAX, w)));
      root.style.setProperty('--a-sidebar', w + 'px');
      return w;
    };
    try {
      var saved = parseInt(localStorage.getItem('cms_sidebar_width'), 10);
      // nur am grossen Bildschirm (auf dem Handy ist die Seitenleiste eingeklappt)
      if (saved && window.matchMedia('(min-width: 861px)').matches) setWidth(saved);
    } catch (e) { /* Standardbreite */ }
    resizer.addEventListener('mousedown', function (e) {
      e.preventDefault();
      document.body.classList.add('is-resizing');
      var move = function (ev) { setWidth(ev.clientX); };
      var up = function (ev) {
        document.body.classList.remove('is-resizing');
        document.removeEventListener('mousemove', move);
        document.removeEventListener('mouseup', up);
        try { localStorage.setItem('cms_sidebar_width', String(setWidth(ev.clientX))); } catch (err) { /* egal */ }
      };
      document.addEventListener('mousemove', move);
      document.addEventListener('mouseup', up);
    });
    // Doppelklick auf den Rand: zurück zur Standardbreite
    resizer.addEventListener('dblclick', function () {
      setWidth(DEFAULT);
      try { localStorage.removeItem('cms_sidebar_width'); } catch (e) { /* egal */ }
    });
  }

  /*
   * Weitere Ziehränder zwischen zwei Spalten (Mediathek, Editor). Der Rand sitzt in der Spalte, die breiter oder
   * schmaler wird; data-resize-side sagt, ob diese Spalte links oder rechts steht. Breite bleibt gespeichert.
   */
  document.querySelectorAll('[data-resize]').forEach(function (handle) {
    var panel = handle.parentElement;
    var box = panel.parentElement; // Container mit der CSS-Variable
    var key = 'cms_resize_' + handle.getAttribute('data-resize');
    var cssVar = handle.getAttribute('data-resize-var');
    var left = handle.getAttribute('data-resize-side') === 'left';
    var min = Number(handle.getAttribute('data-resize-min'));
    var max = Number(handle.getAttribute('data-resize-max'));
    var set = function (w) {
      w = Math.round(Math.max(min, Math.min(max, w)));
      box.style.setProperty(cssVar, w + 'px');
      return w;
    };
    try {
      var saved = parseInt(localStorage.getItem(key), 10);
      if (saved && window.matchMedia('(min-width: 861px)').matches) set(saved);
    } catch (e) { /* Standard */ }
    var widthAt = function (x) {
      var r = panel.getBoundingClientRect();
      return left ? x - r.left : r.right - x;
    };
    handle.addEventListener('mousedown', function (e) {
      e.preventDefault();
      document.body.classList.add('is-resizing');
      handle.classList.add('is-active');
      var move = function (ev) { set(widthAt(ev.clientX)); };
      var up = function (ev) {
        document.body.classList.remove('is-resizing');
        handle.classList.remove('is-active');
        document.removeEventListener('mousemove', move);
        document.removeEventListener('mouseup', up);
        try { localStorage.setItem(key, String(set(widthAt(ev.clientX)))); } catch (err) { /* egal */ }
      };
      document.addEventListener('mousemove', move);
      document.addEventListener('mouseup', up);
    });
    // Doppelklick: zurück zur Standardbreite
    handle.addEventListener('dblclick', function () {
      box.style.removeProperty(cssVar);
      try { localStorage.removeItem(key); } catch (e) { /* egal */ }
    });
  });

  /*
   * Suche im Admin (Seitenleiste oben): Treffer schon beim Tippen, nach Art gruppiert.
   * Pfeiltasten wählen, Enter öffnet, Esc schliesst. Cmd + K (Mac) oder Strg + K springt ins Suchfeld.
   */
  var searchBox = document.querySelector('[data-admin-search]');
  if (searchBox) {
    var input = searchBox.querySelector('[data-admin-search-input]');
    var results = searchBox.querySelector('[data-admin-search-results]');
    var links = [];
    var current = -1;
    var timer = null;
    var mark = function (i) {
      links.forEach(function (a, k) { a.classList.toggle('is-current', k === i); a.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
      current = i;
      if (links[i]) links[i].scrollIntoView({ block: 'nearest' });
    };
    var close = function () { results.hidden = true; links = []; current = -1; };
    var show = function (groups) {
      results.innerHTML = '';
      links = [];
      if (!groups.length) {
        results.appendChild(CMS.el('p', { class: 'admin-search__empty', text: 'Nichts gefunden.' }));
      }
      groups.forEach(function (g) {
        results.appendChild(CMS.el('div', { class: 'admin-search__group', text: g.label }));
        g.items.forEach(function (item) {
          var a = CMS.el('a', { class: 'admin-search__item', href: item.url, role: 'option' }, [
            item.thumb ? CMS.el('img', { src: item.thumb, alt: '', loading: 'lazy' }) : null,
            CMS.el('span', {}, [
              CMS.el('span', { class: 'admin-search__title', text: item.title }),
              item.hint ? CMS.el('span', { class: 'admin-search__hint', text: item.hint }) : null
            ])
          ]);
          links.push(a);
          results.appendChild(a);
        });
      });
      results.hidden = false;
      mark(links.length ? 0 : -1);
    };
    input.addEventListener('input', function () {
      clearTimeout(timer);
      var term = input.value.trim();
      if (term.length < 2) { close(); return; }
      timer = setTimeout(function () {
        CMS.api('search', { q: term }, 'GET').then(function (res) {
          if (input.value.trim() === term) show(res.groups || []);
        }).catch(function (err) { CMS.toast(err.message, 'error'); });
      }, 200);
    });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowDown' && links.length) { e.preventDefault(); mark((current + 1) % links.length); }
      if (e.key === 'ArrowUp' && links.length) { e.preventDefault(); mark((current - 1 + links.length) % links.length); }
      if (e.key === 'Enter' && links[current]) { e.preventDefault(); window.location.href = links[current].href; }
      if (e.key === 'Escape') { close(); input.blur(); }
    });
    document.addEventListener('click', function (e) { if (!searchBox.contains(e.target)) close(); });
    document.addEventListener('keydown', function (e) {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        document.body.classList.add('sidebar-open'); // auf dem Handy die Seitenleiste öffnen
        input.focus();
        input.select();
      }
    });
  }
})();
