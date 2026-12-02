/*
 * IQSkool — TechKids project board (step 1.3): drag a card to the next or previous column to move it. Dropping uses
 * the same move buttons the page already has (one column per move), so the server rules stay the only rules and the
 * board works the same with keyboard or without JavaScript.
 */
(function () {
  'use strict';
  var board = document.querySelector('.kanban');
  if (!board || !('draggable' in document.createElement('li'))) { return; }
  var cols = Array.prototype.slice.call(board.querySelectorAll('.kanban__col'));
  var dragged = null;
  board.querySelectorAll('.kanban__card').forEach(function (card) {
    card.draggable = true;
    card.addEventListener('dragstart', function (e) { dragged = card; card.classList.add('is-dragging'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', ''); });
    card.addEventListener('dragend', function () { card.classList.remove('is-dragging'); cols.forEach(function (c) { c.classList.remove('is-drop'); }); });
  });
  cols.forEach(function (col, ci) {
    col.addEventListener('dragover', function (e) {
      if (!dragged) { return; }
      var from = cols.indexOf(dragged.closest('.kanban__col'));
      if (Math.abs(from - ci) === 1) { e.preventDefault(); col.classList.add('is-drop'); }
    });
    col.addEventListener('dragleave', function () { col.classList.remove('is-drop'); });
    col.addEventListener('drop', function (e) {
      e.preventDefault();
      if (!dragged) { return; }
      var from = cols.indexOf(dragged.closest('.kanban__col'));
      var btn = dragged.querySelector('button[name=action][value="' + (ci > from ? 'right' : 'left') + '"]');
      if (btn) { btn.click(); }
    });
  });
})();
