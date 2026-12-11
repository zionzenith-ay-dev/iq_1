/*
 * IQSkool — home page enhancements (the page works fully without JavaScript):
 * - Typing headline: cycles the words in data-typing (static first word when motion is reduced).
 * - Featured courses: level filter buttons (all courses stay visible without JavaScript).
 * - Hero numbers count up once when they come into view.
 * - "View all courses" opens the course dialog (the link goes to /techkids/courses without JavaScript or <dialog>),
 *   with plan tabs (arrow keys move between tabs; every panel is shown without JavaScript).
 */
(function () {
  'use strict';
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  var typed = document.querySelector('[data-typing]');
  if (typed) {
    var words = typed.getAttribute('data-typing').split('|').filter(Boolean);
    if (reduce || words.length < 2) {
      typed.classList.add('is-static');
    } else {
      var wi = 0, ci = words[0].length, deleting = true;
      var tick = function () {
        var word = words[wi];
        ci += deleting ? -1 : 1;
        typed.textContent = word.slice(0, ci);
        var delay = deleting ? 45 : 110;
        if (!deleting && ci === word.length) { deleting = true; delay = 1800; }
        else if (deleting && ci === 0) { deleting = false; wi = (wi + 1) % words.length; delay = 350; }
        window.setTimeout(tick, delay);
      };
      window.setTimeout(tick, 2200);
    }
  }

  document.querySelectorAll('[data-course-filter]').forEach(function (bar) {
    var buttons = bar.querySelectorAll('button[data-level]');
    var items = document.querySelectorAll('.course-grid > li[data-level]');
    buttons.forEach(function (button) {
      button.addEventListener('click', function () {
        var level = button.getAttribute('data-level');
        buttons.forEach(function (b) { b.setAttribute('aria-pressed', String(b === button)); });
        items.forEach(function (li) { li.hidden = level !== 'all' && li.getAttribute('data-level') !== level; });
      });
    });
    bar.hidden = false;
  });

  var counters = document.querySelectorAll('[data-count]');
  if (!reduce && counters.length && 'IntersectionObserver' in window) {
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) { return; }
        observer.unobserve(entry.target);
        var el = entry.target, target = parseInt(el.getAttribute('data-count'), 10), final = el.textContent, start = null;
        if (!target) { return; }
        var step = function (ts) {
          if (start === null) { start = ts; }
          var p = Math.min(1, (ts - start) / 1200);
          el.textContent = p < 1 ? Math.round(target * p).toLocaleString('en-GB') : final;
          if (p < 1) { window.requestAnimationFrame(step); }
        };
        window.requestAnimationFrame(step);
      });
    }, { threshold: 0.4 });
    counters.forEach(function (c) { observer.observe(c); });
  }

  document.querySelectorAll('[data-dialog-open]').forEach(function (opener) {
    var dialog = document.getElementById(opener.getAttribute('data-dialog-open'));
    if (!dialog || typeof dialog.showModal !== 'function') { return; }
    opener.addEventListener('click', function (event) { event.preventDefault(); dialog.showModal(); });
    dialog.querySelectorAll('[data-dialog-close]').forEach(function (b) { b.addEventListener('click', function () { dialog.close(); }); });
    dialog.addEventListener('click', function (event) { if (event.target === dialog) { dialog.close(); } });
  });

  document.querySelectorAll('[data-tabs]').forEach(function (box) {
    var list = box.querySelector('[role="tablist"]');
    var tabs = Array.prototype.slice.call(box.querySelectorAll('[role="tab"]'));
    if (!list || !tabs.length) { return; }
    var select = function (tab, focus) {
      tabs.forEach(function (t) {
        var on = t === tab;
        t.setAttribute('aria-selected', String(on));
        t.tabIndex = on ? 0 : -1;
        document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
      });
      if (focus) { tab.focus(); }
    };
    tabs.forEach(function (tab, i) {
      tab.addEventListener('click', function () { select(tab, false); });
      tab.addEventListener('keydown', function (event) {
        var next = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[event.key];
        if (next === undefined) { return; }
        event.preventDefault();
        select(tabs[(next + tabs.length) % tabs.length], true);
      });
    });
    list.hidden = false;
    select(tabs[0], false);
  });
})();
