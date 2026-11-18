/*
 * IQSkool — small progressive enhancements for public pages (the site works without JavaScript).
 * - Pricing tenure toggle: shows monthly, 6-month or 12-month prices (all rendered server-side).
 */
(function () {
  'use strict';
  document.querySelectorAll('[data-tenure-toggle]').forEach(function (toggle) {
    var buttons = toggle.querySelectorAll('button[data-tenure]');
    buttons.forEach(function (button) {
      button.addEventListener('click', function () {
        var n = button.getAttribute('data-tenure');
        buttons.forEach(function (b) { b.setAttribute('aria-pressed', String(b === button)); });
        document.querySelectorAll('.price-card').forEach(function (card) {
          var options = card.querySelectorAll('.price-card__price[data-tenure]');
          if (!options.length) { return; }
          var match = card.querySelector('.price-card__price[data-tenure="' + n + '"]');
          options.forEach(function (p) { p.hidden = match ? p !== match : p.getAttribute('data-tenure') !== '1'; });
        });
      });
    });
    toggle.hidden = false;
  });
})();
