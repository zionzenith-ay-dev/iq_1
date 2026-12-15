/**
 * IQSkool — display currency, on every page. Every price marked data-money="<kobo>" (money_html() / t_money()) is
 * shown in the currency chosen in a currency menu (templates/partials/currency-picker.php: pricing, cart and every
 * public footer), converted at the rates on <body data-currency-rates> (naira per unit, config/currency.php).
 * Naira is the real price; other currencies are approximate and marked "≈". Prices marked data-money-keep (checkout)
 * keep the naira and add "(≈ $12)" after it. The choice is remembered in this browser (localStorage), so it follows
 * the visitor from page to page. Without JavaScript every price stays in naira and the menus stay hidden. PL-064 · PL-066
 */
(function () {
  'use strict';
  if (!window.Intl) { return; }
  var KEY = 'iqs-currency';
  var rates = {};
  try { rates = JSON.parse(document.body.getAttribute('data-currency-rates') || '{}'); } catch (e) { rates = {}; }
  if (!rates.NGN) { return; }
  var pickers = document.querySelectorAll('[data-currency]');

  function format(code, kobo) {
    var r = rates[code];
    var value = kobo / 100 / r[0];
    return new Intl.NumberFormat(r[1], { style: 'currency', currency: code, maximumFractionDigits: value >= 100 ? 0 : 2 }).format(value);
  }

  function show(code, remember) {
    if (!rates[code]) { code = 'NGN'; }
    document.querySelectorAll('[data-money]').forEach(function (el) {
      if (!el.hasAttribute('data-ngn')) { el.setAttribute('data-ngn', el.textContent); }
      var ngn = el.getAttribute('data-ngn');
      var kobo = Number(el.getAttribute('data-money'));
      if (el.hasAttribute('data-money-keep')) {
        el.textContent = ngn;
        if (code !== 'NGN') {
          var approx = document.createElement('span');
          approx.className = 'money-approx';
          approx.textContent = ' (≈ ' + format(code, kobo) + ')';
          el.appendChild(approx);
        }
        return;
      }
      if (code === 'NGN') { el.textContent = ngn; el.removeAttribute('title'); return; }
      el.textContent = '≈ ' + format(code, kobo);
      el.setAttribute('title', ngn);
    });
    pickers.forEach(function (p) {
      p.querySelector('[data-currency-select]').value = code;
      var note = p.querySelector('[data-currency-note]');
      if (note) { note.hidden = code === 'NGN'; }
    });
    document.documentElement.setAttribute('data-currency', code);
    if (remember) {
      try { localStorage.setItem(KEY, code); } catch (e) { /* private mode: not remembered */ }
    }
  }

  var saved = 'NGN';
  try { saved = localStorage.getItem(KEY) || 'NGN'; } catch (e) { saved = 'NGN'; }
  pickers.forEach(function (p) {
    p.hidden = false;
    p.querySelector('[data-currency-select]').addEventListener('change', function (ev) { show(ev.target.value, true); });
  });
  show(saved, false);
}());
