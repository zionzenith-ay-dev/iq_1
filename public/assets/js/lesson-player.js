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
