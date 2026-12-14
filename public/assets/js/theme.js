/**
 * IQSkool — light/dark theme switch (templates/partials/theme-toggle.php).
 * With no saved choice the site follows the device (prefers-color-scheme). A click flips <html data-theme>, saves the
 * choice for a year in the iq_theme cookie (read server-side by theme_attr(), so pages never flash the wrong theme)
 * and updates every switch on the page. The cookie only stores "light" or "dark".
 */
(function () {
  'use strict';
  var root = document.documentElement;
  var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
  var buttons = Array.prototype.slice.call(document.querySelectorAll('[data-theme-toggle]'));
  if (!buttons.length) { return; }

  function current() {
    var chosen = root.getAttribute('data-theme');
    if (chosen === 'light' || chosen === 'dark') { return chosen; }
    return media && media.matches ? 'dark' : 'light';
  }

  function sync() {
    var dark = current() === 'dark';
    buttons.forEach(function (btn) {
      var label = dark ? btn.getAttribute('data-label-light') : btn.getAttribute('data-label-dark');
      btn.setAttribute('aria-pressed', dark ? 'true' : 'false');
      btn.setAttribute('aria-label', label);
      btn.setAttribute('title', label);
    });
  }

  function choose(theme) {
    root.classList.add('theme-switching');
    root.setAttribute('data-theme', theme);
    document.cookie = 'iq_theme=' + theme + '; Max-Age=31536000; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
    sync();
    window.setTimeout(function () { root.classList.remove('theme-switching'); }, 350);
  }

  buttons.forEach(function (btn) {
    btn.hidden = false;
    btn.addEventListener('click', function () { choose(current() === 'dark' ? 'light' : 'dark'); });
  });
  if (media && media.addEventListener) { media.addEventListener('change', sync); }
  sync();
})();
