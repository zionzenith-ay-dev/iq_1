/**
 * IQSkool — currency menu on /pricing and /cart (templates/partials/currency-picker.php).
 * Every price marked data-money="<kobo>" is shown in the chosen currency, converted at the rates in the menu's
 * data-rates (naira per unit, config/currency.php). Naira is the real price; other currencies are approximate and
 * marked "≈". The choice is remembered in this browser only. Without JavaScript the menu stays hidden.
 */
(function () {
  'use strict';
  var pickers = document.querySelectorAll('[data-currency]');
  if (!pickers.length || !window.Intl) { return; }
  var KEY = 'iqs-currency';
  var rates = JSON.parse(pickers[0].querySelector('[data-currency-select]').getAttribute('data-rates') || '{}');

  function show(code) {
    var r = rates[code] || rates.NGN;
    document.querySelectorAll('[data-money]').forEach(function (el) {
      if (!el.hasAttribute('data-ngn')) { el.setAttribute('data-ngn', el.textContent); }
      if (code === 'NGN' || !rates[code]) { el.textContent = el.getAttribute('data-ngn'); el.removeAttribute('title'); return; }
      var value = Number(el.getAttribute('data-money')) / 100 / r[0];
      var text = new Intl.NumberFormat(r[1], { style: 'currency', currency: code, maximumFractionDigits: value >= 100 ? 0 : 2 }).format(value);
      el.textContent = '≈ ' + text;
      el.setAttribute('title', el.getAttribute('data-ngn'));
    });
    pickers.forEach(function (p) {
      p.querySelector('[data-currency-select]').value = code;
      var note = p.querySelector('[data-currency-note]');
      if (note) { note.hidden = code === 'NGN'; }
    });
    try { localStorage.setItem(KEY, code); } catch (e) { /* private mode: not remembered */ }
  }

  var saved = 'NGN';
  try { saved = localStorage.getItem(KEY) || 'NGN'; } catch (e) { saved = 'NGN'; }
  pickers.forEach(function (p) {
    p.hidden = false;
    p.querySelector('[data-currency-select]').addEventListener('change', function (ev) { show(ev.target.value); });
  });
  if (saved !== 'NGN' && rates[saved]) { show(saved); }
})();
