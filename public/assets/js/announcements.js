/**
 * IQSkool — announcement bar rotation (templates/partials/announcement-bar.php). With several live announcements,
 * shows one at a time and moves on every 7 seconds; it pauses while the bar is hovered or focused, and the pause
 * button stops it for good (WCAG 2.2.2). Without JavaScript every announcement stays visible. PL-066
 */
(function () {
  'use strict';
  var bar = document.querySelector('[data-announce]');
  if (!bar) { return; }
  var items = bar.querySelectorAll('.announce-bar__item');
  if (items.length < 2) { return; }
  var pauseBtn = bar.querySelector('[data-announce-pause]');
  var nextBtn = bar.querySelector('[data-announce-next]');
  var i = 0, stopped = false, hovering = false, timer = null;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function show(n) {
    items[i].classList.remove('is-current');
    i = (n + items.length) % items.length;
    items[i].classList.add('is-current');
  }
  function tick() { if (!stopped && !hovering) { show(i + 1); } }
  function setStopped(v) {
    stopped = v;
    pauseBtn.setAttribute('aria-pressed', v ? 'true' : 'false');
    pauseBtn.setAttribute('aria-label', v ? pauseBtn.dataset.playLabel : pauseBtn.dataset.pauseLabel);
    pauseBtn.querySelector('use').setAttribute('href', pauseBtn.querySelector('use').getAttribute('href').replace(/#i-(pause|play)$/, v ? '#i-play' : '#i-pause'));
  }

  bar.classList.add('is-rotating');
  pauseBtn.dataset.pauseLabel = pauseBtn.getAttribute('aria-label');
  pauseBtn.dataset.playLabel = bar.dataset.playLabel || 'Play announcements';
  pauseBtn.addEventListener('click', function () { setStopped(!stopped); });
  nextBtn.addEventListener('click', function () { show(i + 1); });
  bar.addEventListener('mouseenter', function () { hovering = true; });
  bar.addEventListener('mouseleave', function () { hovering = false; });
  bar.addEventListener('focusin', function () { hovering = true; });
  bar.addEventListener('focusout', function () { hovering = false; });
  if (reduce) { setStopped(true); }
  timer = window.setInterval(tick, 7000);
  window.addEventListener('pagehide', function () { window.clearInterval(timer); });
}());
