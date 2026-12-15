/**
 * IQSkool — display currency, on every page. Every price marked data-money="<kobo>" (money_html() / t_money()) is
 * shown in the currency chosen in a currency menu (templates/partials/currency-picker.php: top of pricing, the cart, every
 * public footer; and the $ chips in the social bar), converted at the rates on <body data-currency-rates> (naira per unit, config/currency.php).
 * Naira is the real price; other currencies are approximate and marked "≈". Prices marked data-money-keep (checkout)
 * keep the naira and add "(≈ $12)" after it. The choice is remembered in this browser (localStorage), so it follows
 * the visitor from page to page. Without JavaScript every price stays in naira and the menus stay hidden. PL-064 · PL-066 · PL-069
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
    document.querySelectorAll('[data-currency-choice]').forEach(function (b) {
      b.setAttribute('aria-pressed', b.getAttribute('data-currency-choice') === code ? 'true' : 'false');
    });
    document.querySelectorAll('[data-currency-code]').forEach(function (el) { el.textContent = code === 'NGN' ? '' : code; });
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
  // The $ button in the social bar: a row of currency chips that pops out sideways (PL-069)
  document.querySelectorAll('[data-currency-pop]').forEach(function (pop) {
    pop.hidden = false;
    pop.querySelectorAll('[data-currency-choice]').forEach(function (b) {
      b.addEventListener('click', function () {
        show(b.getAttribute('data-currency-choice'), true);
        pop.open = false;
        pop.querySelector('summary').focus();
      });
    });
    pop.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && pop.open) { pop.open = false; pop.querySelector('summary').focus(); }
    });
    document.addEventListener('click', function (ev) { if (pop.open && !pop.contains(ev.target)) { pop.open = false; } });
  });
  // A page script changed a price (the pricing pop-ups, PL-069): convert it again in the chosen currency.
  document.addEventListener('iqs:money-changed', function () {
    show(document.documentElement.getAttribute('data-currency') || 'NGN', false);
  });
  show(saved, false);
}());
