/*
 * IQSkool — CBT simulator (step 2.1): a countdown to the server's deadline with an automatic submit at zero, autosave
 * of the chosen answer and the review flag without leaving the question, and keys 1–9 to pick an option.
 * The server keeps the real clock and marks everything; without JavaScript the page works the same, one save per click.
 */
(function () {
  'use strict';
  var form = document.getElementById('cbt-form');
  var clock = document.querySelector('[data-countdown]');
  var i18n = window.IQS && window.IQS.t ? window.IQS.t : function (k, d) { return d; };
  if (clock) {
    var end = Date.now() + (parseInt(clock.getAttribute('data-countdown'), 10) || 0) * 1000;
    var tick = function () {
      var s = Math.max(0, Math.round((end - Date.now()) / 1000));
      clock.textContent = Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2);
      if (s <= 60) { clock.classList.add('is-low'); }
      if (s === 0 && form) {
        var flag = document.createElement('input');
        flag.type = 'hidden'; flag.name = 'submit'; flag.value = '1';
        form.appendChild(flag);
        form.submit();
        return;
      }
      window.setTimeout(tick, 1000);
    };
    tick();
  }
  if (!form || !window.fetch || !window.FormData) { return; }
  var status = document.createElement('p');
  status.className = 'muted cbt__saved';
  status.setAttribute('role', 'status');
  form.insertBefore(status, form.querySelector('.form-actions'));
  var pos = form.querySelector('input[name=pos]');
  var save = function () {
    var data = new FormData(form);
    data.set('go', pos ? pos.value : '0');
    status.textContent = i18n('saving', 'Saving…');
    fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin', redirect: 'follow' })
      .then(function (r) { status.textContent = r.ok ? i18n('saved', 'Saved') : i18n('not_saved', 'Not saved — use Next to save'); })
      .catch(function () { status.textContent = i18n('not_saved', 'Not saved — use Next to save'); });
  };
  form.querySelectorAll('input[name=a], input[name=flag]').forEach(function (el) { el.addEventListener('change', save); });
  document.addEventListener('keydown', function (e) {
    if (e.target.closest('input, textarea, select') && e.target.type !== 'radio') { return; }
    var n = parseInt(e.key, 10);
    var opts = form.querySelectorAll('input[name=a]');
    if (n >= 1 && n <= opts.length) { opts[n - 1].checked = true; opts[n - 1].focus(); save(); }
  });
})();
