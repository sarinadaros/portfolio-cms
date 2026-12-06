/*
 * Corporate Design Manual:
 *  - Umrechnung der Grössen von pt in px (1 pt = 1.333 px)
 *  - Live-Vorschau jedes Textstils
 *  - eigene Stile hinzufügen und löschen
 *  - Speichern: Punkt am Button bei ungespeicherten Änderungen, Cmd+S, Warnung beim Verlassen
 *  - Kontrast-Warnung: Schriftfarbe zum Hintergrund nach dem Richtwert für Barrierefreiheit (WCAG)
 */
(function () {
  'use strict';
  var form = document.querySelector('[data-fonts]');
  if (!form) return;
  var fonts = JSON.parse(form.getAttribute('data-fonts') || '{}');
  var list = form.querySelector('[data-styles]');
  var template = form.querySelector('[data-style-template]');
  var addButton = form.querySelector('[data-style-add]');
  var MAX_CUSTOM = 20;

  /* Grösse eines Feldes in px, z. B. 48 pt → 64 px */
  function sizePx(wrap) {
    return Number(wrap.querySelector('input').value) * 4 / 3;
  }

  /* px-Angabe neben jedem Grössenfeld */
  function updatePx(wrap) {
    var empty = wrap.querySelector('input').value === '';
    wrap.querySelector('[data-px]').textContent = empty ? '' : '= ' + Math.round(sizePx(wrap) * 10) / 10 + ' px';
  }

  /* Aktueller Wert einer Farbe aus dem Farb-Bereich oben, z. B. 'text' → '#1c1c1c' */
  function colorValue(name) {
    var field = form.querySelector('[data-color="color_' + name + '"]') || form.querySelector('[data-color="' + name + '"]');
    return field ? field.value : '';
  }

  /* Kontrast zweier Farben nach WCAG, z. B. Schwarz auf Weiss = 21 : 1, gleiche Farbe = 1 : 1 */
  function luminance(hex) {
    var m = /^#?([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i.exec(hex || '');
    if (!m) return null;
    var c = [m[1], m[2], m[3]].map(function (h) {
      var v = parseInt(h, 16) / 255;
      return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
  }
  function contrast(a, b) {
    var la = luminance(a);
    var lb = luminance(b);
    if (la === null || lb === null) return null;
    return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
  }

  /* Hinweis «Kontrast 9.8 : 1» – rot, wenn er unter dem Mindestwert liegt */
  function showContrast(out, ratio, min) {
    if (ratio === null) { out.textContent = ''; return; }
    var ok = ratio >= min;
    var full = 'Kontrast zum Hintergrund ' + ratio.toFixed(1) + ' : 1' + (ok ? '' : ' – zu schwach, mindestens ' + min + ' : 1');
    // Kurz (Farbtabelle und Textstile bleiben einzeilig), ganzer Satz beim Darüberfahren
    out.textContent = ratio.toFixed(1) + ' : 1' + (ok ? '' : ' zu schwach');
    out.title = full;
    out.classList.toggle('is-low', !ok);
  }

  function updateContrast() {
    var bg = colorValue('bg');
    form.querySelectorAll('[data-contrast-for]').forEach(function (out) {
      var key = out.getAttribute('data-contrast-for').replace('color_', '');
      showContrast(out, contrast(colorValue(key), bg), 4.5);
    });
    // Pro Textstil: grosse Schrift (ab 24 px, oder ab 18.7 px fett) braucht nur 3 : 1
    form.querySelectorAll('[data-style]').forEach(function (fieldset) {
      var out = fieldset.querySelector('[data-style-contrast]');
      var color = colorValue(fieldset.querySelector('[data-prop="color"]').value);
      var px = sizePx(fieldset.querySelector('[data-size-field]'));
      var bold = Number(fieldset.querySelector('[data-prop="weight"]').value) >= 700;
      var large = px >= 24 || (px >= 18.7 && bold);
      showContrast(out, contrast(color, bg), large ? 3 : 4.5);
    });
  }

  /* Vorschau eines Stils mit den eingestellten Werten (Grösse Desktop) */
  function updatePreview(fieldset) {
    var preview = fieldset.querySelector('[data-style-preview]');
    var prop = function (name) { return fieldset.querySelector('[data-prop="' + name + '"]').value; };
    preview.style.fontFamily = fonts[prop('font')] || '';
    // Grösse als Variable: zugeklappt zeigt admin.css höchstens 40 px, aufgeklappt die echte Grösse
    preview.style.setProperty('--preview-size', sizePx(fieldset.querySelector('[data-size-field]')) + 'px');
    preview.style.fontWeight = prop('weight');
    preview.style.lineHeight = prop('line_height') + '%';
    preview.style.letterSpacing = Number(prop('letter_spacing')) / 100 + 'em';
    preview.style.color = colorValue(prop('color'));

    // Kurzangabe neben der Vorschau: Schrift · Grösse · Schnitt
    var meta = fieldset.querySelector('[data-style-meta]');
    var font = fieldset.querySelector('[data-prop="font"]');
    var size = fieldset.querySelector('[data-size-field] input');
    if (meta) meta.textContent = (font.selectedOptions[0] ? font.selectedOptions[0].textContent.replace(/\s*\(.*\)/, '') : '') + ' · ' + size.value + ' pt · ' + prop('weight');

    var nameField = fieldset.querySelector('[data-style-name]');
    if (nameField) preview.textContent = nameField.value || 'Neuer Stil';
  }

  function updateAll() {
    form.querySelectorAll('[data-size-field]').forEach(updatePx);
    form.querySelectorAll('[data-style]').forEach(updatePreview);
    var customCount = list.querySelectorAll('[data-style-name]').length;
    addButton.hidden = customCount >= MAX_CUSTOM;
    updateContrast();
  }

  /* Textstile auf- und zuklappen (zu: nur Name, Vorschau und Kontrast) */
  function setOpen(fieldset, open) {
    fieldset.classList.toggle('is-open', open);
    fieldset.querySelector('[data-style-toggle]').setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  list.addEventListener('click', function (e) {
    var toggle = e.target.closest('[data-style-toggle]');
    if (toggle) setOpen(toggle.closest('[data-style]'), !toggle.closest('[data-style]').classList.contains('is-open'));
  });
  // Fehlt beim Speichern ein Wert in einem zugeklappten Stil: aufklappen, damit man ihn sieht
  form.addEventListener('invalid', function (e) {
    var fieldset = e.target.closest('[data-style]');
    if (fieldset) setOpen(fieldset, true);
  }, true);

  /* Neuer Stil: Vorlage kopieren, Platzhalter __i__ durch eine eindeutige Nummer ersetzen */
  var counter = 0;
  addButton.addEventListener('click', function () {
    counter++;
    var html = template.innerHTML.replace(/__i__/g, 'new' + counter);
    list.insertAdjacentHTML('beforeend', html);
    var added = list.lastElementChild;
    setOpen(added, true); // neuer Stil gleich offen zum Einstellen
    added.querySelector('[data-style-name]').select();
    updateAll();
  });

  /* Zusätzliche Farben hinzufügen und löschen (endgültig beim Speichern) */
  var extraList = form.querySelector('[data-color-list]');
  var extraTemplate = form.querySelector('[data-extra-template]');
  var extraCounter = 0;
  // Neue Zeile aus der Vorlage; after = Zeile, nach der sie eingefügt wird (sonst ans Ende)
  function addExtraRow(after) {
    if (extraList.querySelectorAll('[data-extra-row]').length >= 20) return null;
    extraCounter++;
    var tmp = document.createElement('div');
    tmp.innerHTML = extraTemplate.innerHTML.replace(/__i__/g, 'n' + extraCounter);
    var row = tmp.firstElementChild;
    if (after) after.insertAdjacentElement('afterend', row); else extraList.appendChild(row);
    return row;
  }
  form.querySelector('[data-extra-add]').addEventListener('click', function () {
    var row = addExtraRow(null);
    if (!row) return;
    row.querySelector('input[name$="[name]"]').focus();
    updateAll();
    markDirty();
  });
  /* Farbe duplizieren: Kopie als eigene Farbe direkt darunter (Name mit «Kopie») */
  form.addEventListener('click', function (e) {
    var button = e.target.closest('[data-color-duplicate]');
    if (!button) return;
    var src = button.closest('[data-color-row]');
    var val = function (sel) { var i = src.querySelector(sel); return i ? i.value : ''; };
    var row = addExtraRow(src);
    if (!row) { CMS.toast('Höchstens 20 eigene Farben', 'error'); return; }
    var hex = val('input[data-color]');
    row.querySelector('input[name$="[name]"]').value = (val('input[name^="color_names"], input[name$="[name]"]') || 'Farbe') + ' Kopie';
    row.querySelector('input[name$="[hex]"]').value = hex;
    row.querySelector('input[type=color]').value = hex;
    row.querySelector('input[name$="[role]"]').value = val('input[name$="[role]"]');
    row.querySelector('input[name$="[usage]"]').value = val('input[name$="[usage]"]');
    row.querySelector('input[name$="[name]"]').select();
    updateAll();
    markDirty();
  });
  form.addEventListener('click', function (e) {
    var button = e.target.closest('[data-color-remove]');
    if (!button) return;
    var row = button.closest('[data-color-row]');
    // Name: erstes Textfeld der Zeile (feste Farben: color_names[…], eigene: color_extra[…][name])
    var nameInput = row.querySelector('input[name^="color_names"], input[name$="[name]"]');
    var name = (nameInput && nameInput.value) || 'diese Farbe';
    var msg = row.hasAttribute('data-extra-row')
      ? '«' + name + '» löschen? (endgültig beim Speichern; Texte in dieser Farbe werden wieder normal)'
      : '«' + name + '» löschen? (beim Speichern; die Website nimmt an diesen Stellen eine Ersatzfarbe, z. B. Linie → Text)';
    // Rückfrage unter der ganzen Zeile (nicht in der schmalen letzten Spalte)
    CMS.confirmInline(row.lastElementChild, msg, function () {
      row.remove();
      updateAll();
      markDirty();
    });
  });

  /* Reihenfolge der Farben: am Griff ziehen (gespeichert wird die Reihenfolge im Formular) */
  var dragged = null;
  extraList.addEventListener('mousedown', function (e) {
    var row = e.target.closest('[data-color-row]');
    if (row) row.draggable = !!e.target.closest('.handle');
  });
  extraList.addEventListener('dragstart', function (e) {
    dragged = e.target.closest('[data-color-row]');
    if (!dragged) return;
    dragged.classList.add('is-dragging');
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', '');
  });
  extraList.addEventListener('dragover', function (e) {
    var over = e.target.closest('[data-color-row]');
    if (!dragged || !over || over === dragged) return;
    e.preventDefault();
    var box = over.getBoundingClientRect();
    over.parentNode.insertBefore(dragged, e.clientY < box.top + box.height / 2 ? over : over.nextSibling);
  });
  extraList.addEventListener('dragend', function () {
    if (!dragged) return;
    dragged.classList.remove('is-dragging');
    dragged.draggable = false;
    dragged = null;
    markDirty();
  });

  /* Eigenen Stil löschen (erst beim Speichern endgültig) */
  list.addEventListener('click', function (e) {
    var button = e.target.closest('[data-style-remove]');
    if (!button) return;
    var fieldset = button.closest('[data-style]');
    var name = fieldset.querySelector('[data-style-name]').value;
    CMS.confirmInline(button, 'Stil «' + name + '» löschen? (endgültig beim Speichern)', function () {
      fieldset.remove();
      updateAll();
      markDirty();
    });
  });

  form.addEventListener('input', updateAll);
  form.addEventListener('change', updateAll);
  updateAll();

  /* Ungespeicherte Änderungen */
  var dirty = false;
  var saveButtons = document.querySelectorAll('[data-save]');
  function markDirty() {
    dirty = true;
    saveButtons.forEach(function (b) { b.classList.add('is-dirty'); });
  }
  form.addEventListener('input', markDirty);
  form.addEventListener('change', markDirty);
  addButton.addEventListener('click', markDirty);
  form.addEventListener('submit', function () { dirty = false; });

  document.addEventListener('keydown', function (e) {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 's') {
      e.preventDefault();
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
