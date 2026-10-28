/* Einstellungen: Farbwähler, Vorschau, Bildauswahl, weitere Links */
(function () {
  'use strict';
  var CMS = window.CMS;
  var form = document.querySelector('[data-settings]');
  if (!form) return;

  /* Link in der Vorschau führt nirgends hin */
  form.querySelectorAll('[data-pv-link]').forEach(function (a) {
    a.addEventListener('click', function (e) { e.preventDefault(); });
  });

  /* Farben: Farbfeld und Hex-Text synchron halten */
  form.querySelectorAll('[data-color-for]').forEach(function (picker) {
    var text = form.querySelector('[data-color="' + picker.getAttribute('data-color-for') + '"]');
    picker.addEventListener('input', function () { text.value = picker.value; preview(); });
    text.addEventListener('input', function () {
      if (/^#[0-9a-f]{6}$/i.test(text.value)) { picker.value = text.value; preview(); }
    });
  });

  form.querySelectorAll('[data-preset]').forEach(function (b) {
    b.addEventListener('click', function () {
      var p = JSON.parse(b.getAttribute('data-preset'));
      Object.keys(p).forEach(function (k) {
        form.querySelector('[data-color="' + k + '"]').value = p[k];
        form.querySelector('[data-color-for="' + k + '"]').value = p[k];
      });
      preview();
    });
  });

  form.querySelectorAll('[data-range]').forEach(function (r) {
    var out = form.querySelector('[data-out="' + r.getAttribute('data-range') + '"]');
    r.addEventListener('input', function () { out.textContent = r.value; preview(); });
  });

  var stacks = {
    system: 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
    grotesk: '"Helvetica Neue", Helvetica, Arial, sans-serif',
    serif: 'Georgia, "Times New Roman", serif',
    mono: 'ui-monospace, Menlo, monospace',
    custom: 'system-ui, sans-serif'
  };
  form.querySelectorAll('[data-font-select]').forEach(function (s) {
    var box = form.querySelector('[data-font-custom="' + s.getAttribute('data-font-select') + '"]');
    s.addEventListener('change', function () { box.hidden = s.value !== 'custom'; preview(); });
  });

  var box = form.querySelector('[data-preview-box]');
  function val(name) { var f = form.querySelector('[name="' + name + '"]'); return f ? f.value : ''; }
  function preview() {
    if (!box) return;
    box.style.background = val('color_bg');
    box.style.color = val('color_text');
    box.style.borderRadius = Math.max(10, Number(val('radius'))) + 'px';
    box.style.fontFamily = stacks[val('font_body')] || stacks.system;
    box.style.fontSize = val('font_size') + 'px';
    box.querySelector('[data-pv-heading]').style.fontFamily = stacks[val('font_heading')] || stacks.system;
    box.querySelector('[data-pv-heading]').style.fontWeight = val('heading_weight');
    box.querySelector('[data-pv-muted]').style.color = val('color_muted');
    box.querySelector('a').style.color = val('color_accent');
  }
  form.addEventListener('change', preview);
  preview();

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
