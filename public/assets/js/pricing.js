/*
 * IQSkool — pricing page helpers (/pricing, PL-069). The page works without JavaScript; this only makes it quicker:
 *  - "Who is it for?" chips marked data-pick-group open that tab in the group card (Family, Teacher Pro, …) as the
 *    link scrolls to the plans
 *  - add-on order forms (templates/partials/offer-form.php): the price follows the chosen item and access period,
 *    then currency.js converts it if another currency is chosen
 * Loaded with defer on /pricing only.
 */
(function () {
  'use strict';
  document.querySelectorAll('[data-pick-group]').forEach(function (a) {
    a.addEventListener('click', function () {
      var radio = document.getElementById('group-' + a.getAttribute('data-pick-group'));
      if (radio) { radio.checked = true; }
    });
  });

  var naira = window.Intl ? new Intl.NumberFormat('en-NG', { maximumFractionDigits: 0 }) : null;
  document.querySelectorAll('form[data-offer]').forEach(function (form) {
    var select = form.querySelector('[data-offer-item]');
    var out = form.querySelector('[data-offer-price] [data-money]');
    if (!select || !out) { return; }
    function update() {
      var opt = select.options[select.selectedIndex];
      var prices = {};
      try { prices = JSON.parse(opt.getAttribute('data-prices') || '{}'); } catch (e) { prices = {}; }
      var term = form.querySelector('[data-offer-term]:checked');
      var kobo = prices[term ? term.value : '3'];
      if (typeof kobo !== 'number') { return; }
      out.setAttribute('data-money', String(kobo));
      out.removeAttribute('data-ngn');
      out.textContent = '₦' + (naira ? naira.format(kobo / 100) : String(kobo / 100));
      document.dispatchEvent(new CustomEvent('iqs:money-changed'));
    }
    form.addEventListener('change', update);
    update();
  });
}());
