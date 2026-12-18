/*
 * IQSkool — chess board (step 2.2): arrow keys move between squares like a real board (each square is already a link,
 * button or labelled cell for screen readers), Home and End jump along the rank, and Escape cancels a picked piece.
 * Moves are still made by the links and buttons the server renders; without JavaScript, Tab reaches every square.
 */
(function () {
  'use strict';
  document.querySelectorAll('.chess').forEach(function (board) {
    var squares = Array.prototype.slice.call(board.querySelectorAll('.chess__sq'));
    if (squares.length !== 64) { return; }
    squares.forEach(function (sq) { if (sq.tagName === 'SPAN') { sq.setAttribute('tabindex', '-1'); } });
    board.addEventListener('keydown', function (e) {
      var i = squares.indexOf(document.activeElement);
      if (i < 0) { return; }
      var r = Math.floor(i / 8), c = i % 8;
      var moves = { ArrowLeft: [0, -1], ArrowRight: [0, 1], ArrowUp: [-1, 0], ArrowDown: [1, 0] };
      if (moves[e.key]) {
        r = Math.min(7, Math.max(0, r + moves[e.key][0]));
        c = Math.min(7, Math.max(0, c + moves[e.key][1]));
      } else if (e.key === 'Home') { c = 0; } else if (e.key === 'End') { c = 7; } else { return; }
      e.preventDefault();
      squares[r * 8 + c].focus();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key !== 'Escape') { return; }
      var cancel = board.closest('form') && board.closest('form').parentNode.querySelector('.chess-wrap a[href*="?"]:not(.chess__sq)');
      if (board.querySelector('.is-selected') && cancel) { window.location.href = cancel.href; }
    });
  });
})();
