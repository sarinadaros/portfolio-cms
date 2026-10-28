/*
 * Header: Menüpunkte hinzufügen, sortieren (↑ ↓), entfernen,
 * Adressfeld nur bei «Externer Link» zeigen, Warnung bei ungespeicherten Änderungen.
 */
(function () {
  'use strict';
  var form = document.querySelector('[data-menu-form]');
  if (!form) return;
  var list = form.querySelector('[data-menu-list]');
  var template = form.querySelector('[data-menu-template]');
  var addButton = form.querySelector('[data-menu-add]');
  var empty = form.querySelector('[data-menu-empty]');
  var MAX = 20;

  /* Adresse und «neuer Tab» nur bei externen Links */
  function updateRow(row) {
    var isUrl = row.querySelector('[data-menu-target]').value === 'url';
    row.querySelectorAll('[data-menu-url]').forEach(function (el) { el.hidden = !isUrl; });
  }

  function updateList() {
    var count = list.children.length;
    empty.hidden = count > 0;
    addButton.hidden = count >= MAX;
    list.querySelectorAll('[data-menu-item]').forEach(updateRow);
  }

  /* Neuer Menüpunkt: Vorlage kopieren, Platzhalter __i__ durch eine eindeutige Nummer ersetzen */
  var counter = 0;
  addButton.addEventListener('click', function () {
    counter++;
    list.insertAdjacentHTML('beforeend', template.innerHTML.replace(/__i__/g, 'new' + counter));
    list.lastElementChild.querySelector('select').focus();
    markDirty();
    updateList();
  });

  /* ↑ ↓ ✕ */
  list.addEventListener('click', function (e) {
    var button = e.target.closest('button');
    if (!button) return;
    var row = button.closest('[data-menu-item]');
    if (button.hasAttribute('data-menu-up') && row.previousElementSibling) {
      list.insertBefore(row, row.previousElementSibling);
    } else if (button.hasAttribute('data-menu-down') && row.nextElementSibling) {
      list.insertBefore(row.nextElementSibling, row);
    } else if (button.hasAttribute('data-menu-remove')) {
      row.remove();
    } else {
      return;
    }
    button.focus();
    markDirty();
    updateList();
  });

  form.addEventListener('change', updateList);

  /* Ungespeicherte Änderungen: Punkt am Speichern-Button und Warnung beim Verlassen */
  var dirty = false;
  function markDirty() {
    dirty = true;
    document.querySelectorAll('[data-save]').forEach(function (b) { b.classList.add('is-dirty'); });
  }
  form.addEventListener('input', markDirty);
  form.addEventListener('change', markDirty);
  form.addEventListener('submit', function (e) {
    // Vorschau speichert nicht, die Änderungen bleiben ungespeichert
    if (e.submitter && e.submitter.hasAttribute('data-preview')) return;
    dirty = false;
  });
  window.addEventListener('beforeunload', function (e) {
    if (dirty) {
      e.preventDefault();
      e.returnValue = '';
    }
  });

  updateList();
})();
