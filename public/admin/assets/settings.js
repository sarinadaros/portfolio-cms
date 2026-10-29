/* Einstellungen und Corporate Design Manual: Farbwähler und Bildauswahl */
(function () {
  'use strict';
  var CMS = window.CMS;
  var form = document.querySelector('[data-settings]');
  if (!form) return;

  /* Farben: Farbfeld und Hex-Text synchron halten (auch bei neu hinzugefügten Farben) */
  form.addEventListener('input', function (e) {
    var wrap = e.target.closest('.color-field');
    if (!wrap) return;
    var picker = wrap.querySelector('input[type=color]');
    var text = wrap.querySelector('input[type=text]');
    if (e.target === picker) text.value = picker.value;
    else if (e.target === text && /^#[0-9a-f]{6}$/i.test(text.value)) picker.value = text.value;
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

})();
