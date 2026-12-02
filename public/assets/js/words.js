/*
 * IQSkool — word tiles (step 3.3): tap or click a tile to add its letter to the word box, Backspace removes the last
 * letter, and a Shuffle button reorders the tiles to help spot words. Each tile is used once per word (the server
 * checks the word against the reviewed list). Without JavaScript, the word is typed.
 */
(function () {
  'use strict';
  var input = document.getElementById('wt-word');
  var row = document.querySelector('.tiles');
  if (!input || !row) { return; }
  var i18n = window.IQS && window.IQS.t ? window.IQS.t : function (k, d) { return d; };
  var tiles = [];
  row.querySelectorAll('.tile').forEach(function (span) {
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'tile tile--button'; b.textContent = span.textContent.trim();
    b.setAttribute('aria-label', i18n('add_letter', 'Add letter') + ' ' + b.textContent);
    b.addEventListener('click', function () {
      if (b.disabled || input.value.length >= (parseInt(input.getAttribute('maxlength'), 10) || 7)) { return; }
      input.value += b.textContent.toLowerCase();
      b.disabled = true;
      input.focus();
    });
    span.replaceWith(b);
    tiles.push(b);
  });
  var hidden = row.querySelector('.visually-hidden');
  if (hidden) { hidden.remove(); }
  var sync = function () {   // re-enable tiles for letters no longer in the box
    var left = input.value.toUpperCase().split('');
    tiles.forEach(function (t) {
      var at = left.indexOf(t.textContent);
      if (at > -1) { left.splice(at, 1); t.disabled = true; } else { t.disabled = false; }
    });
  };
  input.addEventListener('input', sync);
  var shuffle = document.createElement('button');
  shuffle.type = 'button'; shuffle.className = 'btn btn--ghost btn--sm'; shuffle.textContent = i18n('shuffle', 'Shuffle');
  shuffle.addEventListener('click', function () {
    for (var i = tiles.length - 1; i > 0; i--) { var j = Math.floor(Math.random() * (i + 1)); row.appendChild(tiles[j]); tiles.splice(i, 0, tiles.splice(j, 1)[0]); }
  });
  row.after(shuffle);
})();
