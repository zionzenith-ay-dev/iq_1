/*
 * IQSkool — Q-Maths Quest round (step 2.2): Enter moves to the next answer box (and submits from the last), and a
 * quiet timer shows how long the round is taking (for the learner's own pace; the server decides stars). Without
 * JavaScript, answers are typed and the round is submitted as usual.
 */
(function () {
  'use strict';
  var round = document.getElementById('qm-round');
  var form = round ? round.querySelector('form') : null;
  if (!form) { return; }
  var inputs = Array.prototype.slice.call(form.querySelectorAll('input[name^="a["]'));
  inputs.forEach(function (input, i) {
    input.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') { return; }
      e.preventDefault();
      if (i < inputs.length - 1) { inputs[i + 1].focus(); } else { form.requestSubmit ? form.requestSubmit() : form.submit(); }
    });
  });
  if (inputs[0] && !document.activeElement.closest('form')) { inputs[0].focus(); }
  var clock = document.createElement('p');
  clock.className = 'muted qm-clock';
  clock.setAttribute('aria-hidden', 'true');
  form.prepend(clock);
  var start = Date.now();
  window.setInterval(function () {
    var s = Math.round((Date.now() - start) / 1000);
    clock.textContent = '⏱ ' + Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2);
  }, 1000);
})();
