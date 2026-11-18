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

  document.querySelectorAll('form[data-autosubmit] select').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
    var btn = s.form.querySelector('button[type="submit"]');
    if (btn) { btn.classList.add('visually-hidden'); }
  });

  document.querySelectorAll('.topbar__menu').forEach(function (m) {
    document.addEventListener('click', function (e) { if (m.open && !m.contains(e.target)) { m.open = false; } });
  });
})();
