/*
 * IQSkool — code lab preview (step 1.3): Ctrl/Cmd+S saves the page without leaving it and refreshes the preview,
 * which stays in a sandboxed iframe with no scripts and no access to the site (sandbox="" on a page served with its
 * own strict policy). Without JavaScript the Save button does the same with a page reload.
 */
(function () {
  'use strict';
  var editor = document.querySelector('.lab-editor');
  var frame = document.querySelector('iframe.lab-preview');
  var form = editor ? editor.closest('form') : null;
  if (!editor || !frame || !form || !window.fetch) { return; }
  var i18n = window.IQS && window.IQS.t ? window.IQS.t : function (k, d) { return d; };
  var status = document.createElement('p');
  status.className = 'muted'; status.setAttribute('role', 'status');
  form.appendChild(status);
  var save = function () {
    var data = new FormData(form);
    if (!data.get('action')) { data.set('action', 'save'); }
    status.textContent = i18n('saving', 'Saving…');
    fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin' }).then(function (r) {
      status.textContent = r.ok ? i18n('saved', 'Saved') : i18n('not_saved', 'Not saved');
      if (r.ok) { frame.src = frame.src.replace(/([?&])t=\d+/, '$1').replace(/[?&]$/, '') + (frame.src.indexOf('?') > -1 ? '&' : '?') + 't=' + Date.now(); }
    }).catch(function () { status.textContent = i18n('not_saved', 'Not saved'); });
  };
  editor.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); save(); }
    if (e.key === 'Tab' && !e.shiftKey && !e.altKey) {   // indent with two spaces; Escape then Tab leaves the box
      if (editor.dataset.escaped === '1') { editor.dataset.escaped = ''; return; }
      e.preventDefault();
      var s = editor.selectionStart;
      editor.setRangeText('  ', s, editor.selectionEnd, 'end');
    }
    if (e.key === 'Escape') { editor.dataset.escaped = '1'; }
  });
})();
