/*
 * IQSkool — lesson player (step 1.2): "Read aloud" for each lesson section using the device's own speech engine
 * (nothing is sent anywhere), and low-data video: on a slow or data-saving connection, videos marked with
 * data-src-low play the 240p file instead. Without JavaScript the lesson reads the same.
 */
(function () {
  'use strict';
  var lesson = document.getElementById('lesson');
  if (!lesson) { return; }
  var i18n = window.IQS && window.IQS.t ? window.IQS.t : function (k, d) { return d; };
  if ('speechSynthesis' in window) {
    lesson.querySelectorAll('h2, h3').forEach(function (h) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'btn btn--ghost btn--sm read-aloud';
      b.textContent = i18n('read_aloud', 'Read aloud');
      b.setAttribute('aria-label', i18n('read_aloud', 'Read aloud') + ': ' + h.textContent.trim());
      b.addEventListener('click', function () {
        if (window.speechSynthesis.speaking) { window.speechSynthesis.cancel(); return; }
        var text = [h.textContent];
        for (var n = h.nextElementSibling; n && !/^H[23]$/.test(n.tagName); n = n.nextElementSibling) { text.push(n.textContent); }
        var u = new SpeechSynthesisUtterance(text.join('. ').replace(/\s+/g, ' ').trim());
        u.lang = document.documentElement.lang || 'en';
        u.rate = 0.95;
        window.speechSynthesis.speak(u);
      });
      h.appendChild(document.createTextNode(' '));
      h.appendChild(b);
    });
    window.addEventListener('pagehide', function () { window.speechSynthesis.cancel(); });
  }
  var c = navigator.connection || {};
  var slow = c.saveData || /(^|-)2g$/.test(c.effectiveType || '');
  if (slow) {
    lesson.querySelectorAll('video[data-src-low]').forEach(function (v) { v.src = v.getAttribute('data-src-low'); v.preload = 'none'; });
  }
})();

/*
 * PL-086: "Got it" ticks on each lesson part ([data-lesson-step]) with a count in the lesson map, remembered on this
 * device for this lesson (localStorage, nothing sent). Without JavaScript the parts simply read as boxes.
 */
(function () {
  'use strict';
  var lesson = document.querySelector('[data-lesson]');
  if (!lesson) { return; }
  var steps = lesson.querySelectorAll('[data-lesson-step]');
  if (!steps.length) { return; }
  var key = 'iq_lesson:' + location.pathname + location.search;
  var done = {};
  try { done = JSON.parse(localStorage.getItem(key) || '{}') || {}; } catch (e) { done = {}; }
  var box = lesson.querySelector('[data-lesson-progress]');
  var count = lesson.querySelector('[data-lesson-count]');
  var total = lesson.querySelector('[data-lesson-total]');
  function update() {
    var n = 0;
    steps.forEach(function (s) { if (done[s.id]) { n++; } });
    if (count) { count.textContent = String(n); }
    if (total) { total.textContent = String(steps.length); }
    if (box) { box.hidden = false; box.classList.toggle('is-complete', n === steps.length); }
  }
  steps.forEach(function (s) {
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'lesson-got';
    function paint() {
      var on = !!done[s.id];
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
      b.textContent = on ? (lesson.getAttribute('data-got-done') || 'Got it ✓') : (lesson.getAttribute('data-got') || 'I’ve got this');
      s.classList.toggle('is-done', on);
    }
    b.addEventListener('click', function () {
      if (done[s.id]) { delete done[s.id]; } else { done[s.id] = 1; }
      try { localStorage.setItem(key, JSON.stringify(done)); } catch (e) { /* storage blocked: ticks last for this visit */ }
      paint(); update();
    });
    paint();
    s.appendChild(b);
  });
  update();
})();
