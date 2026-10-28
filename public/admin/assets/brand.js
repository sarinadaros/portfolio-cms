/*
 * Brand Guidelines:
 *  - Umrechnung der Grössen von pt in px (1 pt = 1.333 px)
 *  - Live-Vorschau jedes Textstils
 *  - eigene Stile hinzufügen und löschen
 *  - Speichern: Punkt am Button bei ungespeicherten Änderungen, Cmd+S, Warnung beim Verlassen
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
    var field = form.querySelector('[name="color_' + name + '"]');
    return field ? field.value : '';
  }

  /* Vorschau eines Stils mit den eingestellten Werten (Grösse Desktop) */
  function updatePreview(fieldset) {
    var preview = fieldset.querySelector('[data-style-preview]');
    var prop = function (name) { return fieldset.querySelector('[data-prop="' + name + '"]').value; };
    preview.style.fontFamily = fonts[prop('font')] || '';
    preview.style.fontSize = sizePx(fieldset.querySelector('[data-size-field]')) + 'px';
    preview.style.fontWeight = prop('weight');
    preview.style.lineHeight = prop('line_height') + '%';
    preview.style.letterSpacing = Number(prop('letter_spacing')) / 100 + 'em';
    preview.style.color = colorValue(prop('color'));
    preview.style.background = colorValue('bg');

    var nameField = fieldset.querySelector('[data-style-name]');
    if (nameField) preview.textContent = nameField.value || 'Neuer Stil';
  }

  function updateAll() {
    form.querySelectorAll('[data-size-field]').forEach(updatePx);
    form.querySelectorAll('[data-style]').forEach(updatePreview);
    var customCount = list.querySelectorAll('[data-style-name]').length;
    addButton.hidden = customCount >= MAX_CUSTOM;
  }

  /* Neuer Stil: Vorlage kopieren, Platzhalter __i__ durch eine eindeutige Nummer ersetzen */
  var counter = 0;
  addButton.addEventListener('click', function () {
    counter++;
    var html = template.innerHTML.replace(/__i__/g, 'new' + counter);
    list.insertAdjacentHTML('beforeend', html);
    var added = list.lastElementChild;
    added.querySelector('[data-style-name]').select();
    updateAll();
  });

  /* Eigenen Stil löschen (erst beim Speichern endgültig) */
  list.addEventListener('click', function (e) {
    var button = e.target.closest('[data-style-remove]');
    if (!button) return;
    var fieldset = button.closest('[data-style]');
    var name = fieldset.querySelector('[data-style-name]').value;
    if (confirm('Stil «' + name + '» löschen? Er wird beim Speichern entfernt.')) {
      fieldset.remove();
      updateAll();
    }
  });

  form.addEventListener('input', updateAll);
  form.addEventListener('change', updateAll);
  updateAll();

  /* Ungespeicherte Änderungen */
  var dirty = false;
  var saveButtons = document.querySelectorAll('[data-save], .sticky-save .btn--primary');
  function markDirty() {
    dirty = true;
    saveButtons.forEach(function (b) { b.classList.add('is-dirty'); });
  }
  form.addEventListener('input', markDirty);
  form.addEventListener('change', markDirty);
  list.addEventListener('click', function (e) {
    if (e.target.closest('[data-style-remove]')) markDirty();
  });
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
