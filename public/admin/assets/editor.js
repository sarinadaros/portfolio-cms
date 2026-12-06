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
  // Schriftfarben aus dem Manual auch im Editor zeigen (z. B. .c-accent)
  if ((data.textColors || []).length) {
    var colorCss = data.textColors.map(function (c) {
      return /^#[0-9a-f]{6}$/i.test(c[2]) && /^[a-z]+$/.test(c[0]) ? '.rte__area .c-' + c[0] + '{color:' + c[2] + '}' : '';
    }).join('');
    document.head.appendChild(el('style', { text: colorCss }));
  }
  var blocks = Array.isArray(data.blocks) ? data.blocks : [];
  CMS.media = Object.assign(CMS.media || {}, data.media || {});

  var root = form.querySelector('[data-blocks-editor]');
  var blocksInput = form.querySelector('[data-blocks-input]');
  var actionInput = form.querySelector('[data-action]');
  var saveBtn = document.querySelector('[data-save]');
  var dirty = false;
  // Beim Öffnen einer Seite sind alle vorhandenen Blöcke zugeklappt (Klick auf die Kopfzeile öffnet sie).
  // Neu hinzugefügte oder duplizierte Blöcke sind offen, damit man sie gleich ausfüllen kann.
  var collapsed = {};
  // Ausnahme: data.openBlocks (z. B. Footer) – dort starten alle Blöcke offen
  if (!data.openBlocks) blocks.forEach(function (b) { if (b && b.id) collapsed[b.id] = true; });
  // Nach dem Speichern: die Blöcke, die vorher offen waren, wieder offen lassen und an dieselbe Stelle scrollen
  var keepKey = 'cms_keep_open:' + location.pathname + location.search;
  var keep = null;
  try { keep = JSON.parse(sessionStorage.getItem(keepKey) || 'null'); sessionStorage.removeItem(keepKey); } catch (err) { keep = null; }
  if (keep && Array.isArray(keep.open)) {
    keep.open.forEach(function (id) { collapsed[id] = false; });
  }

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

  /**
   * Textstil als Formatierung: kleine Auswahl in einer Leiste direkt über dem Feld (wie die Leiste im Text).
   * styleSelect() erzeugt die Auswahl, inlineField() und richField() setzen sie vorne in ihre Leiste.
   */
  // Alle Textstile aus dem Manual, vorne «Standard» (= Stil, den das Feld sonst hat)
  function allStyles(standardLabel) {
    return [['', standardLabel || 'Standard']].concat(data.textStyles || []);
  }
  // Überschrift: H2 und H3 wie bisher, dazu alle übrigen Textstile
  function headingStyles() {
    return [['l', 'H2'], ['m', 'H3']].concat((data.textStyles || []).filter(function (st) { return st[0] !== 'h2' && st[0] !== 'h3'; }));
  }
  function headingLabel(size) {
    var found = headingStyles().filter(function (st) { return st[0] === size; })[0];
    return found ? found[1] : 'H2';
  }
  function styleSelect(obj, key, label, options) {
    if (obj[key] === undefined) obj[key] = options[0][0];
    var s = el('select', { class: 'format-select', 'aria-label': label, title: label });
    options.forEach(function (o) { s.appendChild(el('option', { value: String(o[0]), text: o[1] })); });
    s.value = String(obj[key]);
    s.addEventListener('change', function () { obj[key] = s.value; refreshSummary(); });
    return el('label', { class: 'format-style' }, [el('span', { text: 'Stil' }), s]);
  }
  /**
   * Kurzer Text mit Formatierung (Überschrift, Bildunterschrift, Zitat): Leiste mit B (fett), I (kursiv), ✕.
   * multiline = Zeilenumbruch mit Enter erlaubt (z. B. Zitat). makeExtra (optional) setzt die Textstil-Auswahl vorne in die Leiste.
   */
  function inlineField(obj, key, label, placeholder, multiline, makeExtra, withLinks) {
    obj[key] = tr(obj[key]);
    var wrap = el('div', { class: 'field' });
    if (label) wrap.appendChild(el('span', { class: 'field__label', text: label }));
    ['de', 'en'].forEach(function (lang) {
      wrap.appendChild(inlineRte(obj[key], lang, (placeholder || '') + (lang === 'en' ? ' (English)' : ''), multiline, makeExtra, withLinks));
    });
    return wrap;
  }

  function inlineRte(target, lang, placeholder, multiline, makeExtra, withLinks) {
    var area = el('div', { class: 'rte__area', contenteditable: 'true', 'data-placeholder': placeholder, role: 'textbox', 'aria-multiline': multiline ? 'true' : 'false' });
    area.innerHTML = target[lang] || '';
    var sync = function () {
      var html = area.innerHTML;
      if (stripHtml(html) === '') html = '';
      if (html === '' && area.innerHTML !== '') area.innerHTML = '';
      target[lang] = html;
      refreshSummary();
    };
    area.addEventListener('input', sync);
    area.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      e.preventDefault(); // kein neuer Absatz; bei mehrzeiligen Feldern ein Zeilenumbruch
      if (multiline) { document.execCommand('insertLineBreak'); sync(); }
    });
    area.addEventListener('paste', function (e) {
      // Nur reinen Text einfügen
      e.preventDefault();
      var text = (e.clipboardData || window.clipboardData).getData('text/plain').replace(/\r/g, '');
      var esc = text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
      document.execCommand('insertHTML', false, multiline ? esc.replace(/\n/g, '<br>') : esc.replace(/\s*\n\s*/g, ' '));
    });
    var cmd = function (name) { area.focus(); document.execCommand(name, false, null); sync(); };
    var btn = function (label, title, fn) {
      return el('button', { type: 'button', title: title, html: label, onmousedown: function (e) { e.preventDefault(); }, onclick: fn });
    };
    var bar = el('div', { class: 'rte__bar' }, [
      btn('<b>B</b>', 'Fett (Cmd/Ctrl+B)', function () { cmd('bold'); }),
      btn('<i>I</i>', 'Kursiv (Cmd/Ctrl+I)', function () { cmd('italic'); }),
      colorPicker(area, sync),
      btn('✕', 'Formatierung entfernen', function () { cmd('removeFormat'); })
    ]);
    if (makeExtra) {
      bar.insertBefore(el('span', { class: 'sep' }), bar.firstChild);
      bar.insertBefore(makeExtra(), bar.firstChild);
    }
    var wrapNode = el('div', { class: 'rte rte--inline' + (multiline ? ' rte--multi' : '') + ' lang-' + lang }, [bar, area]);
    // Optional: markierte Wörter als Link oder Button (Leiste wie im Text-Block, auch mit Cmd/Ctrl+K)
    if (withLinks) {
      var linkTool = linkBubble(area, function () { return wrapNode; }, sync);
      wrapNode.appendChild(linkTool.bubble);
      bar.insertBefore(btn('Link', 'Link oder Button (Cmd/Ctrl+K)', linkTool.open), bar.lastChild);
      area.addEventListener('keydown', function (e) {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); linkTool.open(); }
      });
    }
    return wrapNode;
  }

  /**
   * Formatierung «Farbe»: Auswahl in der Textleiste, färbt markierte Wörter in einer Farbe aus dem Manual
   * (<span class="c-accent">). «Standard» entfernt die Farbe wieder. Die Markierung wird gemerkt,
   * weil sie beim Öffnen der Auswahl sonst verloren geht.
   */
  function colorPicker(area, sync) {
    var colors = data.textColors || [];
    var select = el('select', { class: 'format-select', 'aria-label': 'Schriftfarbe', title: 'Schriftfarbe' });
    select.appendChild(el('option', { value: '', text: 'Farbe' }));
    select.appendChild(el('option', { value: 'none', text: 'Standard (keine Farbe)' }));
    colors.forEach(function (c) { select.appendChild(el('option', { value: c[0], text: c[1] })); });
    // Markierung laufend merken: Beim Öffnen des Dropdowns verliert das Textfeld sonst die Markierung
    var saved = null;
    document.addEventListener('selectionchange', function () {
      var sel = window.getSelection();
      if (sel.rangeCount && !sel.isCollapsed && area.contains(sel.anchorNode) && area.contains(sel.focusNode)) {
        saved = sel.getRangeAt(0).cloneRange();
      }
    });
    // Farb-Spans in einem Stück Text auflösen (Inhalt bleibt)
    var unwrap = function (root) {
      Array.prototype.slice.call(root.querySelectorAll('span[class^="c-"]')).forEach(function (sp) {
        while (sp.firstChild) sp.parentNode.insertBefore(sp.firstChild, sp);
        sp.remove();
      });
    };
    select.addEventListener('change', function () {
      var key = select.value;
      select.value = '';
      if (!key || !saved || saved.collapsed || !area.contains(saved.commonAncestorContainer)) return;
      // Markierten Inhalt herausnehmen, alte Farben darin entfernen und (neu eingefärbt) wieder einsetzen
      var part = saved.extractContents();
      var holder = document.createElement('div');
      holder.appendChild(part);
      unwrap(holder);
      var piece = document.createDocumentFragment();
      if (key === 'none') {
        while (holder.firstChild) piece.appendChild(holder.firstChild);
      } else {
        var sp = el('span', { class: 'c-' + key });
        while (holder.firstChild) sp.appendChild(holder.firstChild);
        piece.appendChild(sp);
      }
      saved.insertNode(piece);
      area.normalize();
      saved = null;
      sync();
      markDirty();
    });
    return el('label', { class: 'format-style' }, [select]);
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
  // makeExtra (optional): erzeugt z. B. die Textstil-Auswahl, die vorne in der Textleiste steht
  function richField(obj, key, label, placeholder, makeExtra) {
    obj[key] = tr(obj[key]);
    var wrap = el('div', { class: 'field' });
    if (label) wrap.appendChild(el('span', { class: 'field__label', text: label }));
    ['de', 'en'].forEach(function (lang) {
      wrap.appendChild(rte(obj[key], lang, (placeholder || 'Text schreiben …') + (lang === 'en' ? ' (English)' : ''), makeExtra));
    });
    return wrap;
  }

  /**
   * Leiste bei markiertem Text: Adresse eingeben, dann «Link» oder «Button».
   * Für den Text-Block und kurze Felder mit Links (z. B. Einleitung). getWrap liefert den Rahmen zum Positionieren.
   */
  function linkBubble(area, getWrap, sync) {
    var savedRange = null;
    var urlInput = el('input', { type: 'text', class: 'rte__url', placeholder: 'https://… oder /kontakt oder name@mail.ch', 'aria-label': 'Adresse' });
    var removeBtn = el('button', { type: 'button', text: 'Entfernen', title: 'Link oder Button entfernen' });
    var bubble = el('div', { class: 'rte__bubble', hidden: true }, [
      urlInput,
      el('button', { type: 'button', text: 'Link', title: 'Als normalen Link', onclick: function () { applyLink(false); } }),
      el('button', { type: 'button', text: 'Button', title: 'Als Button', onclick: function () { applyLink(true); } }),
      removeBtn
    ]);
    bubble.addEventListener('mousedown', function (e) { if (e.target !== urlInput) e.preventDefault(); });

    function linkAtSelection() {
      var sel = window.getSelection();
      if (!sel || !sel.anchorNode || !area.contains(sel.anchorNode)) return null;
      var node = sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement;
      return node.closest('a');
    }
    function showBubble(focusInput) {
      var sel = window.getSelection();
      if (!sel || !sel.rangeCount || !area.contains(sel.anchorNode)) return;
      var a = linkAtSelection();
      if (sel.isCollapsed && !a) { hideBubble(); return; } // nichts markiert: Leiste ausblenden
      savedRange = sel.getRangeAt(0).cloneRange();
      urlInput.value = a ? a.getAttribute('href') : '';
      removeBtn.hidden = !a;
      var rect = savedRange.getBoundingClientRect();
      var box = getWrap().getBoundingClientRect();
      bubble.hidden = false;
      bubble.style.top = (rect.bottom - box.top + 6) + 'px';
      bubble.style.left = Math.max(0, Math.min(rect.left - box.left, box.width - bubble.offsetWidth)) + 'px';
      if (focusInput) urlInput.focus();
    }
    function hideBubble() { bubble.hidden = true; savedRange = null; }
    function restoreSelection() {
      if (!savedRange) return;
      var sel = window.getSelection();
      sel.removeAllRanges();
      sel.addRange(savedRange);
    }
    function applyLink(asButton) {
      var url = urlInput.value.trim();
      if (url === '' || url === 'https://') return;
      if (/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(url)) url = 'mailto:' + url;
      else if (!/^(https?:|mailto:|tel:|\/|#)/i.test(url)) url = 'https://' + url;
      area.focus();
      restoreSelection();
      // Cursor steht nur in einem bestehenden Link: den ganzen Link ändern
      var existing = linkAtSelection();
      if (existing && window.getSelection().isCollapsed) {
        var whole = document.createRange();
        whole.selectNodeContents(existing);
        window.getSelection().removeAllRanges();
        window.getSelection().addRange(whole);
      }
      document.execCommand('createLink', false, url);
      var a = linkAtSelection();
      if (a) {
        if (asButton) a.className = 'button button--primary'; else a.removeAttribute('class');
      }
      sync();
      hideBubble();
    }
    removeBtn.addEventListener('click', function () {
      area.focus();
      restoreSelection();
      var a = linkAtSelection();
      if (a) {
        var range = document.createRange();
        range.selectNodeContents(a);
        var sel = window.getSelection();
        sel.removeAllRanges();
        sel.addRange(range);
      }
      document.execCommand('unlink');
      sync();
      hideBubble();
    });
    urlInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); applyLink(false); }
      if (e.key === 'Escape') { hideBubble(); area.focus(); }
    });
    urlInput.addEventListener('input', function (e) { e.stopPropagation(); }); // betrifft nicht den Seiteninhalt
    area.addEventListener('mouseup', function () { setTimeout(function () { showBubble(false); }, 0); });
    area.addEventListener('keyup', function (e) {
      if (e.shiftKey || e.key.indexOf('Arrow') === 0) showBubble(false);
    });
    area.addEventListener('blur', function () {
      setTimeout(function () { if (!bubble.contains(document.activeElement)) hideBubble(); }, 150);
    });
    urlInput.addEventListener('blur', function () {
      setTimeout(function () { if (!bubble.contains(document.activeElement) && document.activeElement !== area) hideBubble(); }, 150);
    });
    // Klick irgendwo ausserhalb der Leiste: Leiste ausblenden (markierte Wörter zeigen sie danach wieder)
    document.addEventListener('mousedown', function (e) {
      if (!bubble.hidden && !bubble.contains(e.target)) hideBubble();
    });
    area.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !bubble.hidden) hideBubble();
    });

    return { bubble: bubble, open: function () { showBubble(true); } };
  }

  function rte(target, lang, placeholder, makeExtra) {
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
    var linkTool = linkBubble(area, function () { return wrapNode; }, sync);
    var bubble = linkTool.bubble;
    function link() { linkTool.open(); }
    var btn = function (label, title, fn) {
      return el('button', { type: 'button', title: title, html: label, onmousedown: function (e) { e.preventDefault(); }, onclick: fn });
    };

    /* Absatz, in dem gerade der Cursor steht: 'h3', 'h4', 'p' … */
    function currentBlock() {
      var sel = window.getSelection();
      if (!sel || !sel.anchorNode || !area.contains(sel.anchorNode)) return '';
      var node = sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentElement;
      var block = node.closest('h3, h4, p, li');
      return block && area.contains(block) ? block.tagName.toLowerCase() : '';
    }
    /* «Titel» und «Klein» sind Schalter: nochmals klicken = wieder normaler Text */
    function toggleHeading(tag) {
      cmd('formatBlock', currentBlock() === tag ? '<p>' : '<' + tag + '>');
      markActive();
    }
    var titleBtn = btn('Titel', 'Zwischentitel ein/aus', function () { toggleHeading('h3'); });
    var smallBtn = btn('Klein', 'Kleiner Titel ein/aus', function () { toggleHeading('h4'); });
    function markActive() {
      var current = currentBlock();
      titleBtn.classList.toggle('is-active', current === 'h3');
      smallBtn.classList.toggle('is-active', current === 'h4');
      titleBtn.setAttribute('aria-pressed', current === 'h3' ? 'true' : 'false');
      smallBtn.setAttribute('aria-pressed', current === 'h4' ? 'true' : 'false');
    }
    area.addEventListener('keyup', markActive);
    area.addEventListener('mouseup', markActive);
    area.addEventListener('focus', markActive);
    var bar = el('div', { class: 'rte__bar' }, [
      btn('<b>B</b>', 'Fett (Cmd/Ctrl+B)', function () { cmd('bold'); }),
      btn('<i>I</i>', 'Kursiv (Cmd/Ctrl+I)', function () { cmd('italic'); }),
      btn('Link', 'Link (Cmd/Ctrl+K)', link),
      colorPicker(area, sync),
      el('span', { class: 'sep' }),
      titleBtn,
      smallBtn,
      btn('Text', 'Normaler Text (Standard)', function () { cmd('formatBlock', '<p>'); markActive(); }),
      el('span', { class: 'sep' }),
      btn('• Liste', 'Aufzählung', function () { cmd('insertUnorderedList'); }),
      btn('1. Liste', 'Nummerierte Liste', function () { cmd('insertOrderedList'); }),
      el('span', { class: 'sep' }),
      btn('✕', 'Formatierung entfernen (auch Titel wird wieder normaler Text)', function () {
        cmd('removeFormat'); cmd('unlink'); cmd('formatBlock', '<p>'); markActive();
      })
    ]);
    if (makeExtra) {
      bar.insertBefore(el('span', { class: 'sep' }), bar.firstChild);
      bar.insertBefore(makeExtra(), bar.firstChild);
    }
    var wrapNode = el('div', { class: 'rte lang-' + lang }, [bar, area, bubble]);
    return wrapNode;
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
      if (m.kind === 'image' && opts.focus) {
        // Mittelpunkt: Klick ins Bild setzt den Punkt, der beim Zuschneiden sichtbar bleibt
        var img = el('img', { src: m.thumb, alt: '', style: 'cursor:crosshair' });
        var dot = el('span', { class: 'focus-dot', title: 'Mittelpunkt' });
        var place = function () {
          var p = String(obj[opts.focus] || '50% 50%').split(' ');
          dot.style.left = p[0];
          dot.style.top = p[1];
        };
        img.addEventListener('click', function (e) {
          var r = img.getBoundingClientRect();
          var x = Math.round(Math.min(100, Math.max(0, (e.clientX - r.left) / r.width * 100)));
          var y = Math.round(Math.min(100, Math.max(0, (e.clientY - r.top) / r.height * 100)));
          obj[opts.focus] = x + '% ' + y + '%';
          place();
          markDirty();
        });
        slot.appendChild(el('span', { class: 'focus-pick' }, [img, dot]));
        place();
      } else if (m.kind === 'image') {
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

  /**
   * Kurzes Alt-Text-Feld (z. B. in der Galerie): speichert direkt in der Mediathek,
   * rot markiert, solange der Text fehlt.
   */
  function altInputSmall(m) {
    var input = el('input', { type: 'text', class: 'alt-small', placeholder: 'Alt-Text fehlt', 'aria-label': 'Alt-Text (Bildbeschreibung)' });
    input.value = (m.alt && m.alt.de) || '';
    var mark = function () { input.classList.toggle('is-missing', input.value.trim() === ''); };
    var timer;
    input.addEventListener('input', function (e) {
      e.stopPropagation(); // betrifft nicht den Seiteninhalt (kein «ungespeichert»)
      mark();
      clearTimeout(timer);
      timer = setTimeout(function () {
        CMS.api('media_update', { id: m.id, alt_de: input.value }).then(function (res) {
          CMS.media[m.id] = res.item;
        }).catch(function (err) { CMS.toast(err.message, 'error'); });
      }, 600);
    });
    input.addEventListener('change', function (e) { e.stopPropagation(); });
    mark();
    return input;
  }

  /** Galerie: mehrere Bilder, sortierbar, mit Bildunterschrift und Alt-Text */
  // opts.caption: Platzhalter für den Text unter dem Bild (z. B. «Name des Tools»)
  function galleryField(d, opts) {
    opts = opts || {};
    d.items = Array.isArray(d.items) ? d.items : [];
    var wrap = el('div', { class: 'field' });
    var grid = el('div', { class: 'gallery-edit' });
    wrap.appendChild(grid);

    function add(items) {
      items.forEach(function (m) { d.items.push({ media_id: m.id, caption: { de: '', en: '' }, url: '' }); });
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
          return inlineRte(item.caption, lang, (opts.caption || 'Bildunterschrift') + (lang === 'en' ? ' (EN)' : ''), false);
        });
        // Link pro Bild (optional): dann führt ein Klick dorthin statt in die Lightbox
        var linkInput = el('input', { type: 'text', placeholder: 'Link (optional), z. B. /projekt/…', 'aria-label': 'Link des Bildes' });
        linkInput.value = item.url || '';
        linkInput.addEventListener('input', function () { item.url = linkInput.value.trim(); });
        cap.push(linkInput);
        var tile = el('div', { class: 'gallery-edit__item', draggable: 'true', 'data-index': i }, [
          m && m.thumb ? el('img', { src: m.thumb, alt: '' }) : el('div', { style: 'aspect-ratio:1', text: '?' }),
          el('button', { type: 'button', class: 'gallery-edit__remove', 'aria-label': 'Bild entfernen', text: '×', onclick: function () {
            d.items.splice(i, 1); markDirty(); render(); refreshSummary();
          } })
        ].concat(cap, m ? [altInputSmall(m)] : []));
        // Beim Schreiben in der Bildunterschrift das Bild nicht verschieben (sonst lässt sich kein Wort markieren)
        tile.addEventListener('mousedown', function (e) { if (e.target.closest('.rte')) tile.draggable = false; });
        tile.addEventListener('focusout', function () { tile.draggable = true; });
        grid.appendChild(tile);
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

  /* Häkchen «Randlos»: Bild, Video oder Linie bis an den Bildschirmrand (sonst Inhaltsbreite) */
  function bleedField(d) {
    var box = el('input', { type: 'checkbox' });
    box.checked = d.width === 'full';
    box.addEventListener('change', function () { d.width = box.checked ? 'full' : 'wide'; markDirty(); });
    return el('label', { class: 'check' }, [box, ' Randlos (bis an den Bildschirmrand)']);
  }

  var defs = {
    hero: {
      label: 'Hero', desc: 'Grosses Bild mit farbiger Box, z. B. oben auf Home',
      create: function () {
        return {
          media_id: 0, title: { de: '', en: '' }, subtitle: { de: '', en: '' },
          button_label: { de: '', en: '' }, button_url: '', box: 'accent', side: 'left', slide: true
        };
      },
      form: function (d) {
        if (d.slide === undefined) d.slide = true; // ältere Blöcke: Animation war schon an
        return [
          mediaField(d, 'media_id', 'image', 'Bild'),
          richField(d, 'title', 'Titel (einzelne Wörter mit I kursiv)', 'z. B. Design mit Haltung',
            function () { return styleSelect(d, 'title_style', 'Textstil Titel', allStyles('Standard (H1)')); }),
          inlineField(d, 'subtitle', 'Unterzeile (optional)', 'z. B. Grafik. Motion. Video.', true,
            function () { return styleSelect(d, 'subtitle_style', 'Textstil Unterzeile', allStyles()); }),
          el('div', { class: 'opts' }, [
            trField(d, 'button_label', 'Button-Text', { placeholder: 'z. B. Kontakt' }),
            textField(d, 'button_url', 'Button-Adresse', '/kontakt')
          ]),
          el('div', { class: 'opts opts--tight' }, [
            selectField(d, 'box', 'Farbe der Box', [['accent', 'Akzent'], ['dark', 'Dunkel (Textfarbe)'], ['surface', 'Fläche']]),
            selectField(d, 'side', 'Bild', [['left', 'Links'], ['right', 'Rechts']])
          ]),
          checkField(d, 'slide', 'Animation: Bild und Box gleiten beim Laden von links und rechts herein, beim Scrollen Parallax (die Box schwebt vor dem Bild)'),
          el('p', { class: 'hint', text: 'Farben kommen aus dem Corporate Design Manual. Auf dem Handy steht die Box unter dem Bild.' })
        ];
      },
      summary: function (d) { return stripHtml(tr(d.title).de); }
    },
    intro: {
      label: 'Einleitung', desc: 'Kurzer Einstieg im Stil «Lead»',
      create: function () { return { heading: { de: '', en: '' }, heading_size: 'l', text: { de: '', en: '' }, text_style: 'lead' }; },
      form: function (d) {
        // Gleicher Aufbau wie beim Text-Block: Textstil als Formatierung direkt über dem Feld
        if (!d.heading_size) d.heading_size = 'l';
        if (!d.text_style) d.text_style = 'lead';
        var styles = data.textStyles || [['lead', 'Lead']];
        return [
          inlineField(d, 'heading', 'Überschrift (optional)', 'Titel über der Einleitung', false,
            function () { return styleSelect(d, 'heading_size', 'Textstil Überschrift', headingStyles()); }),
          inlineField(d, 'text', 'Einleitung', 'Kurze Einleitung, 1–3 Sätze', true,
            function () { return styleSelect(d, 'text_style', 'Textstil Einleitung', styles); }, true),
          el('p', { class: 'hint', text: 'Die Einleitung dient auch als Beschreibung für Google.' })
        ];
      },
      summary: function (d) { return stripHtml(tr(d.heading).de) || stripHtml(tr(d.text).de); }
    },
    text: {
      label: 'Text', desc: 'Überschrift, Absätze, Links, Listen',
      create: function () {
        return { heading: { de: '', en: '' }, heading_size: 'l', html: { de: '', en: '' }, text_style: 'body', collapsible: false };
      },
      form: function (d) {
        if (!d.heading_size) d.heading_size = 'l';
        if (!d.text_style) d.text_style = 'body';
        var styles = data.textStyles || [['body', 'Body']];
        return [
          // Textstil als Formatierung: bei der Überschrift in einer Leiste darüber, beim Text vorne in der Textleiste
          inlineField(d, 'heading', 'Überschrift (optional)', 'Titel über dem Text', false,
            function () { return styleSelect(d, 'heading_size', 'Textstil Überschrift', headingStyles()); }),
          richField(d, 'html', null, null, function () { return styleSelect(d, 'text_style', 'Textstil Text', styles); }),
          checkField(d, 'collapsible', 'Aufklappbar: auf der Website nur die Überschrift zeigen, Text öffnet sich per Klick (braucht eine Überschrift)')
        ];
      },
      summary: function (d) { return stripHtml(tr(d.heading).de) || stripHtml(tr(d.html).de); }
    },
    image: {
      label: 'Bild', desc: 'Ein Bild mit Bildunterschrift',
      create: function () { return { media_id: 0, width: 'wide', height: 'auto', caption: { de: '', en: '' } }; },
      form: function (d) {
        if (!d.height) d.height = 'auto';
        if (!d.frame) d.frame = d.height === 'screen' ? 'line' : 'none';
        return [
          mediaField(d, 'media_id', 'image'),
          inlineField(d, 'caption', 'Bildunterschrift (optional)', '', false,
            function () { return styleSelect(d, 'caption_style', 'Textstil Bildunterschrift', allStyles('Standard (Caption)')); }),
          el('div', { class: 'opts opts--tight' }, [
            selectField(d, 'height', 'Höhe', [['auto', 'Automatisch (ganzes Bild)'], ['screen', 'Bildschirmhoch (zugeschnitten)']]),
            selectField(d, 'frame', 'Rahmen', [['none', 'Ohne'], ['line', 'Feine Linie']]),
            bleedField(d)
          ])
        ];
      },
      summary: function (d) { var m = CMS.media[d.media_id]; return m ? m.name : ''; }
    },
    image_text: {
      label: 'Bild + Text', desc: 'Bild und Text nebeneinander',
      create: function () { return { media_id: 0, side: 'left', frame: 'none', html: { de: '', en: '' } }; },
      form: function (d) {
        if (!d.frame) d.frame = 'none';
        return [
          el('div', { class: 'image-text-edit' }, [mediaField(d, 'media_id', 'image'),
            richField(d, 'html', null, null, function () { return styleSelect(d, 'text_style', 'Textstil Text', allStyles('Standard (Body)')); })]),
          el('div', { class: 'opts' }, [
            selectField(d, 'side', 'Bild', [['left', 'Links'], ['right', 'Rechts']]),
            selectField(d, 'frame', 'Rahmen', [['none', 'Ohne'], ['line', 'Feine Linie']])
          ])
        ];
      },
      summary: function (d) { return stripHtml(tr(d.html).de); }
    },
    video: {
      label: 'Video', desc: 'Upload, YouTube oder Vimeo',
      create: function () {
        return { source: 'youtube', url: '', ratio: 'auto', more: [], media_id: 0, poster_id: 0, width: 'wide', loop: false, caption: { de: '', en: '' } };
      },
      form: function (d, rerender) {
        if (!d.ratio) d.ratio = 'auto';
        var parts = [el('div', { class: 'opts' }, [
          selectField(d, 'source', 'Quelle', [
            ['youtube', 'YouTube'],
            ['vimeo', 'Vimeo'],
            ['upload', 'Eigene Datei (Mediathek)'],
            ['link', 'Link zu MP4-Datei']
          ], rerender),
          // Format nur für YouTube/Vimeo nötig; eigene Videos zeigen ihr Format von selbst
          d.source === 'youtube' || d.source === 'vimeo'
            ? selectField(d, 'ratio', 'Format', [['auto', 'Automatisch'], ['16/9', 'Quer 16:9'], ['9/16', 'Hoch 9:16'], ['4/5', 'Hoch 4:5'], ['1/1', 'Quadrat 1:1']])
            : null,
          bleedField(d)
        ])];
        if (d.source === 'upload') {
          parts.push(mediaField(d, 'media_id', 'video'));
        } else {
          var placeholders = { youtube: 'https://www.youtube.com/watch?v=…', vimeo: 'https://vimeo.com/123456789' };
          var input = el('input', { type: 'url', placeholder: placeholders[d.source] || 'https://…/video.mp4' });
          input.value = d.url || '';
          input.addEventListener('input', function () {
            d.url = input.value.trim();
            refreshSummary();
            // Quelle aus der Adresse erkennen (YouTube, Vimeo, MP4-Link), damit man nur den Link einfügen muss
            var found = /youtu\.?be/i.test(d.url) ? 'youtube' : /vimeo\.com/i.test(d.url) ? 'vimeo' : /\.(mp4|webm|mov)(\?|$)/i.test(d.url) ? 'link' : '';
            if (found && found !== d.source) { d.source = found; rerender(); markDirty(); }
          });
          parts.push(el('label', { class: 'field' }, [el('span', { class: 'field__label', text: 'Adresse des Videos (Link einfügen, die Quelle wird erkannt)' }), input]));
        }
        // Weitere Videos im selben Block: ein Feld pro Link. Enter übernimmt den Link und öffnet ein neues leeres Feld.
        if (!Array.isArray(d.more)) d.more = [];
        var moreList = el('div', { class: 'more-links' });
        var syncMore = function () {
          d.more = Array.prototype.map.call(moreList.querySelectorAll('input'), function (i) { return i.value.trim(); }).filter(Boolean);
          refreshSummary();
        };
        var addMore = function (value, focus) {
          var input = el('input', { type: 'url', placeholder: 'https://… (YouTube, Vimeo oder MP4)', 'aria-label': 'Weiteres Video' });
          input.value = value || '';
          var row = el('div', { class: 'more-links__row' }, [
            input,
            el('button', { type: 'button', class: 'icon-btn icon-btn--danger', title: 'Link entfernen', 'aria-label': 'Link entfernen', text: '✕', onclick: function () {
              row.remove();
              if (!moreList.querySelector('input')) addMore('', false);
              syncMore();
              markDirty();
            } })
          ]);
          input.addEventListener('input', syncMore);
          input.addEventListener('keydown', function (e) {
            if (e.key !== 'Enter') return;
            e.preventDefault(); // nicht das ganze Formular absenden
            if (input.value.trim() === '') return;
            var next = row.nextElementSibling && row.nextElementSibling.querySelector('input');
            if (next && next.value === '') next.focus(); else addMore('', true);
          });
          moreList.appendChild(row);
          if (focus) input.focus();
        };
        d.more.forEach(function (u) { addMore(u, false); });
        addMore('', false); // immer ein leeres Feld am Ende
        parts.push(el('div', { class: 'field' }, [el('span', { class: 'field__label', text: 'Weitere Videos (optional): Link einfügen und Enter drücken' }), moreList]));
        if (d.source === 'upload' || d.source === 'link') {
          parts.push(checkField(d, 'loop', 'Automatisch als Loop abspielen (startet ohne Ton, Knopf unten rechts schaltet den Ton ein) – gut für kurze Clips'));
          parts.push(mediaField(d, 'poster_id', 'image', 'Vorschaubild (optional)', { alt: false }));
        } else {
          parts.push(el('p', { class: 'hint', text: 'YouTube wird ohne Tracking-Cookies (youtube-nocookie) eingebettet, Vimeo mit «Do not track».' }));
        }
        parts.push(inlineField(d, 'caption', 'Bildunterschrift (optional)', '', false,
          function () { return styleSelect(d, 'caption_style', 'Textstil Bildunterschrift', allStyles('Standard (Caption)')); }));
        parts.push(el('p', { class: 'hint', text: 'Mit weiteren Links oder mehreren Video-Blöcken direkt untereinander entsteht auf der Website ein Slider mit ‹ 1 / 3 ›.' }));
        return parts;
      },
      summary: function (d) {
        if (d.source === 'upload') { var m = CMS.media[d.media_id]; return m ? m.name : ''; }
        var n = (d.more || []).length;
        return (d.url || '') + (n ? ' + ' + n + ' weitere' : '');
      }
    },
    gallery: {
      label: 'Galerie', desc: 'Mehrere Bilder, mit Lightbox oder verlinkt (Bildraster)',
      create: function () { return { items: [], columns: 3, crop: false, display: 'grid' }; },
      form: function (d) {
        if (d.caption_style === undefined) d.caption_style = '';
        return [
          galleryField(d),
          el('div', { class: 'opts' }, [
            selectField(d, 'display', 'Darstellung', [['grid', 'Raster'], ['slider', 'Slider (ein Bild, unten blättern)']]),
            selectField(d, 'caption_style', 'Textstil Bildunterschriften', allStyles('Standard (Caption)')),
            selectField(d, 'columns', 'Spalten (beim Raster)', [[2, '2'], [3, '3'], [4, '4']]),
            checkField(d, 'crop', 'Bilder quadratisch zuschneiden')
          ]),
          el('p', { class: 'hint', text: 'Mit Link führt ein Klick aufs Bild zur Adresse, z. B. zu einem Projekt. Die Bildunterschrift erscheint dann beim Darüberfahren. Ohne Link öffnet sich die Lightbox. Im Slider werden Bilder nie zugeschnitten.' })
        ];
      },
      summary: function (d) { return (d.items || []).length + ' Bilder' + (d.display === 'slider' ? ', Slider' : ''); }
    },
    all_projects: {
      label: 'Alle Projekte', desc: 'Alle veröffentlichten Projekte als Bildraster, automatisch',
      create: function () { return { per_row: 4, limit: 0, titles: 'hover', display: 'grid' }; },
      form: function (d, rerender) {
        if (!d.per_row) d.per_row = 4;
        if (!d.display) d.display = 'grid';
        var limit = el('input', { type: 'number', min: '0', max: '100', step: '1', style: 'width:7rem' });
        limit.value = d.limit || 0;
        limit.addEventListener('input', function () { d.limit = Math.max(0, parseInt(limit.value, 10) || 0); });
        return [
          el('div', { class: 'opts' }, [
            el('label', { class: 'field' }, [el('span', { class: 'field__label', text: 'Anzahl (0 = alle)' }), limit]),
            selectField(d, 'display', 'Darstellung', [['grid', 'Raster (alle sichtbar)'], ['carousel', 'Karussell (blättern, Endlos-Schleife)'], ['collage', 'Spaltenwechsel (Projekte wandern im Slalom durch die Spalten)']], rerender),
            selectField(d, 'per_row', 'Projekte pro Zeile / Spalten', [[2, '2'], [3, '3'], [4, '4'], [5, '5'], [6, '6']]),
            selectField(d, 'titles', 'Projekttitel', [['hover', 'Beim Darüberfahren'], ['below', 'Immer unter dem Bild']])
          ]),
          d.display === 'collage' ? checkField(d, 'filter', ' Filter nach Kategorie zeigen (klein über der Trennlinie)') : null,
          bleedField(d),
          el('p', { class: 'hint', text: 'Zeigt jedes veröffentlichte Projekt mit Titelbild (sonst dem ersten Bild darin) und Link zum Projekt. Neue Projekte erscheinen von selbst. Reihenfolge wie in der Übersicht links, bei einer Anzahl also die obersten.' })
        ];
      },
      summary: function (d) { return (d.limit ? d.limit + ' Projekte, ' : 'alle, ') + (d.per_row || 4) + ' pro Zeile'; }
    },
    links: {
      label: 'Links', desc: 'Liste von Links, z. B. Social Media, E-Mail, Impressum',
      create: function () { return { items: [{ label: { de: '', en: '' }, url: '', new_tab: false }] }; },
      form: function (d, rerender) {
        var list = el('div', { class: 'buttons-edit' });
        d.items.forEach(function (item, i) {
          var url = el('input', { type: 'text', placeholder: 'https://… oder /impressum oder name@beispiel.ch' });
          url.value = item.url || '';
          url.addEventListener('input', function () { item.url = url.value.trim(); });
          list.appendChild(el('div', { class: 'buttons-edit__item' }, [
            trField(item, 'label', 'Link ' + (i + 1) + ': Text', { placeholder: 'z. B. Instagram' }),
            el('label', { class: 'field' }, [el('span', { class: 'field__label', text: 'Adresse' }), url]),
            el('div', { class: 'opts' }, [
              checkField(item, 'new_tab', 'In neuem Tab öffnen'),
              checkField(item, 'preview', 'Als Vorschau einbetten (Figma-Link)'),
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
          checkField(d, 'stack', 'Links untereinander statt nebeneinander'),
          el('p', { class: 'hint', text: 'Eigene Seite: /kuerzel (z. B. /impressum). E-Mail: einfach die Adresse eintragen, z. B. hallo@sarinadaros.ch – gibt es eine veröffentlichte Seite mit Kontaktformular, führt der Link dorthin und die Adresse bleibt verborgen (Schutz vor Spam). Ohne Text wird die Adresse angezeigt. Figma: Link aus «Teilen» kopieren und «Als Vorschau einbetten» wählen; in Figma muss «Jeder mit dem Link» Zugriff haben. Hinweis: Figma kann dabei Cookies setzen (in der Datenschutzerklärung erwähnen).' })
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
    tools: {
      label: 'Tools', desc: 'Logos und Namen deiner Tools, als laufendes Band',
      create: function () { return { heading: { de: '', en: '' }, heading_size: 'l', items: [], per_row: 6, display: 'carousel', show_names: true }; },
      form: function (d) {
        if (!d.per_row) d.per_row = 6;
        if (!d.display) d.display = 'carousel';
        if (d.show_names === undefined) d.show_names = true;
        if (!d.heading_size) d.heading_size = 'l';
        return [
          inlineField(d, 'heading', 'Überschrift (optional)', 'z. B. Meine Tools', false,
            function () { return styleSelect(d, 'heading_size', 'Textstil Überschrift', headingStyles()); }),
          galleryField(d, { caption: 'Name des Tools' }),
          el('div', { class: 'opts' }, [
            selectField(d, 'display', 'Darstellung', [['carousel', 'Laufendes Band'], ['grid', 'Raster (alle sichtbar)']]),
            selectField(d, 'per_row', 'Tools gleichzeitig sichtbar', [[2, '2'], [3, '3'], [4, '4'], [5, '5'], [6, '6'], [7, '7'], [8, '8'], [10, '10']])
          ]),
          checkField(d, 'show_names', 'Namen unter den Logos anzeigen', refreshSummary),
          el('p', { class: 'hint', text: 'Logos am besten als SVG oder PNG mit durchsichtigem Hintergrund: Sie werden einfarbig in deiner Textfarbe angezeigt. Unter jedem Logo den Namen eintragen (leer = Alt-Text des Bildes); Link optional (z. B. zur Website des Tools).' })
        ];
      },
      summary: function (d) { return (d.items || []).length + ' Tools'; }
    },
    contact: {
      label: 'Kontaktformular', desc: 'Name, E-Mail, Nachricht – über Formspree',
      create: function () { return { heading: { de: '', en: '' }, heading_size: 'l', text: { de: '', en: '' }, endpoint: '', button_label: { de: '', en: '' } }; },
      form: function (d) {
        if (!d.heading_size) d.heading_size = 'l';
        var endpoint = el('input', { type: 'url', placeholder: 'https://formspree.io/f/abcdwxyz' });
        endpoint.value = d.endpoint || '';
        var warn = el('p', { class: 'hint hint--warn' });
        var check = function () {
          d.endpoint = endpoint.value.trim();
          warn.textContent = d.endpoint && !/^https:\/\/formspree\.io\/f\/[A-Za-z0-9]{4,20}$/.test(d.endpoint)
            ? 'Das ist keine Formspree-Adresse. Sie sieht so aus: https://formspree.io/f/abcdwxyz' : '';
          refreshSummary();
        };
        endpoint.addEventListener('input', check);
        check();
        return [
          inlineField(d, 'heading', 'Überschrift (optional)', 'z. B. Schreib mir', false,
            function () { return styleSelect(d, 'heading_size', 'Textstil Überschrift', headingStyles()); }),
          inlineField(d, 'text', 'Text über dem Formular (optional)', 'z. B. Ich freue mich auf deine Nachricht.', true, null, true),
          el('label', { class: 'field' }, [el('span', { class: 'field__label', text: 'Formspree-Adresse (in Formspree unter «Integration»)' }), endpoint]),
          warn,
          trField(d, 'button_label', 'Text auf dem Button (optional)', { placeholder: 'Senden' }),
          el('p', { class: 'hint', text: 'Felder: Name, E-Mail, Nachricht. Ohne gültige Formspree-Adresse erscheint das Formular nicht. Die Nachrichten laufen über Formspree (USA): in der Datenschutzerklärung erwähnen.' })
        ];
      },
      summary: function (d) { return stripHtml(tr(d.heading).de) || (d.endpoint ? 'Formspree' : 'noch keine Adresse'); }
    },
    testimonial: {
      label: 'Testimonial', desc: 'Stimme einer Kundin oder eines Kunden',
      create: function () {
        return { quote: { de: '', en: '' }, name: '', role: { de: '', en: '' }, company: '', media_id: 0, photo_fit: 'cover', photo_focus: '50% 50%', entry_id: 0 };
      },
      form: function (d) {
        if (!d.photo_fit) d.photo_fit = 'cover';
        var projects = [[0, 'Kein Projekt']].concat((data.projects || []).map(function (p) { return [p.id, p.name]; }));
        return [
          inlineField(d, 'quote', 'Zitat', 'Was wurde über deine Arbeit gesagt?', true,
            function () { return styleSelect(d, 'quote_style', 'Textstil Zitat', allStyles('Standard (Lead)')); }),
          el('div', { class: 'opts' }, [
            textField(d, 'name', 'Name', 'z. B. Anna Muster'),
            trField(d, 'role', 'Rolle', { placeholder: 'z. B. Marketingleiterin' }),
            textField(d, 'company', 'Firma', 'z. B. Valida')
          ]),
          selectField(d, 'entry_id', 'Zugehöriges Projekt', projects),
          mediaField(d, 'media_id', 'image', 'Bild (optional, z. B. Porträt oder Logo)', { focus: 'photo_focus' }),
          el('div', { class: 'opts' }, [
            selectField(d, 'photo_fit', 'Bild im Kreis', [['cover', 'Zuschneiden (Foto)'], ['contain', 'Ganz zeigen (Logo)']])
          ]),
          el('p', { class: 'hint', text: 'Foto: Klick ins Bild setzt den Mittelpunkt, der im Kreis sichtbar bleibt (z. B. das Gesicht). Logo: «Ganz zeigen» stellt es vollständig und mittig in den Kreis.' }),
          el('p', { class: 'hint', text: 'Der Link «Zum Projekt» erscheint, sobald das Projekt online ist. Mehrere Testimonials direkt untereinander werden auf der Website automatisch zu einem Slider (Einstellungen vom ersten).' })
        ];
      },
      summary: function (d) { return [d.name, stripHtml(tr(d.quote).de)].filter(Boolean).join(': '); }
    },
    divider: {
      label: 'Trennlinie', desc: 'Linie zwischen Abschnitten',
      create: function () { return { width: 'wide', icon: false, side: 'none' }; },
      form: function (d, rerender) {
        if (!d.side) d.side = 'filter'; // ältere Trennlinien: wie bisher Anzahl und Filter
        return [
          checkField(d, 'icon', ' Herz (Favicon) in der Mitte zeigen'),
          el('div', { class: 'opts' }, [
            selectField(d, 'side', 'Auf der Linie', [
              ['none', 'Nichts'],
              ['filter', 'Anzahl und Filter der Projekte darunter'],
              ['text', 'Eigener Text und Link']
            ], rerender)
          ]),
          d.side === 'text' ? el('div', { class: 'opts' }, [
            trField(d, 'left', 'Text links (optional)', { placeholder: 'z. B. Portfolio' }),
            trField(d, 'link_label', 'Link rechts: Text', { placeholder: 'z. B. Alle Projekte' }),
            textField(d, 'link_url', 'Link rechts: Adresse', '/projekte')
          ]) : null,
          d.side === 'filter' ? el('p', { class: 'hint', text: 'Funktioniert, wenn direkt darunter der Block «Alle Projekte» als Spaltenwechsel steht. Den Filter schaltest du dort ein.' }) : null,
          bleedField(d)
        ];
      },
      summary: function () { return ''; }
    }
  };
  // Reihenfolge im Menü «+ Block hinzufügen»
  var order = [
    'hero', 'intro', 'text', 'image', 'gallery', 'all_projects', 'tools', 'video', 'image_text',
    'links', 'testimonial', 'contact', 'divider'
  ];
  // Im Footer nur die erlaubten Blöcke (Liste kommt aus PHP). Copyright gibt es nur dort.
  order = Array.isArray(data.types) ? data.types.filter(function (t) { return defs[t]; }) : order;

  /* ---------- Blockliste darstellen ---------- */

  /*
   * Welcher Textstil aus dem Corporate Design Manual ein Block verwendet (Etikett im Editor).
   * Muss zu site.css passen. Blöcke ohne Eintrag haben eine eigene Gestaltung (z. B. Buttons).
   */
  var textStyles = {
    hero: 'H1',
    intro: function (d) {
      var found = (data.textStyles || []).filter(function (s) { return s[0] === (d.text_style || 'lead'); })[0];
      var style = found ? found[1] : 'Lead';
      return tr(d.heading).de ? headingLabel(d.heading_size) + ' + ' + style : style;
    },
    text: function (d) {
      var found = (data.textStyles || []).filter(function (s) { return s[0] === (d.text_style || 'body'); })[0];
      var body = found ? found[1] : 'Body';
      return tr(d.heading).de ? headingLabel(d.heading_size) + ' + ' + body : body;
    },
    image_text: function (d) {
      var found = (data.textStyles || []).filter(function (st) { return st[0] === d.text_style; })[0];
      return found ? found[1] : 'Body';
    },
    links: 'Body',
    testimonial: 'Lead',
    contact: 'Body',
    tools: 'Caption',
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

  // Schmale Kästen (unter 480 px) bekommen die Klasse is-narrow: dann ☰-Menü statt Knopfleiste (admin.css)
  var narrowWatch = window.ResizeObserver ? new ResizeObserver(function (entries) {
    entries.forEach(function (entry) {
      entry.target.classList.toggle('is-narrow', entry.contentRect.width < 480);
    });
  }) : null;

  // ☰-Menü eines Blocks schliesst sich bei einem Klick ausserhalb seiner Kopfzeile
  // (das Fenster «Einstellungen» steckt in der Kopfzeile und bleibt also offen)
  document.addEventListener('click', function (e) {
    document.querySelectorAll('.block-card.tools-open').forEach(function (c) {
      if (!c.querySelector('.block-card__head').contains(e.target)) c.classList.remove('tools-open');
    });
  });

  function card(block, index) {
    var def = defs[block.type];
    if (!def) return null;
    block.data = Object.assign(def.create(), block.data || {});
    var body = el('div', { class: 'block-card__body' });
    var summary = el('span', { class: 'block-card__summary' });
    var styleTag = el('span', { class: 'block-card__tag', title: 'Textstil aus dem Corporate Design Manual' });
    summaries.push({ node: summary, styleNode: styleTag, def: def, block: block });

    // Breite in der Zeile (Einstellungen des Blocks): schmale Kästen stehen auch im Editor nebeneinander
    var span = (block.style && block.style.span) || 'full';
    var start = span !== 'full' && block.style && block.style.start && block.style.start !== 'auto' ? ' start-' + block.style.start : '';
    var node = el('div', {
      class: 'block-card span-' + span + start + (collapsed[block.id] ? ' is-collapsed' : ''),
      'data-id': block.id
    });
    var handle = el('span', { class: 'handle', title: 'Ziehen zum Verschieben', text: '⋮⋮' });
    handle.addEventListener('mousedown', function () { node.draggable = true; });
    node.addEventListener('dragend', function () { node.draggable = false; });


    // Ein- und ausklappen: mit dem Pfeil (CSS-Klasse chev) oder mit einem Klick auf die Kopfzeile
    var collapseBtn = el('button', {
      type: 'button', class: 'icon-btn chev', title: 'Ein-/Ausklappen', 'aria-label': 'Ein- oder ausklappen',
      'aria-expanded': collapsed[block.id] ? 'false' : 'true'
    });
    var toggleCollapse = function () {
      collapsed[block.id] = !collapsed[block.id];
      node.classList.toggle('is-collapsed', collapsed[block.id]);
      collapseBtn.setAttribute('aria-expanded', collapsed[block.id] ? 'false' : 'true');
      // Textfelder passen ihre Höhe erst an, wenn sie sichtbar sind (zugeklappt wäre die Höhe 0)
      if (!collapsed[block.id]) {
        node.querySelectorAll('textarea').forEach(function (ta) { ta.style.height = 'auto'; ta.style.height = ta.scrollHeight + 'px'; });
      }
    };
    collapseBtn.addEventListener('click', toggleCollapse);

    var head = el('div', { class: 'block-card__head' }, [
      handle,
      el('span', { class: 'block-card__type', text: def.label }),
      styleTag,
      summary,
      // ☰ öffnet die Knöpfe (Einstellungen, Duplizieren, Ein-/Ausklappen) als Menü; verschoben wird am Griff ⋮⋮
      el('button', {
        type: 'button', class: 'icon-btn block-card__burger', title: 'Einstellungen und Werkzeuge', 'aria-label': 'Menü des Blocks', text: '☰',
        onclick: function () { node.classList.toggle('tools-open'); }
      }),
      el('span', { class: 'block-card__tools' }, [
        styleBox(block),
        el('button', { type: 'button', class: 'icon-btn', title: 'Duplizieren', 'aria-label': 'Duplizieren', text: '⧉', onclick: function () {
          var copy = JSON.parse(JSON.stringify(block));
          copy.id = uid();
          blocks.splice(index + 1, 0, copy);
          markDirty();
          render(copy.id);
        } }),
        collapseBtn
      ]),
      // Löschen immer sichtbar (nicht im ☰-Menü); Nachfrage direkt im Block statt als Browser-Fenster
      el('button', { type: 'button', class: 'icon-btn icon-btn--danger block-card__delete', title: 'Block löschen', 'aria-label': 'Block löschen', text: '✕', onclick: function () {
        confirmBar.hidden = false;
        confirmBar.querySelector('[data-cancel]').focus();
      } })
    ]);

    // Leiste «Wirklich löschen?» unter der Kopfzeile, erscheint nach Klick auf ✕
    var confirmBar = el('div', { class: 'block-card__confirm', role: 'alert', hidden: true }, [
      el('span', { text: 'Block «' + def.label + '» wirklich löschen?' }),
      el('button', { type: 'button', class: 'btn btn--small btn--danger', text: 'Löschen', onclick: function () {
        blocks.splice(index, 1);
        markDirty();
        render();
      } }),
      el('button', { type: 'button', class: 'btn btn--small btn--ghost', text: 'Abbrechen', 'data-cancel': '', onclick: function () {
        confirmBar.hidden = true;
      } })
    ]);
    confirmBar.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { e.stopPropagation(); confirmBar.hidden = true; }
    });

    // Klick auf die Kopfzeile klappt zu/auf – aber nicht bei Knöpfen, Einstellungen oder dem Griff zum Ziehen
    head.addEventListener('click', function (e) {
      if (e.target.closest('button, a, input, select, details, .handle')) return;
      toggleCollapse();
    });

    var rerender = function () {
      body.innerHTML = '';
      def.form(block.data, rerender).forEach(function (n) { if (n) body.appendChild(n); });
      refreshSummary();
    };
    rerender();
    node.appendChild(head);
    node.appendChild(confirmBar);
    node.appendChild(body);
    if (narrowWatch) narrowWatch.observe(node);
    return node;
  }

  /**
   * «Einstellungen» des Blocks: Spalten, Hintergrund, Abstand – gleich für alle Blöcke.
   * Knopf oben rechts im Block, öffnet ein kleines schwebendes Fenster (spart Platz im Block).
   */
  var spaceOptions = [['auto', 'Automatisch'], ['0', 'Kein'], ['s', 'Klein'], ['m', 'Mittel'], ['l', 'Gross']];
  function styleBox(block) {
    block.style = Object.assign({ bg: 'none', bg_mode: 'band', pt: 'auto', pb: 'auto', span: 'full', start: 'auto', valign: 'start', overlap: 'none', align: 'left', anim: 'auto' }, block.style || {});
    var s = block.style;
    var opts = el('div', { class: 'style-pop__panel' });
    var toggle = el('summary', { class: 'style-pop__toggle', title: 'Hintergrund und Abstände' });
    // «•» zeigt, dass etwas vom Standard abweicht
    var mark = function () {
      var changed = s.bg !== 'none' || s.pt !== 'auto' || s.pb !== 'auto' || s.span !== 'full' || s.start !== 'auto' || s.valign !== 'start' || s.overlap !== 'none' || s.align !== 'left' || s.anim !== 'auto';
      toggle.textContent = 'Einstellungen' + (changed ? ' •' : '');
    };
    // Kleine Überschrift einer Gruppe im Fenster (Raster, Hintergrund, Abstand)
    var group = function (title) { opts.appendChild(el('p', { class: 'style-pop__group', text: title })); };

    var fill = function () {
      opts.innerHTML = '';
      // Raster: wie breit der Block ist und wo er beginnt
      group('Raster');
      // Breite des Blocks: ganze Breite, Hälfte oder Drittel («Zwei Drittel» nur noch für ältere Blöcke, die es schon haben)
      var spans = [['full', 'Ganze Breite'], ['half', 'Hälfte'], ['third', 'Drittel']];
      if (s.span === 'twothirds') spans.push(['twothirds', 'Zwei Drittel']);
      opts.appendChild(selectField(s, 'span', 'Breite', spans, function () { s.start = 'auto'; markDirty(); render(block.id); }));
      var starts = {
        third: [['auto', 'Automatisch'], ['1', 'Links'], ['2', 'Mitte'], ['3', 'Rechts']],
        twothirds: [['auto', 'Automatisch'], ['1', 'Spalte 1–2'], ['2', 'Spalte 2–3']],
        half: [['auto', 'Automatisch'], ['1', 'Links'], ['2', 'Rechts']]
      }[s.span];
      if (starts) {
        opts.appendChild(selectField(s, 'start', 'Position', starts, function () { markDirty(); render(block.id); }));
        // Nur neben anderen Blöcken sinnvoll: Ausrichtung in der Höhe und Überlappen des Nachbarn
        opts.appendChild(selectField(s, 'valign', 'Vertikal', [['start', 'Oben'], ['center', 'Mitte'], ['end', 'Unten']], mark));
        opts.appendChild(selectField(s, 'overlap', 'Überlappen', [['none', 'Kein'], ['left', 'Ragt nach links'], ['right', 'Ragt nach rechts']], mark));
        opts.appendChild(el('p', { class: 'hint style-pop__wide', text: 'Schmale Blöcke nacheinander stehen nebeneinander, auf dem Handy untereinander.' }));
      }
      // Ausrichtung des Inhalts: gilt bei jeder Breite (bei Hälfte/Drittel innerhalb der Spalte)
      opts.appendChild(selectField(s, 'align', 'Ausrichtung', [['left', 'Linksbündig'], ['center', 'Mittig'], ['right', 'Rechtsbündig']], mark));
      group('Hintergrund');
      opts.appendChild(selectField(s, 'bg', 'Farbe', [
        ['none', 'Keiner'],
        ['surface', 'Fläche'],
        ['accent', 'Akzentfarbe'],
        ['dark', 'Dunkel (Textfarbe)']
      ], function () { fill(); markDirty(); }));
      if (s.bg !== 'none') {
        opts.appendChild(selectField(s, 'bg_mode', 'Form', [['band', 'Band (ganze Breite)'], ['box', 'Fläche (Inhaltsbreite)']]));
      }
      group('Abstand');
      opts.appendChild(selectField(s, 'pt', 'Oben', spaceOptions, mark));
      opts.appendChild(selectField(s, 'pb', 'Unten', spaceOptions, mark));
      group('Animation');
      opts.appendChild(selectField(s, 'anim', 'Beim Scrollen', [['auto', 'Einblenden (wie in den Einstellungen)'], ['none', 'Keine Animation']], mark));
      mark();
    };
    fill();
    var pop = el('details', { class: 'style-pop', 'data-close-outside': '' }, [toggle, opts]);

    // Fenster immer ganz sichtbar: unter dem Knopf, aber nie unter der Sidebar oder über den Fensterrand hinaus
    var place = function () {
      if (!pop.open) return;
      var btn = toggle.getBoundingClientRect();
      var main = document.querySelector('.main');
      var minLeft = (main ? main.getBoundingClientRect().left : 0) + 8;
      var width = opts.offsetWidth;
      var left = Math.min(btn.right - width, window.innerWidth - width - 8);
      opts.style.left = Math.max(minLeft, left) + 'px';
      opts.style.top = (btn.bottom + 6) + 'px';
      opts.style.maxHeight = Math.max(200, window.innerHeight - btn.bottom - 16) + 'px';
    };
    pop.addEventListener('toggle', function () {
      opts.classList.toggle('is-floating', pop.open);
      if (pop.open) {
        place();
        window.addEventListener('scroll', place, true);
        window.addEventListener('resize', place);
      } else {
        window.removeEventListener('scroll', place, true);
        window.removeEventListener('resize', place);
      }
    });
    return pop;
  }

  function render(focusId) {
    summaries = [];
    if (narrowWatch) narrowWatch.disconnect();
    root.innerHTML = '';
    if (!blocks.length) {
      root.appendChild(el('p', { class: 'blocks-empty', text: 'Noch keine Blöcke. Füge Text, Bilder, Videos oder eine Galerie hinzu.' }));
    }
    var isNarrow = function (b) { return b && b.style && b.style.span && b.style.span !== 'full'; };
    blocks.forEach(function (block, i) {
      // Zwischen zwei schmalen Blöcken kein «+», sonst stünden sie nicht nebeneinander
      if (!(isNarrow(blocks[i - 1]) && isNarrow(block))) root.appendChild(inserter(i));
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
  // Nach dem Speichern wieder an die Stelle scrollen, an der man war
  if (keep && typeof keep.y === 'number') {
    requestAnimationFrame(function () { window.scrollTo(0, keep.y); });
  }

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
    var focusInput = box.querySelector('[data-focus-input]');
    var show = function () {
      preview.innerHTML = '';
      var m = CMS.media[input.value];
      if (m && m.thumb) {
        var img = el('img', { src: m.thumb, alt: '' });
        preview.appendChild(img);
        // Bildmittelpunkt: ganzes Bild zeigen, Klick setzt den Punkt (Prozent von links und oben)
        if (focusInput) {
          preview.classList.add('cover-preview--focus');
          var dot = el('span', { class: 'focus-dot', title: 'Bildmittelpunkt' });
          var place = function () {
            var p = focusInput.value.split(' ');
            dot.style.left = p[0];
            dot.style.top = p[1];
          };
          img.addEventListener('click', function (e) {
            var r = img.getBoundingClientRect();
            var x = Math.round(Math.min(100, Math.max(0, (e.clientX - r.left) / r.width * 100)));
            var y = Math.round(Math.min(100, Math.max(0, (e.clientY - r.top) / r.height * 100)));
            focusInput.value = x + '% ' + y + '%';
            place();
            markDirty();
          });
          preview.appendChild(dot);
          place();
        }
      }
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

  /* Titel-Kasten zuklappbar: Klick auf die Kopfzeile oder den Pfeil. Zugeklappt steht der Titel in der Kopfzeile. */
  var titleCard = document.querySelector('[data-title-card]');
  if (titleCard) {
    var titleBtn = titleCard.querySelector('[data-title-collapse]');
    var titleSummary = titleCard.querySelector('[data-title-summary]');
    var titleInput = titleCard.querySelector('input[name="title[de]"]');
    var toggleTitle = function () {
      var closed = titleCard.classList.toggle('is-collapsed');
      titleBtn.setAttribute('aria-expanded', closed ? 'false' : 'true');
      titleSummary.textContent = closed ? titleInput.value : '';
    };
    titleCard.querySelector('.block-card__head').addEventListener('click', function (e) {
      if (e.target.closest('a, input, select, label, .block-card__tools') || (e.target.closest('button') && e.target !== titleBtn)) return;
      toggleTitle();
    });
  }

  /* Kasten «Projektinfos»: fest an seiner Stelle, startet zugeklappt; zugeklappt stehen die Infos in der Kopfzeile */
  document.querySelectorAll('[data-fixed-card]').forEach(function (card) {
    var btn = card.querySelector('[data-fixed-collapse]');
    var summary = card.querySelector('[data-fixed-summary]');
    var fill = function () {
      var parts = [];
      card.querySelectorAll('input[name="meta[year]"], input[name="meta[client][de]"]').forEach(function (i) { if (i.value.trim()) parts.push(i.value.trim()); });
      card.querySelectorAll('input[name="categories[]"]:checked').forEach(function (c) { parts.push(c.getAttribute('data-cat-name')); });
      var off = card.querySelector('[data-show-info]');
      if (off && !off.checked) parts = ['ausgeblendet'];
      summary.textContent = card.classList.contains('is-collapsed') ? (parts.join(' · ') || 'leer') : '';
    };
    card.querySelector('.block-card__head').addEventListener('click', function (e) {
      if (e.target.closest('a, input, select') || (e.target.closest('button') && e.target !== btn)) return;
      var closed = card.classList.toggle('is-collapsed');
      btn.setAttribute('aria-expanded', closed ? 'false' : 'true');
      fill();
    });
    fill();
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
    // Offene Blöcke und Scroll-Position merken (nur in diesem Tab, bis zum Neuladen nach dem Speichern)
    try {
      sessionStorage.setItem(keepKey, JSON.stringify({
        open: blocks.filter(function (b) { return b && b.id && !collapsed[b.id]; }).map(function (b) { return b.id; }),
        y: window.scrollY
      }));
    } catch (err) { /* ohne Speicher: Blöcke starten zugeklappt */ }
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
