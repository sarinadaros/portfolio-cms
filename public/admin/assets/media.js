/* Mediathek-Seite: Ordner, Hochladen, Details mit Alt-Text */
(function () {
  'use strict';
  var CMS = window.CMS;
  var el = CMS.el;
  var lib = document.querySelector('[data-library]');
  if (!lib) return;

  var state = { folder: 'all', kind: 'all', q: '', items: [], folders: [], total: 0, unfiled: 0, selected: [] };
  var $ = function (sel) { return lib.querySelector(sel); };
  var foldersBox = $('[data-folders]');
  var grid = $('[data-grid]');
  var fileInput = $('[data-file]');
  var progress = $('[data-progress]');
  var dropzone = $('[data-dropzone]');

  function load() {
    return CMS.api('media_list', { folder: state.folder, kind: state.kind, q: state.q }, 'GET').then(function (res) {
      state.items = res.items;
      state.folders = res.folders;
      state.total = res.total;
      state.unfiled = res.unfiled;
      res.items.forEach(function (i) { CMS.media[i.id] = i; });
      renderFolders();
      renderGrid();
    }).catch(function (err) { CMS.toast(err.message, 'error'); });
  }

  function folderButton(value, name, count) {
    var b = el('button', { type: 'button', class: state.folder === value ? 'is-active' : '', 'data-folder': value }, [
      el('span', { text: name }), el('span', { class: 'folders__count', text: String(count) })
    ]);
    b.addEventListener('click', function () {
      state.folder = value;
      state.selected = [];
      load();
    });
    // Bild auf Ordner ziehen = verschieben
    if (value !== 'all') {
      b.addEventListener('dragover', function (e) {
        if (Array.prototype.indexOf.call(e.dataTransfer.types, 'application/x-media') === -1) return;
        e.preventDefault();
        b.classList.add('is-drop');
      });
      b.addEventListener('dragleave', function () { b.classList.remove('is-drop'); });
      b.addEventListener('drop', function (e) {
        var ids = e.dataTransfer.getData('application/x-media');
        b.classList.remove('is-drop');
        if (!ids) return;
        e.preventDefault();
        moveTo(ids.split(','), value === 'none' ? '' : value, name);
      });
    }
    return b;
  }

  function renderFolders() {
    foldersBox.innerHTML = '';
    foldersBox.appendChild(folderButton('all', 'Alle Dateien', state.total));
    foldersBox.appendChild(folderButton('none', 'Ohne Ordner', state.unfiled));
    if (state.folders.length) foldersBox.appendChild(el('div', { class: 'folders__head', text: 'Ordner' }));
    state.folders.forEach(function (f) {
      foldersBox.appendChild(folderButton(String(f.id), f.name, f.count));
    });
    $('[data-folder-tools]').hidden = !/^\d+$/.test(state.folder);
  }

  /* Mehrere Dateien auswählen (Kästchen links oben) und zusammen in einen Ordner verschieben */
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
    var name = moveSelect.options[moveSelect.selectedIndex].text;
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

  function renderGrid() {
    grid.innerHTML = '';
    // Nur Dateien ausgewählt lassen, die im aktuellen Ordner noch sichtbar sind
    var visible = state.items.map(function (i) { return String(i.id); });
    state.selected = state.selected.filter(function (id) { return visible.indexOf(id) !== -1; });
    renderSelectBar();
    if (!state.items.length) {
      grid.appendChild(el('p', { class: 'empty', text: state.q ? 'Nichts gefunden.' : 'Hier ist noch nichts.' }));
      return;
    }
    state.items.forEach(function (item) {
      var id = String(item.id);
      var t = CMS.tile(item, state.selected.indexOf(id) !== -1);
      t.draggable = true;
      t.addEventListener('dragstart', function (e) {
        // Ist das Bild ausgewählt, werden alle ausgewählten mitgezogen
        var ids = state.selected.indexOf(id) !== -1 ? state.selected : [id];
        e.dataTransfer.setData('application/x-media', ids.join(','));
        e.dataTransfer.effectAllowed = 'move';
      });
      t.addEventListener('click', function () { openDetail(item); });

      var box = el('input', { type: 'checkbox', 'aria-label': 'Auswählen: ' + item.name });
      box.checked = state.selected.indexOf(id) !== -1;
      box.addEventListener('change', function () {
        if (box.checked) state.selected.push(id);
        else state.selected = state.selected.filter(function (x) { return x !== id; });
        t.classList.toggle('is-selected', box.checked);
        renderSelectBar();
      });
      grid.appendChild(el('div', { class: 'tile-wrap' }, [t, el('label', { class: 'tile-pick', title: 'Auswählen' }, [box])]));
    });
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
      res.usage.forEach(function (u, i) {
        if (i) usage.appendChild(document.createTextNode(', '));
        usage.appendChild(u.id
          ? el('a', { href: CMS.base + '/admin/edit.php?id=' + u.id, text: u.title })
          : el('a', { href: CMS.base + '/admin/settings.php', text: u.title }));
      });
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
  $('[data-search]').addEventListener('input', function (e) {
    clearTimeout(timer);
    timer = setTimeout(function () { state.q = e.target.value; load(); }, 250);
  });
  $('[data-kind]').addEventListener('change', function (e) { state.kind = e.target.value; load(); });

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
    CMS.confirmInline(e.currentTarget, 'Ordner «' + f.name + '» löschen? Die Dateien landen in «Ohne Ordner».', function () {
      CMS.api('folder_delete', { id: f.id }).then(function () { state.folder = 'all'; load(); });
    });
  });

  load();
})();
