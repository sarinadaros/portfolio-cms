/*
 * Auswahlfenster für Bilder/Videos aus der Mediathek (mit Hochladen direkt im Fenster).
 * Verwendung: CMS.pickMedia({ kind: 'image', multiple: true }).then(function (items) { ... })
 */
(function () {
  'use strict';
  var CMS = window.CMS;
  var el = CMS.el;
  CMS.media = CMS.media || {};

  /** Mehrere Dateien hochladen und Fortschritt anzeigen */
  CMS.uploadFiles = function (files, folderId, progressBox) {
    var list = Array.prototype.slice.call(files);
    var results = [];
    var chain = Promise.resolve();
    list.forEach(function (file) {
      var bar = el('progress', { max: '1', value: '0' });
      var row = el('div', { class: 'upload-row' }, [el('span', { text: file.name }), bar]);
      if (progressBox) progressBox.appendChild(row);
      chain = chain.then(function () {
        return CMS.upload(file, folderId, function (p) { bar.value = p; })
          .then(function (item) {
            CMS.media[item.id] = item;
            results.push(item);
            row.remove();
          })
          .catch(function (err) {
            row.classList.add('is-error');
            row.lastChild.replaceWith(el('span', { text: err.message }));
            setTimeout(function () { row.remove(); }, 8000);
          });
      });
    });
    return chain.then(function () { return results; });
  };

  var kindLabel = { image: 'Bilder', video: 'Videos', font: 'Schriften', file: 'Dateien' };
  var accept = { image: 'image/*', video: 'video/*', font: '.woff2,.woff', file: '.pdf' };

  CMS.tile = function (item, selected) {
    return el('button', { type: 'button', class: 'tile' + (selected ? ' is-selected' : ''), 'data-id': item.id, title: item.name }, [
      el('span', { class: 'tile__img' }, [
        item.thumb ? el('img', { src: item.thumb, alt: '', loading: 'lazy' }) : el('span', { class: 'tile__kind', text: item.name.split('.').pop() })
      ]),
      item.kind === 'image' && !item.alt.de ? el('span', { class: 'tile__noalt', title: 'Alt-Text fehlt' }) : null,
      el('span', { class: 'tile__check', text: '✓' }),
      el('span', { class: 'tile__name', text: item.name })
    ]);
  };

  CMS.pickMedia = function (opts) {
    opts = opts || {};
    var kind = opts.kind || 'image';
    var multiple = !!opts.multiple;
    var state = { folder: localStorage.getItem('cms_pick_folder') || 'all', q: '', items: [], folders: [], selected: [] };

    return new Promise(function (resolve) {
      var grid = el('div', { class: 'grid' });
      var folderSelect = el('select', { 'aria-label': 'Ordner' });
      var search = el('input', { type: 'search', placeholder: 'Suchen …', 'aria-label': 'Suchen' });
      var fileInput = el('input', { type: 'file', accept: accept[kind] || '', multiple: true, hidden: true });
      var progress = el('div', { class: 'uploads-progress' });
      var count = el('span', { class: 'hint' });
      var choose = el('button', { type: 'button', class: 'btn btn--primary', disabled: true, text: multiple ? 'Auswählen' : 'Übernehmen' });

      var dialog = el('dialog', {}, [
        el('div', { class: 'dlg' }, [
          el('div', { class: 'dlg__head' }, [
            el('h2', { text: (multiple ? kindLabel[kind] : ({ video: 'Video', font: 'Schrift' }[kind] || 'Bild')) + ' auswählen' }),
            el('button', { type: 'button', class: 'icon-btn', 'aria-label': 'Schliessen', text: '✕', onclick: function () { finish(null); } })
          ]),
          el('div', { class: 'dlg__body' }, [
            el('div', { class: 'lib-toolbar' }, [
              folderSelect, search, el('span', { class: 'spacer' }),
              el('button', { type: 'button', class: 'btn btn--small', text: '↑ Hochladen', onclick: function () { fileInput.click(); } }),
              fileInput
            ]),
            progress,
            el('div', { class: 'dropzone', text: 'Dateien hierher ziehen, um sie hochzuladen' }),
            grid
          ]),
          el('div', { class: 'dlg__foot' }, [
            count,
            el('button', { type: 'button', class: 'btn', text: 'Abbrechen', onclick: function () { finish(null); } }),
            choose
          ])
        ])
      ]);
      var dropzone = dialog.querySelector('.dropzone');
      document.body.appendChild(dialog);
      dialog.showModal();

      function finish(result) {
        dialog.close();
        dialog.remove();
        resolve(result);
      }
      dialog.addEventListener('cancel', function (e) { e.preventDefault(); finish(null); });

      function updateFoot() {
        choose.disabled = state.selected.length === 0;
        count.textContent = multiple && state.selected.length ? state.selected.length + ' ausgewählt' : '';
      }

      function renderFolders() {
        folderSelect.innerHTML = '';
        folderSelect.appendChild(el('option', { value: 'all', text: 'Alle Ordner' }));
        folderSelect.appendChild(el('option', { value: 'none', text: 'Ohne Ordner' }));
        state.folders.forEach(function (f) {
          folderSelect.appendChild(el('option', { value: String(f.id), text: f.name + ' (' + f.count + ')' }));
        });
        folderSelect.value = state.folder;
        if (folderSelect.value !== state.folder) { state.folder = 'all'; folderSelect.value = 'all'; }
      }

      function renderGrid() {
        grid.innerHTML = '';
        if (!state.items.length) {
          grid.appendChild(el('p', { class: 'empty', text: 'Hier ist noch nichts. Lade Dateien hoch oder wähle einen anderen Ordner.' }));
          return;
        }
        state.items.forEach(function (item) {
          var t = CMS.tile(item, state.selected.indexOf(item.id) !== -1);
          t.addEventListener('click', function () {
            var i = state.selected.indexOf(item.id);
            if (multiple) {
              if (i === -1) state.selected.push(item.id); else state.selected.splice(i, 1);
              t.classList.toggle('is-selected', i === -1);
            } else {
              state.selected = [item.id];
              grid.querySelectorAll('.tile').forEach(function (x) { x.classList.toggle('is-selected', x === t); });
            }
            updateFoot();
          });
          t.addEventListener('dblclick', function () {
            if (!multiple) finish([item]);
          });
          grid.appendChild(t);
        });
      }

      function load() {
        return CMS.api('media_list', { kind: kind, folder: state.folder, q: state.q }, 'GET').then(function (res) {
          state.items = res.items;
          state.folders = res.folders;
          res.items.forEach(function (i) { CMS.media[i.id] = i; });
          renderFolders();
          renderGrid();
        }).catch(function (err) { CMS.toast(err.message, 'error'); });
      }

      folderSelect.addEventListener('change', function () {
        state.folder = folderSelect.value;
        try { localStorage.setItem('cms_pick_folder', state.folder); } catch (e) { /* privat */ }
        load();
      });
      var timer;
      search.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () { state.q = search.value; load(); }, 250);
      });

      function handleFiles(files) {
        var folderId = /^\d+$/.test(state.folder) ? state.folder : '';
        CMS.uploadFiles(files, folderId, progress).then(function (items) {
          var fitting = items.filter(function (i) { return i.kind === kind; });
          if (items.length && !fitting.length) CMS.toast('Hochgeladen, aber kein passender Dateityp für diesen Block.', 'warn');
          fitting.forEach(function (i) {
            if (multiple) state.selected.push(i.id); else state.selected = [i.id];
          });
          updateFoot();
          return load();
        });
      }
      fileInput.addEventListener('change', function () { handleFiles(fileInput.files); fileInput.value = ''; });
      ['dragenter', 'dragover'].forEach(function (ev) {
        dialog.addEventListener(ev, function (e) {
          if (e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') !== -1) {
            e.preventDefault();
            dropzone.classList.add('is-drop');
          }
        });
      });
      dialog.addEventListener('dragleave', function (e) { if (e.target === dropzone) dropzone.classList.remove('is-drop'); });
      dialog.addEventListener('drop', function (e) {
        if (!e.dataTransfer || !e.dataTransfer.files.length) return;
        e.preventDefault();
        dropzone.classList.remove('is-drop');
        handleFiles(e.dataTransfer.files);
      });

      choose.addEventListener('click', function () {
        finish(state.selected.map(function (id) { return CMS.media[id]; }).filter(Boolean));
      });

      load();
    });
  };
})();
