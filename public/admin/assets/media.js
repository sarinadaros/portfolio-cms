/* Mediathek-Seite: Ordner, Hochladen, Details mit Alt-Text */
(function () {
  'use strict';
  var CMS = window.CMS;
  var el = CMS.el;
  var lib = document.querySelector('[data-library]');

  /* Ordnerliste links zu- und aufklappen; der Zustand bleibt in diesem Browser gespeichert */
  var sideToggle = document.querySelector('[data-library-toggle]');
  if (sideToggle && lib) {
    var setSide = function (open) {
      lib.classList.toggle('is-collapsed', !open);
      document.getElementById('library-folders').hidden = !open;
      sideToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };
    try { if (localStorage.getItem('cms_media_side') === 'closed') setSide(false); } catch (e) { /* offen lassen */ }
    sideToggle.addEventListener('click', function () {
      var open = lib.classList.contains('is-collapsed');
      setSide(open);
      try { localStorage.setItem('cms_media_side', open ? 'open' : 'closed'); } catch (e) { /* egal */ }
    });
  }
  if (!lib) return;

  // folder: 'none' = Hauptebene «Mediathek» (Ordner als Kacheln + Dateien ohne Ordner), 'all' = alle Dateien, sonst Ordner-Nummer
  var state = { folder: 'none', kind: 'all', q: '', sort: 'new', items: [], folders: [], total: 0, unfiled: 0, selected: [], last: null };
  // Sortierung merkt sich der Browser (Standard: neueste zuerst)
  try { state.sort = localStorage.getItem('cms_media_sort') || 'new'; } catch (e) { /* Standard */ }
  var view = 'grid';
  try { view = localStorage.getItem('cms_media_view') === 'list' ? 'list' : 'grid'; } catch (e) { /* ohne Speicher: Bilder */ }
  var $ = function (sel) { return lib.querySelector(sel); };
  var foldersBox = $('[data-folders]');
  var grid = $('[data-grid]');
  var crumbs = $('[data-crumbs]');
  var fileInput = $('[data-file]');
  var progress = $('[data-progress]');
  var dropzone = $('[data-dropzone]');

  function load() {
    return CMS.api('media_list', { folder: state.folder, kind: state.kind, q: state.q, sort: state.sort }, 'GET').then(function (res) {
      state.items = res.items;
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
      renderFolders();
      renderGrid();
    }).catch(function (err) { CMS.toast(err.message, 'error'); });
  }

  function openFolder(value) {
    state.folder = value;
    state.selected = [];
    state.last = null;
    load();
  }

  // Dateien auf einen Ordner ziehen = verschieben (Ordner links, Ordner-Kachel, Ordner-Zeile)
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

  function folderButton(value, name, count) {
    // Eine kleine Textzeile pro Ordner: Name (zu lange Namen enden mit «…», ganzer Name beim Darüberfahren), Anzahl
    var b = el('button', { type: 'button', class: state.folder === value ? 'is-active' : '', 'data-folder': value, title: name }, [
      el('span', { class: 'folders__name', text: name }),
      el('span', { class: 'folders__count', text: String(count) })
    ]);
    b.addEventListener('click', function () { openFolder(value); });
    if (value !== 'all') dropTarget(b, value, name);
    return b;
  }

  function folderName(value) {
    var f = state.folders.filter(function (x) { return String(x.id) === value; })[0];
    return f ? f.name : '';
  }

  function renderFolders() {
    foldersBox.innerHTML = '';
    foldersBox.appendChild(folderButton('none', 'Mediathek', state.unfiled));
    foldersBox.appendChild(folderButton('all', 'Alle Dateien', state.total));
    if (state.folders.length) foldersBox.appendChild(el('div', { class: 'folders__head', text: 'Ordner' }));
    state.folders.forEach(function (f) {
      foldersBox.appendChild(folderButton(String(f.id), f.name, f.count));
    });
    $('[data-folder-tools]').hidden = !/^\d+$/.test(state.folder);

    // Pfad wie im Finder: «Mediathek › Ordner»
    crumbs.innerHTML = '';
    var home = el('button', { type: 'button', class: 'crumbs__link', text: 'Mediathek', onclick: function () { openFolder('none'); } });
    dropTarget(home, 'none', 'Mediathek');
    crumbs.appendChild(home);
    if (state.folder !== 'none') {
      crumbs.appendChild(el('span', { class: 'crumbs__sep', text: '›' }));
      crumbs.appendChild(el('strong', { text: state.folder === 'all' ? 'Alle Dateien' : folderName(state.folder) }));
    }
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
    moveSelect.appendChild(el('option', { value: 'none', text: 'Mediathek (ohne Ordner)' }));
    state.folders.forEach(function (f) { moveSelect.appendChild(el('option', { value: String(f.id), text: f.name })); });
  }

  moveSelect.addEventListener('change', function () {
    var value = moveSelect.value;
    if (!value) return;
    var name = value === 'none' ? 'Mediathek' : moveSelect.options[moveSelect.selectedIndex].text;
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

  // Ordner auf der Hauptebene: Doppelklick öffnet (mit der Tastatur: Enter)
  function folderOpeners(node, f) {
    node.addEventListener('dblclick', function () { openFolder(String(f.id)); });
    node.addEventListener('keydown', function (e) { if (e.key === 'Enter') openFolder(String(f.id)); });
    dropTarget(node, String(f.id), f.name);
  }
  var showFolders = function () { return state.folder === 'none' && !state.q; };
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
    var folders = showFolders() ? state.folders : [];
    if (!state.items.length && !folders.length) {
      grid.className = 'grid';
      grid.appendChild(el('p', { class: 'empty', text: state.q ? 'Nichts gefunden.' : 'Hier ist noch nichts.' }));
      return;
    }
    if (view === 'list') renderList(folders); else renderTiles(folders);
  }

  function renderTiles(folders) {
    grid.className = 'grid';
    folders.forEach(function (f) {
      var t = el('button', { type: 'button', class: 'tile tile--folder', title: 'Doppelklick öffnet den Ordner' }, [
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

  function renderList(folders) {
    grid.className = 'media-list';
    var all = el('input', { type: 'checkbox', 'aria-label': 'Alle auswählen' });
    all.checked = state.items.length > 0 && state.selected.length === state.items.length;
    all.addEventListener('change', function () {
      state.selected = all.checked ? state.items.map(function (i) { return String(i.id); }) : [];
      renderGrid();
    });
    var table = el('table', {}, [
      el('thead', {}, [el('tr', {}, [
        el('th', { class: 'media-list__check' }, [all]), el('th', { text: '' }), el('th', { text: 'Name' }),
        el('th', { text: 'Art' }), el('th', { text: 'Grösse' }), el('th', { text: 'Datum' }), el('th', { text: 'Alt-Text' }), el('th', { text: 'Verwendet in' })
      ])])
    ]);
    var body = el('tbody');
    folders.forEach(function (f) {
      var row = el('tr', { class: 'media-list__folder', tabindex: '0', title: 'Doppelklick öffnet den Ordner' }, [
        el('td'), el('td', {}, [el('span', { class: 'folder-icon folder-icon--small' })]),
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
        el('td', {}, [el('button', { type: 'button', class: 'linkbtn', text: item.name, title: 'Details öffnen', onclick: function () { openDetail(item); } })]),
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
    folderSelect.appendChild(el('option', { value: '', text: 'Mediathek (ohne Ordner)' }));
    state.folders.forEach(function (f) { folderSelect.appendChild(el('option', { value: String(f.id), text: f.name })); });
    folderSelect.value = item.folder_id ? String(item.folder_id) : '';
    folderSelect.addEventListener('change', function () {
      save({ folder_id: folderSelect.value }).then(load);
    });
    fields.push(el('label', { class: 'field' }, [el('span', { class: 'field__label', text: 'Ordner' }), folderSelect]));

    var usage = el('p', { class: 'hint', text: 'Verwendung wird geprüft …' });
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
          // Originaldatei unverändert herunterladen (gleiche Qualität wie beim Hochladen), mit dem ursprünglichen Namen
          el('a', { class: 'btn', href: item.url, download: item.name || '', text: 'Original herunterladen' }),
          el('button', { type: 'button', class: 'btn btn--primary', text: 'Fertig', onclick: function () { dialog.close(); } })
        ])
      ])
    ]);
    dialog.addEventListener('close', function () { dialog.remove(); load(); });
    document.body.appendChild(dialog);
    dialog.showModal();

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
    state.folder = 'all';
    $('[data-search]').value = startQuery;
  }
  $('[data-search]').addEventListener('input', function (e) {
    clearTimeout(timer);
    timer = setTimeout(function () { state.q = e.target.value; load(); }, 250);
  });
  $('[data-kind]').addEventListener('change', function (e) { state.kind = e.target.value; load(); });
  var sortSelect = $('[data-sort]');
  sortSelect.value = state.sort;
  if (sortSelect.value !== state.sort) { state.sort = 'new'; sortSelect.value = 'new'; }
  sortSelect.addEventListener('change', function (e) {
    state.sort = e.target.value;
    try { localStorage.setItem('cms_media_sort', state.sort); } catch (err) { /* egal */ }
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
      state.folder = String(res.id);
      load();
    }).catch(function (err) { CMS.toast(err.message, 'error'); });
  });
  $('[data-folder-rename]').addEventListener('click', function () {
    var f = state.folders.filter(function (x) { return String(x.id) === state.folder; })[0];
    if (!f) return;
    var name = prompt('Neuer Name für den Ordner:', f.name);
    if (!name || !name.trim()) return;
    CMS.api('folder_rename', { id: f.id, name: name.trim() }).then(load).catch(function (err) { CMS.toast(err.message, 'error'); });
  });
  $('[data-folder-delete]').addEventListener('click', function (e) {
    var f = state.folders.filter(function (x) { return String(x.id) === state.folder; })[0];
    if (!f) return;
    CMS.confirmInline(e.currentTarget, 'Ordner «' + f.name + '» löschen? Die Dateien bleiben in der Mediathek (ohne Ordner).', function () {
      CMS.api('folder_delete', { id: f.id }).then(function () { state.folder = 'none'; load(); });
    });
  });

  load();
})();
