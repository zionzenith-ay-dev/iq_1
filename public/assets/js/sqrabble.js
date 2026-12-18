/**
 * IQSkool — Sqrabble (/play/wordduel), PL-085: the "Letters with marks" buttons add a pack's special letter (Yorùbá Ẹ Ọ Ṣ,
 * Hausa Ɓ Ɗ Ƙ, Igbo Ị Ọ Ụ Ṅ) to the word box at the cursor. Without JavaScript the letters can be typed or pasted.
 */
(function () {
  'use strict';
  document.querySelectorAll('[data-sq-letters]').forEach(function (group) {
    var input = document.getElementById(group.getAttribute('data-sq-letters'));
    if (!input) { return; }
    group.addEventListener('click', function (ev) {
      var btn = ev.target.closest('[data-sq-letter]');
      if (!btn) { return; }
      var letter = btn.getAttribute('data-sq-letter').toLowerCase();
      var start = input.selectionStart == null ? input.value.length : input.selectionStart;
      var end = input.selectionEnd == null ? start : input.selectionEnd;
      input.value = input.value.slice(0, start) + letter + input.value.slice(end);
      input.focus();
      var at = start + letter.length;
      try { input.setSelectionRange(at, at); } catch (e) { /* some input types do not support selection */ }
    });
  });
})();
