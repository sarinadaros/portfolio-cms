/*
 * Baukasten-Editor: Blöcke hinzufügen, bearbeiten, verschieben, löschen.
 * Die Blöcke werden beim Speichern als JSON ins Formular geschrieben (Feld «blocks»).
 *
 * Neuen Block-Typ ergänzen: unten in «defs» eintragen (und in inc/blocks.php).
 */
(function () {
  'use strict';
  var CMS = window.CMS;
  var el = CMS.el;
  var form = document.querySelector('[data-editor-form]');
  if (!form) return;

  var data = JSON.parse(document.getElementById('editor-data').textContent);
  var blocks = Array.isArray(data.blocks) ? data.blocks : [];
  CMS.media = Object.assign(CMS.media || {}, data.media || {});

  var root = form.querySelector('[data-blocks-editor]');
  var blocksInput = form.querySelector('[data-blocks-input]');
  var actionInput = form.querySelector('[data-action]');
  var saveBtn = document.querySelector('[data-save]');
  var dirty = false;
  var collapsed = {};

  function markDirty() {
    dirty = true;
    if (saveBtn) saveBtn.classList.add('is-dirty');
  }
  form.addEventListener('input', markDirty);
  form.addEventListener('change', markDirty);

  function uid() {
    return Math.random().toString(36).slice(2, 10);
  }

  function tr(v) {
    return v && typeof v === 'object' ? v : { de: v || '', en: '' };
  }

  function stripHtml(html) {
    var d = document.createElement('div');
    d.innerHTML = html || '';
    return d.textContent.replace(/\s+/g, ' ').trim();
  }

  /* ---------- Bausteine für Formulare ---------- */

  /** Einzeiliges oder mehrzeiliges Textfeld in DE und EN */
  function trField(obj, key, label, opts) {
    opts = opts || {};
    obj[key] = tr(obj[key]);
    var wrap = el('div', { class: 'field' });
    if (label) wrap.appendChild(el('span', { class: 'field__label', text: label }));
    ['de', 'en'].forEach(function (lang) {
      var input = opts.multiline
        ? el('textarea', { rows: opts.rows || 2, class: 'lang-' + lang, placeholder: (opts.placeholder || '') + (lang === 'en' ? ' (EN)' : '') })
        : el('input', { type: 'text', class: 'lang-' + lang, placeholder: (opts.placeholder || '') + (lang === 'en' ? ' (EN)' : '') });
      input.value = obj[key][lang] || '';
      input.addEventListener('input', function () {
        obj[key][lang] = input.value;
        refreshSummary();
      });
      if (opts.multiline) CMS.autosize(input);
      wrap.appendChild(input);
    });
    return wrap;
  }

  /** Einfaches Textfeld ohne Übersetzung (z. B. Name, Firma) */
  function textField(obj, key, label, placeholder) {
    var input = el('input', { type: 'text', placeholder: placeholder || '' });
    input.value = obj[key] || '';
    input.addEventListener('input', function () {
      obj[key] = input.value;
      refreshSummary();
    });
    return el('label', { class: 'field' }, [el('span', { class: 'field__label', text: label }), input]);
  }

  /** Auswahlfeld */
  function selectField(obj, key, label, options, onChange) {
    var s = el('select');
    options.forEach(function (o) {
      s.appendChild(el('option', { value: String(o[0]), text: o[1] }));
    });
    s.value = String(obj[key]);
    s.addEventListener('change', function () {
      obj[key] = typeof obj[key] === 'number' ? Number(s.value) : s.value;
      if (onChange) onChange();
    });
    return el('label', { class: 'field' }, [el('span', { class: 'field__label', text: label }), s]);
  }

  function checkField(obj, key, label, onChange) {
    var c = el('input', { type: 'checkbox' });
    c.checked = !!obj[key];
    c.addEventListener('change', function () {
      obj[key] = c.checked;
      if (onChange) onChange();
    });
    return el('label', { class: 'check' }, [c, label]);
  }

  /** Text mit Formatierung (fett, kursiv, Link, Zwischentitel, Listen) in DE und EN */
  function richField(obj, key, label, placeholder) {
    obj[key] = tr(obj[key]);
    var wrap = el('div', { class: 'field' });
    if (label) wrap.appendChild(el('span', { class: 'field__label', text: label }));
    ['de', 'en'].forEach(function (lang) {
      wrap.appendChild(rte(obj[key], lang, (placeholder || 'Text schreiben …') + (lang === 'en' ? ' (English)' : '')));
    });
    return wrap;
  }

  function rte(target, lang, placeholder) {
    var area = el('div', { class: 'rte__area', contenteditable: 'true', 'data-placeholder': placeholder, role: 'textbox', 'aria-multiline': 'true' });
    area.innerHTML = target[lang] || '';
    var sync = function () {
      var html = area.innerHTML;
      if (stripHtml(html) === '' && !/<(img|br)/.test(html.replace(/<br>$/, ''))) html = '';
      if (html === '' && area.innerHTML !== '') area.innerHTML = '';
      target[lang] = html;
      refreshSummary();
    };
    area.addEventListener('input', sync);
    area.addEventListener('focus', function () { document.execCommand('defaultParagraphSeparator', false, 'p'); });
    area.addEventListener('paste', function (e) {
      // Nur reinen Text einfügen, damit keine fremden Formatierungen mitkommen
      e.preventDefault();
      var text = (e.clipboardData || window.clipboardData).getData('text/plain');
      var paras = text.replace(/\r/g, '').split(/\n{2,}/).map(function (p) {
        var esc = p.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        return esc.replace(/\n/g, '<br>');
      });
      if (paras.length === 1) document.execCommand('insertHTML', false, paras[0]);
      else document.execCommand('insertHTML', false, '<p>' + paras.join('</p><p>') + '</p>');
    });
    area.addEventListener('keydown', function (e) {
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); link(); }
    });

    function cmd(name, value) {
      area.focus();
      document.execCommand(name, false, value || null);
      sync();
    }
    function link() {
      var sel = window.getSelection();
      var a = sel && sel.anchorNode ? (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement).closest('a') : null;
      var current = a ? a.getAttribute('href') : 'https://';
      var url = prompt('Link-Adresse (leer lassen, um den Link zu entfernen):', current);
      if (url === null) return;
      url = url.trim();
      if (url === '' || url === 'https://') { cmd('unlink'); return; }
      if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(url)) url = 'mailto:' + url;
      else if (!/^(https?:|mailto:|tel:|\/|#)/i.test(url)) url = 'https://' + url;
      cmd('createLink', url);
    }
    var btn = function (label, title, fn) {
      return el('button', { type: 'button', title: title, html: label, onmousedown: function (e) { e.preventDefault(); }, onclick: fn });
    };
    var bar = el('div', { class: 'rte__bar' }, [
      btn('<b>B</b>', 'Fett (Cmd/Ctrl+B)', function () { cmd('bold'); }),
      btn('<i>I</i>', 'Kursiv (Cmd/Ctrl+I)', function () { cmd('italic'); }),
      btn('Link', 'Link (Cmd/Ctrl+K)', link),
      el('span', { class: 'sep' }),
      btn('Titel', 'Zwischentitel', function () { cmd('formatBlock', '<h3>'); }),
      btn('Klein', 'Kleiner Titel', function () { cmd('formatBlock', '<h4>'); }),
      btn('¶', 'Normaler Absatz', function () { cmd('formatBlock', '<p>'); }),
      el('span', { class: 'sep' }),
      btn('• Liste', 'Aufzählung', function () { cmd('insertUnorderedList'); }),
      btn('1. Liste', 'Nummerierte Liste', function () { cmd('insertOrderedList'); }),
      el('span', { class: 'sep' }),
      btn('✕', 'Formatierung entfernen', function () { cmd('removeFormat'); cmd('unlink'); })
    ]);
    return el('div', { class: 'rte lang-' + lang }, [bar, area]);
  }

  /** Bild- oder Video-Feld mit Vorschau, Auswahl aus der Mediathek und Hochladen per Ziehen */
  function mediaField(obj, key, kind, label, opts) {
    opts = opts || {};
    var wrap = el('div', { class: 'field' });
    if (label) wrap.appendChild(el('span', { class: 'field__label', text: label }));
    var slot = el('div', { class: 'media-slot' });
    var altBox = el('div');
    wrap.appendChild(slot);
    wrap.appendChild(altBox);

    function pick() {
      CMS.pickMedia({ kind: kind }).then(function (items) {
        if (items && items[0]) {
          obj[key] = items[0].id;
          markDirty();
          render();
          refreshSummary();
        }
      });
    }

    function render() {
      slot.innerHTML = '';
      altBox.innerHTML = '';
      var m = CMS.media[obj[key]];
      if (!obj[key] || !m) {
        slot.appendChild(el('div', { class: 'media-slot__empty' }, [
          el('span', { text: kind === 'video' ? 'Noch kein Video' : 'Noch kein Bild' }),
          el('button', { type: 'button', class: 'btn btn--small', text: 'Aus Mediathek wählen', onclick: pick }),
          el('span', { class: 'hint', text: 'oder Datei hierher ziehen' })
        ]));
        return;
      }
      if (m.kind === 'image') {
        slot.appendChild(el('img', { src: m.thumb, alt: '' }));
      } else if (m.kind === 'video') {
        slot.appendChild(el('video', { src: m.url, muted: true, playsinline: true, preload: 'metadata', style: 'max-height:320px' }));
      } else {
        slot.appendChild(el('div', { class: 'media-slot__file', text: m.name }));
      }
      slot.appendChild(el('div', { class: 'media-slot__bar' }, [
        el('button', { type: 'button', class: 'btn btn--small', text: 'Ersetzen', onclick: pick }),
        opts.removable === false ? null : el('button', { type: 'button', class: 'btn btn--small', text: 'Entfernen', onclick: function () {
          obj[key] = 0; markDirty(); render(); refreshSummary();
        } })
      ]));
      if (m.kind === 'image' && opts.alt !== false) altBox.appendChild(altField(m));
    }

    dropUpload(slot, kind, function (items) {
      obj[key] = items[0].id;
      markDirty();
      render();
      refreshSummary();
    });
    render();
    return wrap;
  }

  /**
   * Liste von Einträgen (z. B. Fragen im Akkordeon): verschieben, entfernen, hinzufügen.
   * fields(item, i) gibt die Formularfelder für einen Eintrag zurück.
   */
  function itemList(d, opts, rerender) {
    var list = el('div', { class: 'item-list' });
    d.items.forEach(function (item, i) {
      var change = function (fn) { return function () { fn(); markDirty(); rerender(); }; };
      list.appendChild(el('div', { class: 'item-list__item' }, [
        el('div', { class: 'item-list__head' }, [
          el('strong', { text: opts.label + ' ' + (i + 1) }),
          el('span', { class: 'block-card__tools' }, [
            el('button', { type: 'button', class: 'icon-btn', title: 'Nach oben', 'aria-label': 'Nach oben', text: '↑', disabled: i === 0,
              onclick: change(function () { d.items.splice(i - 1, 0, d.items.splice(i, 1)[0]); }) }),
            el('button', { type: 'button', class: 'icon-btn', title: 'Nach unten', 'aria-label': 'Nach unten', text: '↓', disabled: i === d.items.length - 1,
              onclick: change(function () { d.items.splice(i + 1, 0, d.items.splice(i, 1)[0]); }) }),
            el('button', { type: 'button', class: 'icon-btn icon-btn--danger', title: 'Entfernen', 'aria-label': 'Entfernen', text: '✕',
              onclick: change(function () { d.items.splice(i, 1); }) })
          ])
        ])
      ].concat(opts.fields(item, i))));
    });
    var add = d.items.length < opts.max && opts.create
      ? el('button', { type: 'button', class: 'btn btn--small', text: '+ ' + opts.label, onclick: function () {
        d.items.push(opts.create()); markDirty(); rerender();
      } })
      : null;
    return [list, add];
  }

  /** Einfaches Adressfeld (Link) */
  function urlField(obj, key, label) {
    var input = el('input', { type: 'text', placeholder: 'https://… oder /kontakt' });
    input.value = obj[key] || '';
    input.addEventListener('input', function () { obj[key] = input.value.trim(); });
    return el('label', { class: 'field' }, [el('span', { class: 'field__label', text: label }), input]);
  }

  /** Alt-Text direkt hier bearbeiten – er wird in der Mediathek gespeichert und überall verwendet */
  function altField(m) {
    var wrap = el('div', { class: 'field', style: 'margin:.6rem 0 0' });
    wrap.appendChild(el('span', { class: 'field__label', text: 'Alt-Text (Bildbeschreibung, gilt überall)' }));
    var note = el('span', { class: 'saved-note', text: 'gespeichert' });
    // Hinweis, solange der deutsche Alt-Text fehlt (wichtig für Google und für blinde Menschen)
    var missing = el('p', { class: 'alt-missing', text: 'Alt-Text fehlt: wichtig für Google und Barrierefreiheit.' });
    var checkMissing = function (value) { missing.hidden = value.trim() !== ''; };
    ['de', 'en'].forEach(function (lang) {
      var input = el('input', { type: 'text', class: 'lang-' + lang, placeholder: lang === 'de' ? 'Was ist auf dem Bild zu sehen?' : 'Alt text (English)' });
      input.value = (m.alt && m.alt[lang]) || '';
      if (lang === 'de') checkMissing(input.value);
      var timer;
      input.addEventListener('input', function (e) {
        e.stopPropagation(); // betrifft nicht den Seiteninhalt
        if (lang === 'de') checkMissing(input.value);
        clearTimeout(timer);
        timer = setTimeout(function () {
          var payload = { id: m.id };
          payload['alt_' + lang] = input.value;
          CMS.api('media_update', payload).then(function (res) {
            CMS.media[m.id] = res.item;
            note.classList.add('is-visible');
            setTimeout(function () { note.classList.remove('is-visible'); }, 1500);
          }).catch(function (err) { CMS.toast(err.message, 'error'); });
        }, 600);
      });
      input.addEventListener('change', function (e) { e.stopPropagation(); });
      wrap.appendChild(input);
    });
    wrap.appendChild(note);
    wrap.appendChild(missing);
    return wrap;
  }

  /** Dateien auf ein Feld ziehen = hochladen */
  function dropUpload(zone, kind, done) {
    var isFiles = function (e) { return e.dataTransfer && Array.prototype.indexOf.call(e.dataTransfer.types, 'Files') !== -1; };
    zone.addEventListener('dragover', function (e) {
      if (!isFiles(e)) return;
      e.preventDefault();
      zone.classList.add('is-drop');
    });
    zone.addEventListener('dragleave', function () { zone.classList.remove('is-drop'); });
    zone.addEventListener('drop', function (e) {
      if (!isFiles(e)) return;
      e.preventDefault();
      e.stopPropagation();
      zone.classList.remove('is-drop');
      var box = el('div', { class: 'uploads-progress' });
      zone.parentNode.insertBefore(box, zone.nextSibling);
      CMS.uploadFiles(e.dataTransfer.files, '', box).then(function (items) {
        box.remove();
        var fitting = items.filter(function (i) { return i.kind === kind; });
        if (fitting.length) done(fitting);
        else if (items.length) CMS.toast('Dieser Dateityp passt nicht in diesen Block.', 'warn');
      });
    });
  }

  /** Galerie: mehrere Bilder, sortierbar, mit Bildunterschrift */
  function galleryField(d) {
    d.items = Array.isArray(d.items) ? d.items : [];
    var wrap = el('div', { class: 'field' });
    var grid = el('div', { class: 'gallery-edit' });
    wrap.appendChild(grid);

    function add(items) {
      items.forEach(function (m) { d.items.push({ media_id: m.id, caption: { de: '', en: '' } }); });
      markDirty();
      render();
      refreshSummary();
    }

    function render() {
      grid.innerHTML = '';
      d.items.forEach(function (item, i) {
        var m = CMS.media[item.media_id];
        item.caption = tr(item.caption);
        var cap = ['de', 'en'].map(function (lang) {
          var input = el('input', { type: 'text', class: 'lang-' + lang, placeholder: 'Bildunterschrift' + (lang === 'en' ? ' (EN)' : '') });
          input.value = item.caption[lang] || '';
          input.addEventListener('input', function () { item.caption[lang] = input.value; });
          return input;
        });
        grid.appendChild(el('div', { class: 'gallery-edit__item', draggable: 'true', 'data-index': i }, [
          m && m.thumb ? el('img', { src: m.thumb, alt: '' }) : el('div', { style: 'aspect-ratio:1', text: '?' }),
          el('button', { type: 'button', class: 'gallery-edit__remove', 'aria-label': 'Bild entfernen', text: '×', onclick: function () {
            d.items.splice(i, 1); markDirty(); render(); refreshSummary();
          } })
        ].concat(cap)));
      });
      grid.appendChild(el('button', { type: 'button', class: 'gallery-edit__add', text: '+ Bilder hinzufügen', onclick: function () {
        CMS.pickMedia({ kind: 'image', multiple: true }).then(function (items) { if (items) add(items); });
      } }));
    }

    CMS.sortable(grid, '.gallery-edit__item', function () {
      var order = Array.prototype.map.call(grid.querySelectorAll('.gallery-edit__item'), function (n) {
        return d.items[Number(n.getAttribute('data-index'))];
      });
      d.items = order;
      markDirty();
      render();
    });
    dropUpload(grid, 'image', add);
    render();
    wrap.appendChild(el('p', { class: 'hint', text: 'Ziehen zum Sortieren. Bilder vom Computer direkt hierher ziehen zum Hochladen. Auf der Website öffnet ein Klick die Lightbox.' }));
    return wrap;
  }

  /* ---------- Block-Typen ---------- */

  var widthOptions = [['normal', 'Textbreite'], ['wide', 'Breit'], ['full', 'Ganze Bildschirmbreite']];

  var defs = {
    intro: {
      label: 'Einleitung', desc: 'Kurzer Einstieg im Stil «Lead»',
      create: function () { return { text: { de: '', en: '' } }; },
      form: function (d) {
        return [trField(d, 'text', null, { placeholder: 'Kurze Einleitung, 1–3 Sätze', multiline: true, rows: 3 })];
      },
      summary: function (d) { return tr(d.text).de; }
    },
    heading: {
      label: 'Überschrift', desc: 'Grosser Titel',
      create: function () { return { text: { de: '', en: '' }, size: 'l', align: 'left' }; },
      form: function (d) {
        return [
          trField(d, 'text', null, { placeholder: 'Überschrift', multiline: true, rows: 1 }),
          el('div', { class: 'opts' }, [
            selectField(d, 'size', 'Textstil', [['xl', 'H1 (gross)'], ['l', 'H2 (mittel)'], ['m', 'H3 (klein)']], refreshSummary),
            selectField(d, 'align', 'Ausrichtung', [['left', 'Links'], ['center', 'Zentriert']])
          ])
        ];
      },
      summary: function (d) { return tr(d.text).de; }
    },
    text: {
      label: 'Text', desc: 'Absätze, Links, Listen',
      create: function () { return { html: { de: '', en: '' }, width: 'normal' }; },
      form: function (d) {
        return [
          richField(d, 'html'),
          el('div', { class: 'opts' }, [selectField(d, 'width', 'Breite', [['narrow', 'Schmal'], ['normal', 'Normal'], ['wide', 'Breit']])])
        ];
      },
      summary: function (d) { return stripHtml(tr(d.html).de); }
    },
    columns: {
      label: 'Spalten', desc: '2–3 Texte nebeneinander',
      create: function () { return { cols: [{ de: '', en: '' }, { de: '', en: '' }] }; },
      form: function (d, rerender) {
        var count = { n: d.cols.length };
        var grid = el('div', { class: 'cols-editor', style: '--n:' + d.cols.length });
        d.cols.forEach(function (c, i) {
          d.cols[i] = tr(c);
          grid.appendChild(richField(d.cols, i, 'Spalte ' + (i + 1)));
        });
        return [
          grid,
          el('div', { class: 'opts' }, [selectField(count, 'n', 'Anzahl Spalten', [[2, '2 Spalten'], [3, '3 Spalten']], function () {
            while (d.cols.length < count.n) d.cols.push({ de: '', en: '' });
            if (d.cols.length > count.n) d.cols = d.cols.slice(0, count.n);
            rerender();
          })]),
          el('p', { class: 'hint', text: 'Auf dem Handy stehen die Spalten untereinander.' })
        ];
      },
      summary: function (d) { return d.cols.map(function (c) { return stripHtml(tr(c).de); }).join(' | '); }
    },
    image: {
      label: 'Bild', desc: 'Ein Bild mit Bildunterschrift',
      create: function () { return { media_id: 0, width: 'wide', caption: { de: '', en: '' } }; },
      form: function (d) {
        return [
          mediaField(d, 'media_id', 'image'),
          trField(d, 'caption', 'Bildunterschrift (optional)'),
          el('div', { class: 'opts' }, [selectField(d, 'width', 'Breite', widthOptions)])
        ];
      },
      summary: function (d) { var m = CMS.media[d.media_id]; return m ? m.name : ''; }
    },
    image_text: {
      label: 'Bild + Text', desc: 'Bild und Text nebeneinander',
      create: function () { return { media_id: 0, side: 'left', html: { de: '', en: '' } }; },
      form: function (d) {
        return [
          el('div', { class: 'image-text-edit' }, [mediaField(d, 'media_id', 'image'), richField(d, 'html')]),
          el('div', { class: 'opts' }, [selectField(d, 'side', 'Bild', [['left', 'Links'], ['right', 'Rechts']])])
        ];
      },
      summary: function (d) { return stripHtml(tr(d.html).de); }
    },
    video: {
      label: 'Video', desc: 'Upload, YouTube oder Vimeo',
      create: function () {
        return { source: 'youtube', url: '', media_id: 0, poster_id: 0, width: 'wide', loop: false, caption: { de: '', en: '' } };
      },
      form: function (d, rerender) {
        var parts = [el('div', { class: 'opts' }, [
          selectField(d, 'source', 'Quelle', [
            ['youtube', 'YouTube'],
            ['vimeo', 'Vimeo'],
            ['upload', 'Eigene Datei (Mediathek)'],
            ['link', 'Link zu MP4-Datei']
          ], rerender),
          selectField(d, 'width', 'Breite', widthOptions)
        ])];
        if (d.source === 'upload') {
          parts.push(mediaField(d, 'media_id', 'video'));
        } else {
          var placeholders = { youtube: 'https://www.youtube.com/watch?v=…', vimeo: 'https://vimeo.com/123456789' };
          var input = el('input', { type: 'url', placeholder: placeholders[d.source] || 'https://…/video.mp4' });
          input.value = d.url || '';
          input.addEventListener('input', function () { d.url = input.value.trim(); refreshSummary(); });
          parts.push(el('label', { class: 'field' }, [el('span', { class: 'field__label', text: 'Adresse des Videos' }), input]));
        }
        if (d.source === 'upload' || d.source === 'link') {
          parts.push(checkField(d, 'loop', 'Automatisch als Loop abspielen (ohne Ton, ohne Steuerung) – gut für kurze Clips'));
          parts.push(mediaField(d, 'poster_id', 'image', 'Vorschaubild (optional)', { alt: false }));
        } else {
          parts.push(el('p', { class: 'hint', text: 'YouTube wird ohne Tracking-Cookies (youtube-nocookie) eingebettet, Vimeo mit «Do not track».' }));
        }
        parts.push(trField(d, 'caption', 'Bildunterschrift (optional)'));
        return parts;
      },
      summary: function (d) {
        if (d.source === 'upload') { var m = CMS.media[d.media_id]; return m ? m.name : ''; }
        return d.url || '';
      }
    },
    gallery: {
      label: 'Galerie', desc: 'Mehrere Bilder mit Lightbox',
      create: function () { return { items: [], columns: 3, crop: false }; },
      form: function (d) {
        return [
          galleryField(d),
          el('div', { class: 'opts' }, [
            selectField(d, 'columns', 'Spalten', [[2, '2'], [3, '3'], [4, '4']]),
            checkField(d, 'crop', 'Bilder quadratisch zuschneiden')
          ])
        ];
      },
      summary: function (d) { return (d.items || []).length + ' Bilder'; }
    },
    quote: {
      label: 'Zitat', desc: 'Hervorgehobener Satz',
      create: function () { return { text: { de: '', en: '' }, author: { de: '', en: '' } }; },
      form: function (d) {
        return [
          trField(d, 'text', 'Zitat', { multiline: true, rows: 2 }),
          trField(d, 'author', 'Von (optional)', { placeholder: 'z. B. Name, Firma' })
        ];
      },
      summary: function (d) { return tr(d.text).de; }
    },
    spacer: {
      label: 'Abstand', desc: 'Leerer Raum',
      create: function () { return { size: 'm' }; },
      form: function (d) {
        return [el('div', { class: 'opts' }, [selectField(d, 'size', 'Höhe', [['s', 'Klein'], ['m', 'Mittel'], ['l', 'Gross']])])];
      },
      summary: function (d) { return { s: 'Klein', m: 'Mittel', l: 'Gross' }[d.size] || ''; }
    },
    projects: {
      label: 'Projektliste', desc: 'Raster mit deinen Projekten',
      create: function () { return { filter: true, category: 0, limit: 0 }; },
      form: function (d) {
        var cats = [[0, 'Alle Kategorien']].concat((data.categories || []).map(function (c) { return [c.id, 'Nur: ' + c.name]; }));
        var limit = el('input', { type: 'number', min: '0', step: '1', style: 'width:7rem' });
        limit.value = d.limit || 0;
        limit.addEventListener('input', function () { d.limit = Math.max(0, parseInt(limit.value, 10) || 0); });
        return [
          el('div', { class: 'opts' }, [
            selectField(d, 'category', 'Welche Projekte', cats),
            el('label', { class: 'field' }, [el('span', { class: 'field__label', text: 'Anzahl (0 = alle)' }), limit])
          ]),
          checkField(d, 'filter', 'Filter-Buttons nach Kategorie anzeigen'),
          el('p', { class: 'hint', text: 'Zeigt alle veröffentlichten Projekte in der Reihenfolge aus der Übersicht. Spalten und Bildformat stellst du unter Einstellungen → Darstellung ein.' })
        ];
      },
      summary: function (d) { return d.filter ? 'mit Filter' : ''; }
    },
    buttons: {
      label: 'Buttons', desc: '1–3 Buttons, z. B. Kontakt',
      create: function () { return { items: [{ label: { de: '', en: '' }, url: '', style: 'primary', new_tab: false }], align: 'left' }; },
      form: function (d, rerender) {
        var list = el('div', { class: 'buttons-edit' });
        d.items.forEach(function (item, i) {
          var url = el('input', { type: 'text', placeholder: 'https://… oder /kontakt oder mailto:name@…' });
          url.value = item.url || '';
          url.addEventListener('input', function () { item.url = url.value.trim(); });
          list.appendChild(el('div', { class: 'buttons-edit__item' }, [
            trField(item, 'label', 'Button ' + (i + 1) + ': Text', { placeholder: 'z. B. Kontakt aufnehmen' }),
            el('label', { class: 'field' }, [el('span', { class: 'field__label', text: 'Adresse' }), url]),
            el('div', { class: 'opts' }, [
              selectField(item, 'style', 'Art', [['primary', 'Hauptbutton'], ['secondary', 'Nebenbutton']]),
              checkField(item, 'new_tab', 'In neuem Tab öffnen'),
              d.items.length > 1 ? el('button', { type: 'button', class: 'btn btn--small', text: 'Entfernen', onclick: function () {
                d.items.splice(i, 1); markDirty(); rerender();
              } }) : null
            ])
          ]));
        });
        return [
          list,
          el('div', { class: 'opts' }, [
            selectField(d, 'align', 'Ausrichtung', [['left', 'Links'], ['center', 'Zentriert'], ['right', 'Rechts']]),
            d.items.length < 3 ? el('button', { type: 'button', class: 'btn btn--small', text: '+ Button', onclick: function () {
              d.items.push({ label: { de: '', en: '' }, url: '', style: 'secondary', new_tab: false }); markDirty(); rerender();
            } }) : null
          ]),
          el('p', { class: 'hint', text: 'Eigene Seite: /kuerzel (z. B. /kontakt), Projekt: /projekt/kuerzel. Externe Seiten mit https://. Ein Button ohne Text oder Adresse wird nicht angezeigt.' })
        ];
      },
      summary: function (d) { return d.items.map(function (b) { return tr(b.label).de; }).filter(Boolean).join(' · '); }
    },
    links: {
      label: 'Links', desc: 'Liste von Links, z. B. Social Media, E-Mail, Impressum',
      create: function () { return { items: [{ label: { de: '', en: '' }, url: '', new_tab: false }] }; },
      form: function (d, rerender) {
        var list = el('div', { class: 'buttons-edit' });
        d.items.forEach(function (item, i) {
          var url = el('input', { type: 'text', placeholder: 'https://… oder /impressum oder mailto:name@…' });
          url.value = item.url || '';
          url.addEventListener('input', function () { item.url = url.value.trim(); });
          list.appendChild(el('div', { class: 'buttons-edit__item' }, [
            trField(item, 'label', 'Link ' + (i + 1) + ': Text', { placeholder: 'z. B. Instagram' }),
            el('label', { class: 'field' }, [el('span', { class: 'field__label', text: 'Adresse' }), url]),
            el('div', { class: 'opts' }, [
              checkField(item, 'new_tab', 'In neuem Tab öffnen'),
              d.items.length > 1 ? el('button', { type: 'button', class: 'btn btn--small', text: 'Entfernen', onclick: function () {
                d.items.splice(i, 1); markDirty(); rerender();
              } }) : null
            ])
          ]));
        });
        return [
          list,
          d.items.length < 20 ? el('button', { type: 'button', class: 'btn btn--small', text: '+ Link', onclick: function () {
            d.items.push({ label: { de: '', en: '' }, url: '', new_tab: false }); markDirty(); rerender();
          } }) : null,
          el('p', { class: 'hint', text: 'Eigene Seite: /kuerzel (z. B. /impressum). E-Mail: mailto:name@beispiel.ch. Ohne Text wird die Adresse angezeigt.' })
        ];
      },
      summary: function (d) { return d.items.map(function (l) { return tr(l.label).de || l.url; }).filter(Boolean).join(' · '); }
    },
    copyright: {
      label: 'Copyright', desc: '© Jahr und Name, Jahr immer aktuell',
      create: function () { return { name: { de: '', en: '' } }; },
      form: function (d) {
        return [
          trField(d, 'name', 'Name', { placeholder: 'leer = Name der Website' }),
          el('p', { class: 'hint', text: 'Ergibt z. B. «© ' + new Date().getFullYear() + ' Sarina Daros». Die Jahreszahl passt sich automatisch an.' })
        ];
      },
      summary: function (d) { return '© ' + (tr(d.name).de || 'Name der Website'); }
    },
    testimonial: {
      label: 'Testimonial', desc: 'Stimme einer Kundin oder eines Kunden',
      create: function () {
        return { quote: { de: '', en: '' }, name: '', role: { de: '', en: '' }, company: '', media_id: 0, entry_id: 0 };
      },
      form: function (d) {
        var projects = [[0, 'Kein Projekt']].concat((data.projects || []).map(function (p) { return [p.id, p.name]; }));
        return [
          trField(d, 'quote', 'Zitat', { multiline: true, rows: 3, placeholder: 'Was wurde über deine Arbeit gesagt?' }),
          el('div', { class: 'opts' }, [
            textField(d, 'name', 'Name', 'z. B. Anna Muster'),
            trField(d, 'role', 'Rolle', { placeholder: 'z. B. Marketingleiterin' }),
            textField(d, 'company', 'Firma', 'z. B. Valida')
          ]),
          selectField(d, 'entry_id', 'Zugehöriges Projekt', projects),
          mediaField(d, 'media_id', 'image', 'Bild (optional, z. B. Porträt oder Logo)'),
          el('p', { class: 'hint', text: 'Der Link «Zum Projekt» erscheint, sobald das Projekt online ist.' })
        ];
      },
      summary: function (d) { return [d.name, tr(d.quote).de].filter(Boolean).join(': '); }
    },
    divider: {
      label: 'Trennlinie', desc: 'Linie zwischen Abschnitten',
      create: function () { return { width: 'wide' }; },
      form: function (d) {
        return [el('div', { class: 'opts' }, [selectField(d, 'width', 'Breite', widthOptions)])];
      },
      summary: function () { return ''; }
    },
    accordion: {
      label: 'Akkordeon', desc: 'Aufklappbare Abschnitte, z. B. FAQ',
      create: function () { return { items: [{ title: { de: '', en: '' }, html: { de: '', en: '' } }], open_first: false }; },
      form: function (d, rerender) {
        return itemList(d, {
          label: 'Abschnitt', max: 30,
          create: function () { return { title: { de: '', en: '' }, html: { de: '', en: '' } }; },
          fields: function (item) {
            return [trField(item, 'title', 'Titel (immer sichtbar)'), richField(item, 'html', 'Inhalt (aufgeklappt)')];
          }
        }, rerender).concat([checkField(d, 'open_first', 'Ersten Abschnitt offen anzeigen')]);
      },
      summary: function (d) { return d.items.length + ' Abschnitte'; }
    },
    facts: {
      label: 'Fakten', desc: 'Zahlen oder Stichworte mit Beschreibung',
      create: function () { return { items: [{ value: { de: '', en: '' }, label: { de: '', en: '' } }], columns: 3 }; },
      form: function (d, rerender) {
        return itemList(d, {
          label: 'Fakt', max: 12,
          create: function () { return { value: { de: '', en: '' }, label: { de: '', en: '' } }; },
          fields: function (item) {
            return [
              trField(item, 'value', 'Zahl / Stichwort', { placeholder: 'z. B. 120+' }),
              trField(item, 'label', 'Beschreibung', { placeholder: 'z. B. Projekte umgesetzt' })
            ];
          }
        }, rerender).concat([el('div', { class: 'opts' }, [selectField(d, 'columns', 'Spalten', [[2, '2'], [3, '3'], [4, '4']])])]);
      },
      summary: function (d) { return d.items.map(function (f) { return tr(f.value).de; }).filter(Boolean).join(' · '); }
    },
    logos: {
      label: 'Logos', desc: 'Kunden- oder Partnerlogos im Raster',
      create: function () { return { items: [], columns: 4 }; },
      form: function (d, rerender) {
        var parts = itemList(d, {
          label: 'Logo', max: 40,
          fields: function (item) {
            return [mediaField(item, 'media_id', 'image', '', { removable: false }), urlField(item, 'url', 'Link (optional)')];
          }
        }, rerender);
        parts.push(el('button', { type: 'button', class: 'btn btn--small', text: '+ Logos aus Mediathek', onclick: function () {
          CMS.pickMedia({ kind: 'image', multiple: true }).then(function (items) {
            (items || []).forEach(function (m) { if (d.items.length < 40) d.items.push({ media_id: m.id, url: '' }); });
            markDirty(); rerender();
          });
        } }));
        parts.push(el('div', { class: 'opts' }, [selectField(d, 'columns', 'Spalten', [[2, '2'], [3, '3'], [4, '4'], [5, '5'], [6, '6']])]));
        parts.push(el('p', { class: 'hint', text: 'Der Alt-Text (z. B. Firmenname) ist wichtig, damit auch Screenreader wissen, welches Logo das ist.' }));
        return parts;
      },
      summary: function (d) { return d.items.length + ' Logos'; }
    },
    hero: {
      label: 'Hero', desc: 'Grosses Bild/Video mit Titel darauf',
      create: function () {
        return {
          media_id: 0, video_id: 0,
          title: { de: '', en: '' }, text: { de: '', en: '' },
          button_label: { de: '', en: '' }, button_url: '',
          height: 'large', align: 'left'
        };
      },
      form: function (d) {
        return [
          mediaField(d, 'media_id', 'image', 'Bild'),
          mediaField(d, 'video_id', 'video', 'Video (optional, läuft stumm in Schleife – das Bild wird dann als Vorschaubild verwendet)', { alt: false }),
          trField(d, 'title', 'Titel', { multiline: true, rows: 2 }),
          trField(d, 'text', 'Text (optional)', { multiline: true, rows: 2 }),
          trField(d, 'button_label', 'Button-Text (optional)', { placeholder: 'z. B. Projekte ansehen' }),
          urlField(d, 'button_url', 'Button-Adresse'),
          el('div', { class: 'opts' }, [
            selectField(d, 'height', 'Höhe', [['auto', 'Wie das Bild'], ['large', 'Gross'], ['screen', 'Ganzer Bildschirm']]),
            selectField(d, 'align', 'Text', [['left', 'Links'], ['center', 'Zentriert']])
          ])
        ];
      },
      summary: function (d) { return tr(d.title).de; }
    }
  };
  // Reihenfolge im Menü «+ Block hinzufügen»
  var order = [
    'intro', 'text', 'heading', 'image', 'gallery', 'video', 'image_text', 'columns', 'quote',
    'hero', 'buttons', 'links', 'accordion', 'facts', 'logos', 'testimonial', 'divider', 'spacer', 'projects'
  ];
  // Im Footer nur die erlaubten Blöcke (Liste kommt aus PHP). Copyright gibt es nur dort.
  order = Array.isArray(data.types) ? data.types.filter(function (t) { return defs[t]; }) : order;

  /* ---------- Blockliste darstellen ---------- */

  /*
   * Welcher Textstil aus dem Corporate Design Manual ein Block verwendet (Etikett im Editor).
   * Muss zu site.css passen. Blöcke ohne Eintrag haben eine eigene Gestaltung (z. B. Buttons).
   */
  var textStyles = {
    intro: 'Lead',
    heading: function (d) { return { xl: 'H1', l: 'H2', m: 'H3' }[d.size] || 'H2'; },
    text: 'Body',
    columns: 'Body',
    image_text: 'Body',
    accordion: 'Body',
    links: 'Body',
    quote: 'H2',
    testimonial: 'Lead',
    hero: 'H1 / H2',
    image: 'Caption',
    video: 'Caption',
    gallery: 'Caption',
    copyright: 'Caption'
  };
  function textStyleOf(block) {
    var style = textStyles[block.type];
    return typeof style === 'function' ? style(block.data) : (style || '');
  }

  var summaries = [];
  function refreshSummary() {
    summaries.forEach(function (s) {
      var text = '';
      try { text = s.def.summary(s.block.data) || ''; } catch (e) { /* leer */ }
      s.node.textContent = text;
      var style = textStyleOf(s.block);
      s.styleNode.textContent = style;
      s.styleNode.hidden = style === '';
    });
  }

  function closeMenus() {
    root.querySelectorAll('.inserter.is-open').forEach(function (i) {
      i.classList.remove('is-open');
      var m = i.querySelector('.block-menu');
      if (m) m.remove();
    });
  }
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.inserter')) closeMenus();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeMenus();
  });

  function inserter(index, isEnd) {
    var wrap = el('div', { class: 'inserter' + (isEnd ? ' inserter--end' : '') });
    var btn = el('button', { type: 'button', class: 'inserter__btn', title: 'Block hinzufügen', 'aria-label': 'Block hinzufügen', text: isEnd ? '+ Block hinzufügen' : '+' });
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = wrap.classList.contains('is-open');
      closeMenus();
      if (open) return;
      wrap.classList.add('is-open');
      var menu = el('div', { class: 'block-menu', role: 'menu' });
      order.forEach(function (type) {
        var def = defs[type];
        menu.appendChild(el('button', { type: 'button', role: 'menuitem', onclick: function () {
          closeMenus();
          var block = { id: uid(), type: type, data: def.create() };
          blocks.splice(index, 0, block);
          markDirty();
          render(block.id);
        } }, [el('strong', { text: def.label }), el('small', { text: def.desc })]));
      });
      wrap.appendChild(menu);
      var first = menu.querySelector('button');
      if (first) first.focus();
    });
    wrap.appendChild(btn);
    return wrap;
  }

  function card(block, index) {
    var def = defs[block.type];
    if (!def) return null;
    block.data = Object.assign(def.create(), block.data || {});
    var body = el('div', { class: 'block-card__body' });
    var summary = el('span', { class: 'block-card__summary' });
    var styleTag = el('span', { class: 'block-card__tag', title: 'Textstil aus dem Corporate Design Manual' });
    summaries.push({ node: summary, styleNode: styleTag, def: def, block: block });

    var node = el('div', { class: 'block-card' + (collapsed[block.id] ? ' is-collapsed' : ''), 'data-id': block.id });
    var handle = el('span', { class: 'handle', title: 'Ziehen zum Verschieben', text: '⋮⋮' });
    handle.addEventListener('mousedown', function () { node.draggable = true; });
    node.addEventListener('dragend', function () { node.draggable = false; });

    var move = function (dir) {
      var to = index + dir;
      if (to < 0 || to >= blocks.length) return;
      blocks.splice(to, 0, blocks.splice(index, 1)[0]);
      markDirty();
      render(block.id);
    };

    var head = el('div', { class: 'block-card__head' }, [
      handle,
      el('span', { class: 'block-card__type', text: def.label }),
      styleTag,
      summary,
      el('span', { class: 'block-card__tools' }, [
        block.type !== 'spacer' ? styleBox(block) : null,
        el('button', {
          type: 'button', class: 'icon-btn', title: 'Nach oben', 'aria-label': 'Nach oben', text: '↑',
          disabled: index === 0, onclick: function () { move(-1); }
        }),
        el('button', {
          type: 'button', class: 'icon-btn', title: 'Nach unten', 'aria-label': 'Nach unten', text: '↓',
          disabled: index === blocks.length - 1, onclick: function () { move(1); }
        }),
        el('button', { type: 'button', class: 'icon-btn', title: 'Duplizieren', 'aria-label': 'Duplizieren', text: '⧉', onclick: function () {
          var copy = JSON.parse(JSON.stringify(block));
          copy.id = uid();
          blocks.splice(index + 1, 0, copy);
          markDirty();
          render(copy.id);
        } }),
        el('button', { type: 'button', class: 'icon-btn', title: 'Ein-/Ausklappen', 'aria-label': 'Ein- oder ausklappen', text: collapsed[block.id] ? '▸' : '▾', onclick: function (e) {
          collapsed[block.id] = !collapsed[block.id];
          node.classList.toggle('is-collapsed', collapsed[block.id]);
          e.currentTarget.textContent = collapsed[block.id] ? '▸' : '▾';
        } }),
        el('button', { type: 'button', class: 'icon-btn icon-btn--danger', title: 'Block löschen', 'aria-label': 'Block löschen', text: '✕', onclick: function () {
          if (!confirm('Block «' + def.label + '» löschen?')) return;
          blocks.splice(index, 1);
          markDirty();
          render();
        } })
      ])
    ]);

    var rerender = function () {
      body.innerHTML = '';
      def.form(block.data, rerender).forEach(function (n) { if (n) body.appendChild(n); });
      refreshSummary();
    };
    rerender();
    node.appendChild(head);
    node.appendChild(body);
    return node;
  }

  /**
   * «Gestaltung»: Hintergrund und Abstand, gleich für alle Blöcke.
   * Knopf oben rechts im Block, öffnet ein kleines schwebendes Fenster (spart Platz im Block).
   */
  var spaceOptions = [['auto', 'Automatisch'], ['0', 'Kein'], ['s', 'Klein'], ['m', 'Mittel'], ['l', 'Gross']];
  function styleBox(block) {
    block.style = Object.assign({ bg: 'none', bg_mode: 'band', pt: 'auto', pb: 'auto' }, block.style || {});
    var s = block.style;
    var opts = el('div', { class: 'style-pop__panel' });
    var toggle = el('summary', { class: 'style-pop__toggle', title: 'Hintergrund und Abstände' });
    // «•» zeigt, dass etwas vom Standard abweicht
    var mark = function () {
      var changed = s.bg !== 'none' || s.pt !== 'auto' || s.pb !== 'auto';
      toggle.textContent = 'Gestaltung' + (changed ? ' •' : '');
    };
    var fill = function () {
      opts.innerHTML = '';
      opts.appendChild(selectField(s, 'bg', 'Hintergrund', [
        ['none', 'Keiner'],
        ['surface', 'Fläche'],
        ['accent', 'Akzentfarbe'],
        ['dark', 'Dunkel (Textfarbe)']
      ], function () { fill(); markDirty(); }));
      if (s.bg !== 'none') {
        opts.appendChild(selectField(s, 'bg_mode', 'Form', [['band', 'Band (ganze Breite)'], ['box', 'Fläche (Inhaltsbreite)']]));
      }
      opts.appendChild(selectField(s, 'pt', 'Abstand oben', spaceOptions, mark));
      opts.appendChild(selectField(s, 'pb', 'Abstand unten', spaceOptions, mark));
      mark();
    };
    fill();
    return el('details', { class: 'style-pop', 'data-close-outside': '' }, [toggle, opts]);
  }

  function render(focusId) {
    summaries = [];
    root.innerHTML = '';
    if (!blocks.length) {
      root.appendChild(el('p', { class: 'blocks-empty', text: 'Noch keine Blöcke. Füge Text, Bilder, Videos oder eine Galerie hinzu.' }));
    }
    blocks.forEach(function (block, i) {
      root.appendChild(inserter(i));
      var c = card(block, i);
      if (c) root.appendChild(c);
    });
    root.appendChild(inserter(blocks.length, true));
    refreshSummary();
    if (focusId) {
      var target = root.querySelector('[data-id="' + focusId + '"]');
      if (target) {
        target.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        var f = target.querySelector('.block-card__body input:not([type=hidden]), .block-card__body textarea, .block-card__body [contenteditable]');
        if (f && f.offsetParent !== null) f.focus({ preventScroll: true });
      }
    }
  }

  CMS.sortable(root, '.block-card', function () {
    var ids = Array.prototype.map.call(root.querySelectorAll('.block-card'), function (n) { return n.getAttribute('data-id'); });
    blocks.sort(function (a, b) { return ids.indexOf(a.id) - ids.indexOf(b.id); });
    markDirty();
    render();
  });

  render();

  // Enter in einem Feld eines Blocks soll nicht sofort speichern.
  // In den übrigen Feldern (z. B. Titel) speichert Enter – und öffnet nicht die Vorschau.
  form.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter' || e.target.tagName !== 'INPUT') return;
    e.preventDefault();
    if (!root.contains(e.target) && saveBtn) saveBtn.click();
  });

  /* ---------- Titelbild ---------- */

  /* Einzelnes Bild in der Seitenspalte (Titelbild, Bild beim Teilen) */
  document.querySelectorAll('[data-image-field]').forEach(function (box) {
    var input = box.querySelector('[data-image-input]');
    var preview = box.querySelector('[data-image-preview]');
    var show = function () {
      preview.innerHTML = '';
      var m = CMS.media[input.value];
      if (m && m.thumb) preview.appendChild(el('img', { src: m.thumb, alt: '' }));
      box.querySelector('[data-image-clear]').hidden = !m;
    };
    box.querySelector('[data-image-pick]').addEventListener('click', function () {
      CMS.pickMedia({ kind: 'image' }).then(function (items) {
        if (items && items[0]) { input.value = items[0].id; markDirty(); show(); }
      });
    });
    box.querySelector('[data-image-clear]').addEventListener('click', function () {
      input.value = 0; markDirty(); show();
    });
    show();
  });

  /* Titel-Kasten: «H1» oder «nicht sichtbar», je nach Häkchen «Titel auf der Seite anzeigen» */
  var titleLevel = document.querySelector('[data-title-level]');
  var showTitle = form.querySelector('input[type=checkbox][name="show_title"]');
  if (titleLevel && showTitle) {
    showTitle.addEventListener('change', function () {
      titleLevel.textContent = titleLevel.getAttribute(showTitle.checked ? 'data-shown' : 'data-hidden');
    });
  }

  /* Kategorien eines Projekts: Dropdown mit Kästchen, gewählte als Etiketten mit × */
  var catBox = document.querySelector('[data-cat-select]');
  var chips = catBox && catBox.querySelector('[data-cat-chips]');
  if (chips) {
    var boxes = catBox.querySelectorAll('input[type=checkbox]');
    var showChips = function () {
      chips.innerHTML = '';
      boxes.forEach(function (box) {
        if (!box.checked) return;
        var name = box.getAttribute('data-cat-name');
        chips.appendChild(el('span', { class: 'cat-chip' }, [
          el('span', { text: name }),
          // × entfernt die Kategorie nur von diesem Projekt
          el('button', { type: 'button', class: 'cat-chip__remove', 'aria-label': name + ' entfernen', text: '×', onclick: function () {
            box.checked = false;
            markDirty();
            showChips();
          } })
        ]));
      });
    };
    boxes.forEach(function (box) { box.addEventListener('change', showChips); });
    // Dropdown schliessen, wenn man daneben klickt
    var dropdown = catBox.querySelector('details');
    document.addEventListener('click', function (e) {
      if (dropdown.open && !dropdown.contains(e.target)) dropdown.open = false;
    });
    showChips();
  }

  /* ---------- Sprache umschalten ---------- */

  document.querySelectorAll('[data-edit-lang]').forEach(function (b) {
    b.addEventListener('click', function () {
      var en = b.getAttribute('data-edit-lang') === 'en';
      document.body.classList.toggle('edit-en', en);
      document.querySelectorAll('[data-edit-lang]').forEach(function (x) { x.classList.toggle('is-active', x === b); });
      // Höhe der Textfelder neu berechnen (löst kein «ungespeichert» aus)
      document.querySelectorAll('textarea').forEach(function (t) { t.dispatchEvent(new Event('input')); });
    });
  });

  /* ---------- Speichern ---------- */

  form.querySelectorAll('[data-submit-action]').forEach(function (b) {
    b.addEventListener('click', function () { actionInput.value = b.getAttribute('data-submit-action'); });
  });
  if (saveBtn) saveBtn.addEventListener('click', function () { actionInput.value = 'save'; });

  form.addEventListener('submit', function (e) {
    blocksInput.value = JSON.stringify(blocks);
    // Vorschau öffnet einen neuen Tab – die Änderungen sind dann noch nicht gespeichert
    if (e.submitter && e.submitter.hasAttribute('data-preview')) {
      var langInput = form.querySelector('[data-preview-lang]');
      if (langInput) langInput.value = document.body.classList.contains('edit-en') ? 'en' : 'de';
      return;
    }
    dirty = false;
  });

  document.addEventListener('keydown', function (e) {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 's') {
      e.preventDefault();
      actionInput.value = 'save';
      if (form.requestSubmit) form.requestSubmit(); else form.submit();
    }
  });

  window.addEventListener('beforeunload', function (e) {
    if (dirty) {
      e.preventDefault();
      e.returnValue = '';
    }
  });
})();
