/*
 * IQSkool — Q-Code Quest (step 3.3): command buttons (Forward, Left, Right and, where allowed, repeat brackets and
 * numbers) build the program in the box, with Undo and Clear and a count against the level's par. The program is
 * still checked and run by the server. Without JavaScript, the program is typed (F, L, R, 2(FR) …).
 */
(function () {
  'use strict';
  var prog = document.getElementById('qc-prog');
  if (!prog) { return; }
  var i18n = window.IQS && window.IQS.t ? window.IQS.t : function (k, d) { return d; };
  var repeat = prog.hasAttribute('data-repeat') || /\(/.test(prog.getAttribute('pattern') || '');
  var tokens = [['F', i18n('qc_forward', 'Forward')], ['L', i18n('qc_left', 'Turn left')], ['R', i18n('qc_right', 'Turn right')]];
  if (repeat) { tokens = tokens.concat([['2', '2'], ['3', '3'], ['4', '4'], ['(', '('], [')', ')']]); }
  var bar = document.createElement('div');
  bar.className = 'qc-pad'; bar.setAttribute('role', 'group'); bar.setAttribute('aria-label', i18n('qc_commands', 'Commands'));
  var max = parseInt(prog.getAttribute('maxlength'), 10) || 60;
  var count = document.createElement('span');
  count.className = 'muted'; count.setAttribute('aria-live', 'polite');
  var update = function () { count.textContent = ' ' + i18n('qc_length', 'Length') + ': ' + prog.value.length; };
  var add = function (label, text, fn) {
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'btn btn--secondary btn--sm'; b.textContent = text; b.setAttribute('aria-label', label);
    b.addEventListener('click', function () { fn(); update(); prog.focus(); });
    bar.appendChild(b);
  };
  tokens.forEach(function (t) { add(t[1], t[0], function () { if (prog.value.length < max) { prog.value += t[0]; } }); });
  add(i18n('undo', 'Undo'), '⌫', function () { prog.value = prog.value.slice(0, -1); });
  add(i18n('clear', 'Clear'), '✕', function () { prog.value = ''; });
  bar.appendChild(count);
  prog.closest('.field').after(bar);
  prog.addEventListener('input', update);
  update();
})();
