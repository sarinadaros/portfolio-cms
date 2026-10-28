/* Brand Guidelines: Umrechnung der Grössen in pt anzeigen (1 rem = 16 px, 1 px = 0.75 pt) */
(function () {
  'use strict';
  document.querySelectorAll('[data-size-field]').forEach(function (wrap) {
    var num = wrap.querySelector('input');
    var unit = wrap.querySelector('select');
    var out = wrap.querySelector('[data-pt]');
    function update() {
      var px = Number(num.value) * (unit.value === 'rem' ? 16 : 1);
      out.textContent = num.value === '' ? '' : '= ' + (Math.round(px * 0.75 * 10) / 10) + ' pt';
    }
    num.addEventListener('input', update);
    unit.addEventListener('change', update);
    update();
  });
})();
