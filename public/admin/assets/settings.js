/* Einstellungen und Brand Guidelines: Farbwähler, Bildauswahl, weitere Links */
(function () {
  'use strict';
  var CMS = window.CMS;
  var form = document.querySelector('[data-settings]');
  if (!form) return;

  /* Farben: Farbfeld und Hex-Text synchron halten */
  form.querySelectorAll('[data-color-for]').forEach(function (picker) {
    var text = form.querySelector('[data-color="' + picker.getAttribute('data-color-for') + '"]');
    picker.addEventListener('input', function () { text.value = picker.value; });
    text.addEventListener('input', function () {
      if (/^#[0-9a-f]{6}$/i.test(text.value)) picker.value = text.value;
    });
  });

  /* Bild/Schrift aus der Mediathek wählen */
  form.querySelectorAll('[data-media-pick]').forEach(function (wrap) {
    var input = wrap.querySelector('input[type=hidden]');
    var pv = wrap.querySelector('[data-preview]');
    var clear = wrap.querySelector('[data-clear]');
    wrap.querySelector('[data-pick]').addEventListener('click', function () {
      CMS.pickMedia({ kind: wrap.getAttribute('data-kind') }).then(function (items) {
        if (!items || !items[0]) return;
        var m = items[0];
        input.value = m.id;
        pv.innerHTML = '';
        if (m.thumb) pv.appendChild(CMS.el('img', { src: m.thumb, alt: '' })); else pv.textContent = m.name;
        clear.hidden = false;
      });
    });
    clear.addEventListener('click', function () {
      input.value = 0;
      pv.textContent = '–';
      clear.hidden = true;
    });
  });

  /* Weitere Footer-Links */
  var socials = form.querySelector('[data-socials]');
  var add = form.querySelector('[data-social-add]');
  if (socials && add) {
    add.addEventListener('click', function () {
      var i = socials.children.length;
      if (i >= 8) { add.hidden = true; return; }
      socials.appendChild(CMS.el('div', { class: 'social-row' }, [
        CMS.el('input', { type: 'text', name: 'socials[' + i + '][label]', placeholder: 'Name, z. B. Instagram', 'aria-label': 'Name des Links' }),
        CMS.el('input', { type: 'text', name: 'socials[' + i + '][url]', placeholder: 'https://…', 'aria-label': 'Adresse des Links' })
      ]));
    });
  }
})();
