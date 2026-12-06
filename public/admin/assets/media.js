/* Mediathek-Seite: Ordner, Hochladen, Details mit Alt-Text */
(function () {
  'use strict';
  var CMS = window.CMS;
  var el = CMS.el;
  var lib = document.querySelector('[data-library]');
  if (!lib) return;

  /*
   * Zwei Ansichten (Umschalter oben, merkt sich der Browser):
   * mode 'folders' = Ordner als Kacheln; folder 'root' = Übersicht, 'none' = Dateien ohne Ordner, sonst Ordner-Nummer
   * mode 'all'     = alle Dateien auf einmal
   * status: Filter 'all', 'noalt' (Alt-Text fehlt) oder 'unused' (nicht verwendet)
   */
  var state = { mode: 'all', /* beim Öffnen immer «Alle Medien» */ folder: 'root', kind: 'all', status: 'all', q: '', sort: 'new', items: [], folders: [], total: 0, unfiled: 0, selected: [], last: null };
  // Beim Öffnen immer «Neueste zuerst»: zuletzt hinzugefügte Dateien stehen oben
  // Sortieren per Klick auf einen Spaltentitel der Liste: { key: 'name', dir: 1 } (1 = aufsteigend, -1 = absteigend)
  var colSort = null; // beim Öffnen nicht nach Spalte sortiert (gilt bis zum Neuladen)
  var view = 'grid';
  try { view = localStorage.getItem('cms_media_view') === 'list' ? 'list' : 'grid'; } catch (e) { /* ohne Speicher: Bilder */ }
  var $ = function (sel) { return lib.querySelector(sel); };
  var grid = $('[data-grid]');
  var crumbs = $('[data-crumbs]');
  var fileInput = $('[data-file]');
  var progress = $('[data-progress]');
  var dropzone = $('[data-dropzone]');

  // Wird gerade gesucht oder gefiltert? Dann zeigt auch die Ordner-Übersicht passende Dateien aus allen Ordnern.
  var searching = function () { return state.q !== '' || state.status !== 'all'; };
  var atRoot = function () { return state.mode === 'folders' && state.folder === 'root'; };

  function load() {
    var folder = state.mode === 'all' || (atRoot() && searching()) ? 'all' : (state.folder === 'root' ? 'none' : state.folder);
    return CMS.api('media_list', { folder: folder, kind: state.kind, q: state.q, sort: state.sort }, 'GET').then(function (res) {
      // In der Ordner-Übersicht (ohne Suche) nur Ordner, keine Dateien
      var items = atRoot() && !searching() ? [] : res.items;
      if (state.status === 'noalt') items = items.filter(function (i) { return i.kind === 'image' && !i.alt.de; });
      if (state.status === 'unused') items = items.filter(function (i) { return !(i.usage || []).length; });
      state.items = items;
      sortItems();
      // Ordner wie die Dateien sortieren: nach dem Datum, an dem zuletzt etwas hineingeladen wurde
      // (leere Ordner nach Erstellung), oder Name A–Z
      var stamp = function (f) { return (f.added || '') + '|' + String(f.id).padStart(8, '0'); };
      state.folders = res.folders.slice().sort(function (a, b) {
        if (state.sort === 'name') return a.name.localeCompare(b.name, 'de', { numeric: true, sensitivity: 'base' });
        return state.sort === 'old' ? stamp(a).localeCompare(stamp(b)) : stamp(b).localeCompare(stamp(a));
      });
      state.total = res.total;
      state.unfiled = res.unfiled;
      res.items.forEach(function (i) { CMS.media[i.id] = i; });
      renderHead();
      renderGrid();
    }).catch(function (err) { CMS.toast(err.message, 'error'); });
  }

  function openFolder(value) {
    state.mode = 'folders';
    state.folder = value;
    state.selected = [];
    state.last = null;
    load();
  }

  // Umschalter «Ordner | Alle Medien»
  lib.querySelectorAll('[data-mode]').forEach(function (b) {
    b.addEventListener('click', function () {
      state.mode = b.getAttribute('data-mode');
      state.folder = 'root';
      state.selected = [];
      load();
    });
  });

  // Dateien auf einen Ordner ziehen = verschieben (Ordner-Kachel, Ordner-Zeile)
  function dropTarget(node, value, name) {
    node.addEventListener('dragover', function (e) {
      if (Array.prototype.indexOf.call(e.dataTransfer.types, 'application/x-media') === -1) return;
      e.preventDefault();
      node.classList.add('is-drop');
    });
    node.addEventListener('dragleave', function () { node.classList.remove('is-drop'); });
    node.addEventListener('drop', function (e) {
      var ids = e.dataTransfer.getData('application/x-media');
      node.classList.remove('is-drop');
      if (!ids) return;
      e.preventDefault();
      moveTo(ids.split(','), value === 'none' ? '' : value, name);
    });
  }

  function folderName(value) {
    if (value === 'none') return 'Ohne Ordner';
    var f = state.folders.filter(function (x) { return String(x.id) === value; })[0];
    return f ? f.name : '';
  }

  // Umschalter, Pfad («Ordner › Name») und passende Knöpfe
  function renderHead() {
    lib.querySelectorAll('[data-mode]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-mode') === state.mode ? 'true' : 'false');
    });
    $('[data-folder-tools]').hidden = !(state.mode === 'folders' && /^\d+$/.test(state.folder));
    $('[data-folder-new]').hidden = !atRoot();
    if (!atRoot()) $('[data-folder-form]').hidden = true;

    crumbs.innerHTML = '';
    if (state.mode === 'all') {
      crumbs.appendChild(el('span', { class: 'crumbs__count', text: count(state.total) }));
      return;
    }
    if (state.folder === 'root') {
      crumbs.appendChild(el('span', { class: 'crumbs__count', text: state.folders.length + ' Ordner' }));
      return;
    }
    crumbs.appendChild(el('button', { type: 'button', class: 'crumbs__link', text: 'Alle Ordner', onclick: function () { openFolder('root'); } }));
    crumbs.appendChild(el('span', { class: 'crumbs__sep', text: '›' }));
    crumbs.appendChild(el('strong', { text: folderName(state.folder), 'data-folder-name': '' }));
  }

  /* Ansicht wechseln: Bilder oder Liste (merkt sich der Browser) */
  lib.querySelectorAll('[data-view]').forEach(function (b) {
    b.addEventListener('click', function () {
      view = b.getAttribute('data-view');
      try { localStorage.setItem('cms_media_view', view); } catch (e) { /* egal */ }
      renderGrid();
    });
  });

  /* Mehrere Dateien auswählen (Kästchen) und zusammen in einen Ordner verschieben */
  var selectBar = $('[data-select-bar]');
  var moveSelect = $('[data-select-move]');

  function moveTo(ids, folderId, name) {
    return CMS.api('media_move', { ids: ids, folder_id: folderId }).then(function () {
      CMS.toast((ids.length > 1 ? ids.length + ' Dateien' : 'Datei') + ' verschoben nach «' + name + '»');
      state.selected = [];
      load();
    }).catch(function (err) { CMS.toast(err.message, 'error'); });
  }

  function renderSelectBar() {
    var n = state.selected.length;
    selectBar.hidden = n === 0;
    if (!n) return;
    $('[data-select-count]').textContent = n + (n === 1 ? ' Datei ausgewählt' : ' Dateien ausgewählt');
    moveSelect.innerHTML = '';
    moveSelect.appendChild(el('option', { value: '', text: 'Verschieben nach …' }));
    moveSelect.appendChild(el('option', { value: 'none', text: 'Ohne Ordner' }));
    state.folders.forEach(function (f) { moveSelect.appendChild(el('option', { value: String(f.id), text: f.name })); });
  }

  moveSelect.addEventListener('change', function () {
    var value = moveSelect.value;
    if (!value) return;
    var name = value === 'none' ? 'Ohne Ordner' : moveSelect.options[moveSelect.selectedIndex].text;
    moveTo(state.selected.slice(), value === 'none' ? '' : value, name);
  });
  $('[data-select-all]').addEventListener('click', function () {
    state.selected = state.items.map(function (i) { return String(i.id); });
    renderGrid();
  });
  $('[data-select-clear]').addEventListener('click', function () {
    state.selected = [];
    renderGrid();
  });
  // Ausgewählte Dateien löschen: zuerst nachschauen, ob sie noch verwendet werden, dann im CMS nachfragen
  $('[data-select-delete]').addEventListener('click', function (e) {
    var button = e.currentTarget;
    var ids = state.selected.slice();
    if (!ids.length) return;
    Promise.all(ids.map(function (id) {
      return CMS.api('media_usage', { id: id }, 'GET').then(function (res) { return (res.usage || []).length > 0; }).catch(function () { return false; });
    })).then(function (used) {
      var usedCount = used.filter(Boolean).length;
      var msg = (ids.length === 1 ? 'Datei' : ids.length + ' Dateien') + ' endgültig löschen?'
        + (usedCount ? ' Achtung: ' + (usedCount === 1 ? 'eine davon wird' : usedCount + ' davon werden') + ' noch auf der Website verwendet.' : '');
      CMS.confirmInline(button, msg, function () {
        CMS.api('media_delete_many', { ids: ids }).then(function () {
          CMS.toast(ids.length === 1 ? 'Datei gelöscht' : ids.length + ' Dateien gelöscht');
          state.selected = [];
          load();
        }).catch(function (err) { CMS.toast(err.message, 'error'); });
      });
    });
  });

  // Kästchen für eine Datei. Shift-Klick wählt alles zwischen dem letzten und diesem Kästchen (wie im Finder).
  function checkbox(item, onChange) {
    var id = String(item.id);
    var box = el('input', { type: 'checkbox', 'aria-label': 'Auswählen: ' + item.name });
    box.checked = state.selected.indexOf(id) !== -1;
    box.addEventListener('click', function (e) {
      var ids = state.items.map(function (i) { return String(i.id); });
      if (e.shiftKey && state.last !== null) {
        var a = ids.indexOf(state.last), b = ids.indexOf(id);
        ids.slice(Math.min(a, b), Math.max(a, b) + 1).forEach(function (x) {
          if (state.selected.indexOf(x) === -1) state.selected.push(x);
        });
        state.last = id;
        renderGrid();
        return;
      }
      if (box.checked) state.selected.push(id);
      else state.selected = state.selected.filter(function (x) { return x !== id; });
      state.last = id;
      onChange(box.checked);
      renderSelectBar();
    });
    return box;
  }

  function draggable(node, item) {
    var id = String(item.id);
    node.draggable = true;
    node.addEventListener('dragstart', function (e) {
      // Ist die Datei ausgewählt, werden alle ausgewählten mitgezogen
      var ids = state.selected.indexOf(id) !== -1 ? state.selected : [id];
      e.dataTransfer.setData('application/x-media', ids.join(','));
      e.dataTransfer.effectAllowed = 'move';
    });
  }

  // Ordner-Kachel oder -Zeile: ein Klick öffnet (mit der Tastatur: Enter)
  function folderOpeners(node, f) {
    node.addEventListener('click', function () { openFolder(String(f.id)); });
    node.addEventListener('keydown', function (e) { if (e.key === 'Enter') openFolder(String(f.id)); });
    dropTarget(node, String(f.id), f.name);
  }
  // In der Ordner-Übersicht: alle Ordner und zuletzt «Ohne Ordner» (Dateien, die in keinem Ordner sind)
  var showFolders = function () {
    if (!atRoot() || searching()) return [];
    return state.folders.concat(state.unfiled ? [{ id: 'none', name: 'Ohne Ordner', count: state.unfiled }] : []);
  };
  var count = function (n) { return n + (n === 1 ? ' Datei' : ' Dateien'); };

  function renderGrid() {
    grid.innerHTML = '';
    lib.querySelectorAll('[data-view]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-view') === view ? 'true' : 'false');
    });
    // Nur Dateien ausgewählt lassen, die im aktuellen Ordner noch sichtbar sind
    var visible = state.items.map(function (i) { return String(i.id); });
    state.selected = state.selected.filter(function (id) { return visible.indexOf(id) !== -1; });
    renderSelectBar();
    var folders = showFolders();
    if (!state.items.length && !folders.length) {
      grid.className = 'grid';
      grid.appendChild(el('p', { class: 'empty', text: searching() ? 'Nichts gefunden.' : 'Hier ist noch nichts.' }));
      return;
    }
    if (view === 'list') renderList(folders); else renderTiles(folders);
  }

  function renderTiles(folders) {
    grid.className = 'grid';
    folders.forEach(function (f) {
      var t = el('button', { type: 'button', class: 'tile tile--folder', title: 'Ordner öffnen' }, [
        el('span', { class: 'tile__img' }, [el('span', { class: 'folder-icon' })]),
        el('span', { class: 'tile__name', text: f.name + ' · ' + count(f.count) })
      ]);
      folderOpeners(t, f);
      grid.appendChild(t);
    });
    state.items.forEach(function (item) {
      var t = CMS.tile(item, state.selected.indexOf(String(item.id)) !== -1);
      draggable(t, item);
      t.addEventListener('click', function () { openDetail(item); });
      var box = checkbox(item, function (on) { t.classList.toggle('is-selected', on); });
      // Dezenter Hinweis oben rechts: Punkt mit Anzahl Orte, ganze Liste beim Darüberfahren
      var used = (item.usage || []).length;
      var badge = used ? el('span', { class: 'tile-used', title: usageText(item), 'aria-label': usageText(item), text: String(used) }) : null;
      grid.appendChild(el('div', { class: 'tile-wrap' }, [t, el('label', { class: 'tile-pick', title: 'Auswählen' }, [box]), badge]));
    });
  }

  var kindNames = { image: 'Bild', video: 'Video', font: 'Schrift', file: 'PDF' };

  // Wo wird die Datei verwendet? Kurzer Text, z. B. «Verwendet in: Projekte, Über mich»
  function usageText(item) {
    var u = item.usage || [];
    return u.length ? 'Verwendet in: ' + u.map(function (x) { return x.title; }).join(', ') : 'Nicht verwendet';
  }

  // Link zu einem Ort (Seite/Projekt bearbeiten, Footer, Manual oder Einstellungen)
  var usagePages = { footer: 'footer.php', brand: 'brand.php' };
  function usageLink(u) {
    return el('a', { href: CMS.base + '/admin/' + (u.id ? 'edit.php?id=' + u.id : (usagePages[u.type] || 'settings.php')), text: u.title });
  }

  // «Verwendet in»: ein Ort als Link; mehrere als Dropdown («3 Orte» → Liste mit Links)
  function usageField(list) {
    list = list || [];
    if (!list.length) return el('span', { class: 'usage__none', text: '–' });
    if (list.length === 1) return usageLink(list[0]);
    return el('details', { class: 'usage' }, [
      el('summary', { text: list.length + ' Orte' }),
      el('ul', { class: 'usage__list' }, list.map(function (u) { return el('li', {}, [usageLink(u)]); }))
    ]);
  }

  /* Sortieren nach Spalte (Liste): sortiert state.items, damit auch Shift-Auswahl der sichtbaren Reihenfolge folgt */
  var sortValue = {
    name: function (i) { return i.name.toLowerCase(); },
    kind: function (i) { return kindNames[i.kind] || i.kind; },
    size: function (i) { return i.bytes || 0; },
    date: function (i) { return (i.created_at || '') + '|' + String(i.id).padStart(8, '0'); },
    alt: function (i) { return i.kind !== 'image' ? 0 : (i.alt.de ? 2 : 1); },
    used: function (i) { return (i.usage || []).length; }
  };
  function sortItems() {
    if (!colSort || !sortValue[colSort.key]) return;
    var get = sortValue[colSort.key];
    state.items.sort(function (a, b) {
      var x = get(a), y = get(b);
      var r = typeof x === 'string' ? x.localeCompare(y, 'de', { numeric: true }) : x - y;
      return r * colSort.dir;
    });
  }
  function setColSort(value) {
    colSort = value;
  }
  // Klick auf einen Spaltentitel: erst aufsteigend (Datum: neueste zuerst), nochmals = umgekehrt
  function sortBy(key) {
    var first = key === 'date' ? -1 : 1;
    setColSort({ key: key, dir: colSort && colSort.key === key ? -colSort.dir : first });
    sortItems();
    renderGrid();
  }

  function renderList(folders) {
    grid.className = 'media-list';
    var all = el('input', { type: 'checkbox', 'aria-label': 'Alle auswählen' });
    all.checked = state.items.length > 0 && state.selected.length === state.items.length;
    all.disabled = !state.items.length; // ausgegraut, wenn es nichts auszuwählen gibt (z. B. nur Ordner)
    all.addEventListener('change', function () {
      state.selected = all.checked ? state.items.map(function (i) { return String(i.id); }) : [];
      renderGrid();
    });
    // Spalten: Kopf, Standardbreite in Pixeln (0 = nimmt den restlichen Platz). Breiten ziehbar, siehe colResize()
    // Dritter Wert: Nummer zum Speichern der Breite. Nur Ordner (keine Dateien): ohne die leere Spalte für Vorschaubilder.
    var hasFiles = state.items.length > 0;
    // Vierter Wert: Schlüssel zum Sortieren (Klick auf den Titel)
    var cols = [['', 46, 0], ['', 60, 1], ['Name', 220, 2, 'name'], ['Art', 90, 3, 'kind'], ['Grösse', 90, 4, 'size'], ['Datum', 110, 5, 'date'], ['Alt-Text', 90, 6, 'alt'], ['Verwendet in', 0, 7, 'used']]
      .filter(function (c) { return hasFiles || c[2] !== 1; });
    var widths = colWidths();
    var colgroup = el('colgroup', {}, cols.map(function (c) {
      var w = widths[c[2]] || c[1];
      return el('col', { style: w ? 'width:' + w + 'px' : '' });
    }));
    var head = el('tr', {}, cols.map(function (c, i) {
      var label = el('span', { text: c[0] });
      if (c[3]) {
        var on = colSort && colSort.key === c[3];
        label = el('button', { type: 'button', class: 'col-sort' + (on ? ' is-active' : ''), title: 'Sortieren (nochmals klicken = umgekehrt)', onclick: function () { sortBy(c[3]); } }, [
          el('span', { text: c[0] }),
          el('span', { class: 'col-sort__arrow', 'aria-hidden': 'true', text: on ? (colSort.dir === 1 ? '▲' : '▼') : '' })
        ]);
      }
      var th = el('th', { class: c[2] === 0 ? 'media-list__check' : '', 'aria-sort': c[3] && colSort && colSort.key === c[3] ? (colSort.dir === 1 ? 'ascending' : 'descending') : null }, c[2] === 0 ? [all] : [label]);
      if (c[2] >= 2 && c[1]) th.appendChild(colResize(colgroup.children[i], c[2], c[1]));
      return th;
    }));
    var table = el('table', {}, [colgroup, el('thead', {}, [head])]);
    var body = el('tbody');
    folders.forEach(function (f) {
      var row = el('tr', { class: 'media-list__folder', tabindex: '0', title: 'Ordner öffnen' }, [
        // Ordner-Symbol in der ersten Spalte, mittig unter dem Kästchen «Alle auswählen»
        el('td', { class: 'media-list__foldercell' }, [el('span', { class: 'folder-icon folder-icon--small' })]), hasFiles ? el('td') : null,
        el('td', {}, [el('strong', { text: f.name })]), el('td', { text: 'Ordner' }), el('td', { text: count(f.count) }), el('td'), el('td'), el('td')
      ]);
      folderOpeners(row, f);
      body.appendChild(row);
    });
    state.items.forEach(function (item) {
      var on = state.selected.indexOf(String(item.id)) !== -1;
      var row = el('tr', { class: on ? 'is-selected' : '' });
      var box = checkbox(item, function (checked) { row.classList.toggle('is-selected', checked); });
      [
        el('td', { class: 'media-list__check' }, [box]),
        el('td', {}, [item.thumb ? el('img', { class: 'media-list__thumb', src: item.thumb, alt: '', loading: 'lazy' }) : el('span', { class: 'media-list__kind', text: item.name.split('.').pop() })]),
        el('td', {}, [el('button', { type: 'button', class: 'linkbtn', text: item.name, title: item.name + ' (Details öffnen)', onclick: function () { openDetail(item); } })]),
        el('td', { text: kindNames[item.kind] || item.kind }),
        el('td', { text: item.size }),
        el('td', { text: item.created }),
        el('td', { text: item.kind === 'image' ? (item.alt.de ? 'ja' : 'fehlt') : '' }),
        el('td', { class: 'media-list__used' }, [usageField(item.usage)])
      ].forEach(function (td) { row.appendChild(td); });
      draggable(row, item);
      body.appendChild(row);
    });
    table.appendChild(body);
    grid.appendChild(table);
  }

  /*
   * Listenansicht: Spalten breiter oder schmaler ziehen (Rand rechts im Spaltenkopf). Die Spalte «Verwendet in»
   * nimmt den Rest. Breiten bleiben in diesem Browser gespeichert; Doppelklick auf den Rand = Standardbreite.
   */
  function colWidths() {
    try { return JSON.parse(localStorage.getItem('cms_media_cols') || '{}') || {}; } catch (e) { return {}; }
  }
  function colResize(col, index, standard) {
    var handle = el('span', { class: 'col-resize', title: 'Ziehen, um die Breite zu ändern (Doppelklick: Standard)', 'aria-hidden': 'true' });
    var store = function (w) {
      var all = colWidths();
      if (w) all[index] = w; else delete all[index];
      try { localStorage.setItem('cms_media_cols', JSON.stringify(all)); } catch (e) { /* egal */ }
    };
    handle.addEventListener('mousedown', function (e) {
      e.preventDefault();
      e.stopPropagation();
      var startX = e.clientX, startW = col.getBoundingClientRect().width || standard;
      var width = startW;
      document.body.classList.add('is-resizing');
      handle.classList.add('is-active');
      var move = function (ev) {
        width = Math.round(Math.max(50, Math.min(600, startW + ev.clientX - startX)));
        col.style.width = width + 'px';
      };
      var up = function () {
        document.body.classList.remove('is-resizing');
        handle.classList.remove('is-active');
        document.removeEventListener('mousemove', move);
        document.removeEventListener('mouseup', up);
        store(width);
      };
      document.addEventListener('mousemove', move);
      document.addEventListener('mouseup', up);
    });
    handle.addEventListener('dblclick', function () {
      col.style.width = standard + 'px';
      store(0);
    });
    return handle;
  }

  /* Detailfenster */
  function openDetail(item) {
    var note = el('span', { class: 'saved-note', text: 'gespeichert' });
    var save = function (payload) {
      payload.id = item.id;
      return CMS.api('media_update', payload).then(function (res) {
        item = res.item;
        CMS.media[item.id] = item;
        note.classList.add('is-visible');
        setTimeout(function () { note.classList.remove('is-visible'); }, 1500);
      }).catch(function (err) { CMS.toast(err.message, 'error'); });
    };

    var preview;
    if (item.kind === 'image') preview = el('img', { src: item.url, alt: '' });
    else if (item.kind === 'video') preview = el('video', { src: item.url, controls: true, preload: 'metadata' });
    else preview = el('div', { class: 'media-slot__file', text: item.name });

    var fields = [];
    if (item.kind === 'image') {
      ['de', 'en'].forEach(function (lang) {
        var ta = el('textarea', { rows: 2, placeholder: lang === 'de' ? 'Was ist auf dem Bild zu sehen?' : 'What does the image show?' });
        ta.value = item.alt[lang] || '';
        var timer;
        ta.addEventListener('input', function () {
          clearTimeout(timer);
          timer = setTimeout(function () {
            var p = {};
            p['alt_' + lang] = ta.value;
            save(p);
          }, 500);
        });
        var label = el('label', { class: 'field' + (lang === 'en' ? ' lang-en-always' : '') }, [
          el('span', { class: 'field__label', text: lang === 'de' ? 'Alt-Text (Bildbeschreibung)' : 'Alt-Text Englisch' }), ta
        ]);
        if (lang === 'en' && !CMS.en) label.hidden = true;
        fields.push(label);
      });
      fields.push(el('p', { class: 'hint', text: 'Wird überall verwendet, wo das Bild vorkommt. Wichtig für Barrierefreiheit und Google.' }));
    }

    var folderSelect = el('select');
    folderSelect.appendChild(el('option', { value: '', text: 'Ohne Ordner' }));
    state.folders.forEach(function (f) { folderSelect.appendChild(el('option', { value: String(f.id), text: f.name })); });
    folderSelect.value = item.folder_id ? String(item.folder_id) : '';
    folderSelect.addEventListener('change', function () {
      save({ folder_id: folderSelect.value }).then(load);
    });
    fields.push(el('label', { class: 'field' }, [el('span', { class: 'field__label', text: 'Ordner' }), folderSelect]));

    var usage = el('p', { class: 'hint hint--keep', text: 'Verwendung wird geprüft …' });
    fields.push(usage);

    var urlInput = el('input', { type: 'text', readonly: true, value: location.origin + item.url, onclick: function (e) { e.target.select(); } });
    fields.push(el('label', { class: 'field' }, [el('span', { class: 'field__label', text: 'Adresse der Datei' }), urlInput]));

    var dialog = el('dialog', {}, [
      el('div', { class: 'dlg' }, [
        el('div', { class: 'dlg__head' }, [
          el('h2', { text: item.name }),
          note,
          el('button', { type: 'button', class: 'icon-btn', 'aria-label': 'Schliessen', text: '✕', onclick: function () { dialog.close(); } })
        ]),
        el('div', { class: 'dlg__body' }, [
          el('div', { class: 'detail' }, [
            el('div', { class: 'detail__preview' }, [preview]),
            el('div', {}, [
              el('div', { class: 'detail__info' }, [
                el('span', { text: (item.width ? item.width + ' × ' + item.height + ' px · ' : '') + item.size }),
                el('span', { text: 'Hochgeladen am ' + item.created })
              ])
            ].concat(fields))
          ])
        ]),
        el('div', { class: 'dlg__foot' }, [
          el('button', { type: 'button', class: 'btn btn--danger btn--ghost', text: 'Löschen', onclick: function (e) {
            var used = usage.getAttribute('data-count') !== '0';
            var msg = used ? 'Wird noch verwendet. Trotzdem endgültig löschen?' : 'Datei endgültig löschen?';
            CMS.confirmInline(e.currentTarget, msg, function () {
              CMS.api('media_delete', { id: item.id }).then(function () {
                dialog.close();
                CMS.toast('Gelöscht');
                load();
              }).catch(function (err) { CMS.toast(err.message, 'error'); });
            });
          } }),
          el('span', { style: 'flex:1' }),
          // Zugeschnitten: zurück zum Original (gleiche Datei, überall auf der Website)
          item.cropped ? el('button', { type: 'button', class: 'btn btn--ghost', text: 'Auf Original zurücksetzen', onclick: function (e) {
            CMS.confirmInline(e.currentTarget, 'Zuschnitt verwerfen und das Original wiederherstellen?', function () {
              CMS.api('media_crop_reset', { id: item.id }).then(function (res) {
                CMS.toast('Original wiederhergestellt');
                reopen(res.item);
              }).catch(function (err) { CMS.toast(err.message, 'error'); });
            });
          } }) : null,
          item.croppable ? el('button', { type: 'button', class: 'btn', text: 'Zuschneiden', onclick: function () {
            openCrop(item, reopen);
          } }) : null,
          // Originaldatei unverändert herunterladen (gleiche Qualität wie beim Hochladen, bei zugeschnittenen
          // Bildern das aufbewahrte Original), mit dem ursprünglichen Namen
          el('a', { class: 'btn', href: item.kind === 'image' ? originalUrl(item, true) : item.url, download: item.name || '', text: 'Original herunterladen' }),
          el('button', { type: 'button', class: 'btn btn--primary', text: 'Fertig', onclick: function () { dialog.close(); } })
        ])
      ])
    ]);
    dialog.addEventListener('close', function () { dialog.remove(); load(); });
    document.body.appendChild(dialog);
    dialog.showModal();
    // Nach Zuschneiden oder Zurücksetzen: Fenster mit dem neuen Bild neu öffnen
    var reopen = function (fresh) {
      CMS.media[fresh.id] = fresh;
      dialog.close();
      openDetail(fresh);
    };

    CMS.api('media_usage', { id: item.id }, 'GET').then(function (res) {
      usage.setAttribute('data-count', String(res.usage.length));
      usage.innerHTML = '';
      if (!res.usage.length) {
        usage.textContent = 'Wird noch nirgends verwendet.';
        return;
      }
      usage.appendChild(document.createTextNode('Verwendet in: '));
      usage.appendChild(usageField(res.usage));
    });
  }

  /* Adresse des Originals (nur angemeldet, über api.php); ?t= damit der Browser nach Änderungen neu lädt */
  function originalUrl(item, download) {
    return CMS.base + '/admin/api.php?action=media_original&id=' + item.id + (download ? '&download=1' : '') + '&t=' + Date.now();
  }

  /*
   * Zuschneiden: Rahmen auf dem Original verschieben (in den Rahmen klicken und ziehen) oder an den Ecken
   * grösser und kleiner ziehen. Format frei oder fest. Der Rahmen wird in Anteilen des Bildes gerechnet
   * (0 bis 1), beim Speichern in Pixel des Originals umgerechnet.
   */
  function openCrop(item, done) {
    var img = el('img', { src: originalUrl(item, false), alt: '', draggable: false });
    var box = el('div', { class: 'crop__box' }, ['nw', 'ne', 'sw', 'se'].map(function (c) {
      return el('span', { class: 'crop__handle crop__handle--' + c, 'data-corner': c });
    }));
    var stage = el('div', { class: 'crop__stage' }, [img, box]);
    var sizeNote = el('span', { class: 'hint crop__size' });
    var r = { x: 0, y: 0, w: 1, h: 1 }; // Rahmen in Anteilen
    var ratio = 0; // 0 = frei, sonst Breite / Höhe
    var natW = 0, natH = 0;

    var draw = function () {
      box.style.left = (r.x * 100) + '%';
      box.style.top = (r.y * 100) + '%';
      box.style.width = (r.w * 100) + '%';
      box.style.height = (r.h * 100) + '%';
      sizeNote.textContent = Math.round(r.w * natW) + ' × ' + Math.round(r.h * natH) + ' px';
    };
    // Festes Format: möglichst grosser Rahmen in der Mitte des bisherigen
    var applyRatio = function () {
      if (!ratio || !natW) return;
      var cx = r.x + r.w / 2, cy = r.y + r.h / 2;
      var w = r.w, h = w * natW / natH / ratio;
      if (h > r.h) { h = r.h; w = h * natH / natW * ratio; }
      if (h > 1) { h = 1; w = natH / natW * ratio; }
      if (w > 1) { w = 1; h = natW / natH / ratio; }
      r = { x: Math.min(Math.max(0, cx - w / 2), 1 - w), y: Math.min(Math.max(0, cy - h / 2), 1 - h), w: w, h: h };
      draw();
    };

    var ratios = [['Frei', 0], ['1:1', 1], ['4:5', 4 / 5], ['3:2', 3 / 2], ['16:9', 16 / 9]];
    var ratioBtns = ratios.map(function (rt) {
      var b = el('button', { type: 'button', text: rt[0], 'aria-pressed': rt[1] === 0 ? 'true' : 'false' });
      b.addEventListener('click', function () {
        ratio = rt[1];
        ratioBtns.forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        applyRatio();
      });
      return b;
    });
    var reset = el('button', { type: 'button', class: 'btn btn--small btn--ghost', text: 'Ganzes Bild', onclick: function () {
      r = { x: 0, y: 0, w: 1, h: 1 };
      applyRatio();
      draw();
    } });

    img.addEventListener('load', function () {
      natW = img.naturalWidth;
      natH = img.naturalHeight;
      draw();
    });

    // Ziehen mit Maus, Stift oder Finger
    var drag = null;
    stage.addEventListener('pointerdown', function (e) {
      if (!natW || !e.target.closest('.crop__box')) return;
      e.preventDefault();
      stage.setPointerCapture(e.pointerId);
      drag = { corner: e.target.getAttribute('data-corner'), sx: e.clientX, sy: e.clientY, start: { x: r.x, y: r.y, w: r.w, h: r.h } };
    });
    stage.addEventListener('pointermove', function (e) {
      if (!drag) return;
      var rect = img.getBoundingClientRect();
      var dx = (e.clientX - drag.sx) / rect.width, dy = (e.clientY - drag.sy) / rect.height;
      var s = drag.start, min = 0.03;
      if (!drag.corner) {
        r.x = Math.min(Math.max(0, s.x + dx), 1 - s.w);
        r.y = Math.min(Math.max(0, s.y + dy), 1 - s.h);
      } else {
        // Die gegenüberliegende Ecke bleibt stehen
        var left = drag.corner.indexOf('w') !== -1, top = drag.corner.indexOf('n') !== -1;
        var fx = left ? s.x + s.w : s.x, fy = top ? s.y + s.h : s.y;
        var w = Math.max(min, left ? s.w - dx : s.w + dx);
        var h = Math.max(min, top ? s.h - dy : s.h + dy);
        w = Math.min(w, left ? fx : 1 - fx);
        h = Math.min(h, top ? fy : 1 - fy);
        if (ratio) {
          // Höhe folgt der Breite; passt sie nicht, folgt die Breite der Höhe
          var hr = w * natW / natH / ratio;
          if (hr > (top ? fy : 1 - fy)) { hr = top ? fy : 1 - fy; w = hr * natH / natW * ratio; }
          h = hr;
        }
        r = { x: left ? fx - w : fx, y: top ? fy - h : fy, w: w, h: h };
      }
      draw();
    });
    var stop = function () { drag = null; };
    stage.addEventListener('pointerup', stop);
    stage.addEventListener('pointercancel', stop);

    var saveBtn = el('button', { type: 'button', class: 'btn btn--primary', text: 'Zuschnitt speichern' });
    saveBtn.addEventListener('click', function () {
      if (!natW) return;
      saveBtn.disabled = true;
      CMS.api('media_crop', {
        id: item.id,
        x: Math.round(r.x * natW), y: Math.round(r.y * natH), w: Math.round(r.w * natW), h: Math.round(r.h * natH)
      }).then(function (res) {
        CMS.toast('Zugeschnitten');
        dlg.close();
        done(res.item);
      }).catch(function (err) {
        saveBtn.disabled = false;
        CMS.toast(err.message, 'error');
      });
    });

    var dlg = el('dialog', { class: 'crop-dialog' }, [
      el('div', { class: 'dlg' }, [
        el('div', { class: 'dlg__head' }, [
          el('h2', { text: 'Zuschneiden: ' + item.name }),
          el('button', { type: 'button', class: 'icon-btn', 'aria-label': 'Schliessen', text: '✕', onclick: function () { dlg.close(); } })
        ]),
        el('div', { class: 'dlg__body' }, [
          el('div', { class: 'crop__tools' }, [
            el('span', { class: 'mode-switch', role: 'group', 'aria-label': 'Format' }, ratioBtns),
            reset,
            sizeNote
          ]),
          stage,
          el('p', { class: 'hint', text: 'Rahmen verschieben: hineinklicken und ziehen. Grösse: an einer Ecke ziehen. Das Bild ändert sich überall, wo es verwendet wird. Das Original bleibt aufbewahrt («Auf Original zurücksetzen»).' })
        ]),
        el('div', { class: 'dlg__foot' }, [
          el('span', { style: 'flex:1' }),
          el('button', { type: 'button', class: 'btn', text: 'Abbrechen', onclick: function () { dlg.close(); } }),
          saveBtn
        ])
      ])
    ]);
    dlg.addEventListener('close', function () { dlg.remove(); });
    document.body.appendChild(dlg);
    dlg.showModal();
  }

  /* Hochladen */
  function upload(files) {
    var folderId = /^\d+$/.test(state.folder) ? state.folder : '';
    CMS.uploadFiles(files, folderId, progress).then(function (items) {
      if (items.length) CMS.toast(items.length === 1 ? '1 Datei hochgeladen' : items.length + ' Dateien hochgeladen');
      load();
    });
  }
  $('[data-upload]').addEventListener('click', function () { fileInput.click(); });
  fileInput.addEventListener('change', function () { upload(fileInput.files); fileInput.value = ''; });

  var isFiles = function (e) { return e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') !== -1; };
  document.addEventListener('dragover', function (e) {
    if (!isFiles(e)) return;
    e.preventDefault();
    dropzone.classList.add('is-drop');
  });
  document.addEventListener('dragleave', function (e) {
    if (e.relatedTarget === null) dropzone.classList.remove('is-drop');
  });
  document.addEventListener('drop', function (e) {
    if (!isFiles(e)) return;
    e.preventDefault();
    dropzone.classList.remove('is-drop');
    upload(e.dataTransfer.files);
  });

  /* Suchen und Filtern */
  var timer;
  // Aus der Admin-Suche: ?q=Dateiname füllt die Suche der Mediathek und zeigt alle Ordner
  var startQuery = new URLSearchParams(window.location.search).get('q');
  if (startQuery) {
    state.q = startQuery;
    state.mode = 'all';
    $('[data-search]').value = startQuery;
  }
  $('[data-search]').addEventListener('input', function (e) {
    clearTimeout(timer);
    timer = setTimeout(function () { state.q = e.target.value; load(); }, 250);
  });
  $('[data-kind]').addEventListener('change', function (e) { state.kind = e.target.value; load(); });
  $('[data-status]').addEventListener('change', function (e) { state.status = e.target.value; load(); });
  var sortSelect = $('[data-sort]');
  sortSelect.value = state.sort;
  if (sortSelect.value !== state.sort) { state.sort = 'new'; sortSelect.value = 'new'; }
  sortSelect.addEventListener('change', function (e) {
    state.sort = e.target.value;
    setColSort(null); // Auswahl «Sortierung» gilt wieder statt Spaltentitel
    load();
  });

  /* Ordner anlegen, umbenennen, löschen */
  var folderForm = $('[data-folder-form]');
  $('[data-folder-new]').addEventListener('click', function () {
    folderForm.hidden = !folderForm.hidden;
    if (!folderForm.hidden) folderForm.querySelector('input').focus();
  });
  folderForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var input = folderForm.querySelector('input');
    CMS.api('folder_create', { name: input.value }).then(function (res) {
      input.value = '';
      folderForm.hidden = true;
      openFolder(String(res.id));
    }).catch(function (err) { CMS.toast(err.message, 'error'); });
  });
  // Umbenennen direkt über den Medien: der Name wird zum Textfeld (Enter speichert, Esc bricht ab)
  $('[data-folder-rename]').addEventListener('click', function () {
    var f = state.folders.filter(function (x) { return String(x.id) === state.folder; })[0];
    var current = crumbs.querySelector('[data-folder-name]');
    if (!f || !current) return;
    var input = el('input', { type: 'text', class: 'crumbs__input', maxlength: '60', value: f.name, 'aria-label': 'Neuer Name für den Ordner' });
    var done = false;
    var finish = function (saveIt) {
      if (done) return;
      done = true;
      var name = input.value.trim();
      if (!saveIt || !name || name === f.name) { renderHead(); return; }
      CMS.api('folder_rename', { id: f.id, name: name }).then(load).catch(function (err) { CMS.toast(err.message, 'error'); renderHead(); });
    };
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); finish(true); }
      if (e.key === 'Escape') { e.preventDefault(); finish(false); }
    });
    input.addEventListener('blur', function () { finish(true); });
    current.replaceWith(input);
    input.focus();
    input.select();
  });
  $('[data-folder-delete]').addEventListener('click', function (e) {
    var f = state.folders.filter(function (x) { return String(x.id) === state.folder; })[0];
    if (!f) return;
    CMS.confirmInline(e.currentTarget, 'Ordner «' + f.name + '» löschen? Die Dateien bleiben in der Mediathek (ohne Ordner).', function () {
      CMS.api('folder_delete', { id: f.id }).then(function () { openFolder('root'); });
    });
  });

  load();
})();
