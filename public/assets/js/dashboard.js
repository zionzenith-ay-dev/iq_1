/*
 * IQSkool — dashboard enhancements (everything works without JavaScript):
 *  - opens the sidebar on desktop, closes the phone menu with Escape or a tap outside
 *  - remembers collapsed sidebar groups (localStorage, per browser only)
 *  - auto-submits the role switcher
 */
(function () {
  'use strict';
  var nav = document.querySelector('[data-dash-nav]');
  var desktop = window.matchMedia('(min-width: 1024px)');
  function sync() { if (nav) { nav.open = desktop.matches; } }
  sync();
  if (desktop.addEventListener) { desktop.addEventListener('change', sync); }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && nav && nav.open && !desktop.matches) { nav.open = false; nav.querySelector('summary').focus(); }
  });
  document.addEventListener('click', function (e) {
    if (nav && nav.open && !desktop.matches && !e.target.closest('.sidebar') && !e.target.closest('.dash__nav-button')) { nav.open = false; }
  });

  var store = { get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
                set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) { /* storage blocked */ } } };
  document.querySelectorAll('.sidebar__group[data-group]').forEach(function (g) {
    var key = 'iqs.nav.' + g.getAttribute('data-group');
    if (store.get(key) === 'closed' && !g.querySelector('[aria-current]')) { g.open = false; }
    g.addEventListener('toggle', function () { store.set(key, g.open ? 'open' : 'closed'); });
  });

  // Read aloud (Little Explorers and Junior Builders): the browser's own speech engine, nothing leaves the device.
  if ('speechSynthesis' in window) {
    document.querySelectorAll('[data-read-aloud]').forEach(function (btn) {
      var target = document.querySelector(btn.getAttribute('data-read-aloud'));
      if (!target) { return; }
      btn.hidden = false;
      btn.addEventListener('click', function () {
        if (window.speechSynthesis.speaking) { window.speechSynthesis.cancel(); return; }
        var u = new SpeechSynthesisUtterance(target.innerText);
        u.lang = document.documentElement.lang || 'en';
        u.rate = 0.9;
        window.speechSynthesis.speak(u);
      });
    });
  }

  document.querySelectorAll('form[data-autosubmit] select').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
    var btn = s.form.querySelector('button[type="submit"]');
    if (btn) { btn.classList.add('visually-hidden'); }
  });

  document.querySelectorAll('.topbar__menu').forEach(function (m) {
    document.addEventListener('click', function (e) { if (m.open && !m.contains(e.target)) { m.open = false; } });
  });
})();

/* Print buttons and copy-to-clipboard for share links (both optional enhancements). */
(function () {
  'use strict';
  document.querySelectorAll('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var src = b.parentNode.querySelector('[data-copy-source]');
      if (!src || !navigator.clipboard) { return; }
      navigator.clipboard.writeText(src.textContent.trim()).then(function () { b.textContent = b.getAttribute('data-copied-label') || 'Copied'; });
    });
  });
})();

/* CBT simulator: a countdown to the server deadline, a confirm before submitting, and an automatic submit at zero.
   The server keeps the real clock; without JavaScript the page still works and the time shown is the time at load. */
(function () {
  'use strict';
  document.querySelectorAll('[data-confirm]').forEach(function (b) {
    b.addEventListener('click', function (e) { if (!window.confirm(b.getAttribute('data-confirm'))) { e.preventDefault(); } });
  });
  var clock = document.querySelector('[data-countdown]');
  if (!clock) { return; }
  var left = parseInt(clock.getAttribute('data-countdown'), 10) || 0;
  var end = Date.now() + left * 1000;
  var form = clock.closest('section') ? clock.closest('section').querySelector('form') : null;
  var tick = function () {
    var s = Math.max(0, Math.round((end - Date.now()) / 1000));
    clock.textContent = Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2);
    if (s <= 60) { clock.classList.add('is-low'); }
    if (s === 0 && form) {
      var flag = document.createElement('input');
      flag.type = 'hidden'; flag.name = 'submit'; flag.value = '1';
      form.appendChild(flag);
      form.submit();
      return;
    }
    window.setTimeout(tick, 1000);
  };
  tick();
})();
