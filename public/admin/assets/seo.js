/*
 * Editor: Google-Vorschau und Zeichenzähler für Titel und Beschreibung.
 * Leere Felder zeigen, was automatisch verwendet wird (Seitentitel bzw. Einleitung).
 */
(function () {
  'use strict';
  var serp = document.querySelector('[data-serp]');
  if (!serp) return;
  var titleInput = document.querySelector('[data-seo-title]');
  var descInput = document.querySelector('[data-seo-desc]');

  /* Text kürzen wie Google, mit «…» am Ende */
  function cut(text, max) {
    return text.length > max ? text.slice(0, max - 1).trim() + ' …' : text;
  }

  function update() {
    var title = titleInput.value.trim() || serp.getAttribute('data-default-title');
    var desc = descInput.value.trim() || serp.getAttribute('data-default-desc') || 'Keine Beschreibung. Google wählt dann selbst einen Text von der Seite.';
    serp.querySelector('[data-serp-title]').textContent = cut(title, 60);
    serp.querySelector('[data-serp-desc]').textContent = cut(desc, 155);

    document.querySelectorAll('[data-count-for]').forEach(function (out) {
      var field = document.getElementById(out.getAttribute('data-count-for'));
      var max = Number(out.getAttribute('data-max'));
      var length = field.value.trim().length;
      out.textContent = length ? length + ' / ' + max : '';
      out.classList.toggle('is-over', length > max);
    });
  }

  titleInput.addEventListener('input', update);
  descInput.addEventListener('input', update);
  update();
})();
