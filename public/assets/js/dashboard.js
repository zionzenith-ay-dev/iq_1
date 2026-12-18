/*
 * IQSkool — dashboard enhancements (everything works without JavaScript):
 *  - opens the sidebar on desktop, closes the phone menu with Escape or a tap outside
 *  - remembers collapsed sidebar groups (localStorage, per browser only)
 *  - auto-submits the role switcher
 */
/* Copy for scripts: IQS.t(key, fallback) reads the strings the page put in <meta name="iqs-i18n"> (lang/en/common.php js). */
window.IQS = window.IQS || {};
(function () {
  'use strict';
  var meta = document.querySelector('meta[name="iqs-i18n"]');
  var strings = {};
  try { strings = meta ? JSON.parse(meta.getAttribute('content')) : {}; } catch (e) { strings = {}; }
  window.IQS.t = function (key, fallback) { return Object.prototype.hasOwnProperty.call(strings, key) ? strings[key] : fallback; };
})();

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

/* Confirm before destructive or final actions (data-confirm="question"). */
(function () {
  'use strict';
  document.querySelectorAll('[data-confirm]').forEach(function (b) {
    b.addEventListener('click', function (e) { if (!window.confirm(b.getAttribute('data-confirm'))) { e.preventDefault(); } });
  });
})();

/*
 * Right sidebar (PL-080): starts closed on small screens (it sits after the page there); on wide screens it remembers
 * whether you closed it (localStorage, this browser only). Works without this: it is a <details>.
 */
(function () {
  'use strict';
  var rail = document.querySelector('[data-dash-rail]');
  if (!rail) { return; }
  var key = 'iqs-rail-closed';
  var wide = window.matchMedia && window.matchMedia('(min-width: 1280px)').matches;
  var closed = false;
  try { closed = window.localStorage.getItem(key) === '1'; } catch (e) { closed = false; }
  if (!wide || closed) { rail.removeAttribute('open'); }
  rail.addEventListener('toggle', function () {
    if (!window.matchMedia('(min-width: 1280px)').matches) { return; }
    try { window.localStorage.setItem(key, rail.open ? '0' : '1'); } catch (e) { /* private mode */ }
  });
})();

/* Share menu (PL-082): the phone's share sheet when there is one, and Copy link. */
(function () {
  'use strict';
  document.querySelectorAll('[data-share]').forEach(function (b) {
    if (!navigator.share) { return; }
    b.hidden = false;
    b.addEventListener('click', function () {
      navigator.share({ title: b.getAttribute('data-share-title') || document.title, url: b.getAttribute('data-share-url') || location.href }).catch(function () {});
    });
  });
})();

/* PL-084: sidebar dropdowns — the chevron beside an area opens or closes its pages, on any page. */
(function () {
  'use strict';
  document.querySelectorAll('[data-sub-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var list = document.getElementById(btn.getAttribute('aria-controls'));
      if (!list) { return; }
      var open = btn.getAttribute('aria-expanded') !== 'true';
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      list.hidden = !open;
      var li = btn.closest('li');
      if (li) { li.classList.toggle('is-open', open); }
    });
  });
})();
