/*
 * IQSkool — Olympiad contest runner (step 3.1): a countdown to this learner's end time (from the server), autosave of
 * answers every 30 seconds and when the learner leaves a box, and an automatic finish at zero. The server checks time
 * on every save and marks nothing early; without JavaScript, the Save and Finish buttons do the same.
 */
(function () {
  'use strict';
  var clock = document.querySelector('[data-contest-countdown]');
  var form = document.querySelector('form[data-contest-form]');
  if (!clock || !form) { return; }
  var i18n = window.IQS && window.IQS.t ? window.IQS.t : function (k, d) { return d; };
  var end = Date.now() + (parseInt(clock.getAttribute('data-contest-countdown'), 10) || 0) * 1000;
  var status = document.createElement('span');
  status.className = 'muted';
  status.setAttribute('role', 'status');
  clock.parentNode.appendChild(status);
  var dirty = false;
  var send = function (finish) {
    var data = new FormData(form);
    data.set('action', finish ? 'finish' : 'save');
    if (finish) { form.appendChild(Object.assign(document.createElement('input'), { type: 'hidden', name: 'action', value: 'finish' })); form.submit(); return; }
    if (!dirty || !window.fetch) { return; }
    dirty = false;
    fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin' })
      .then(function (r) { status.textContent = ' · ' + (r.ok ? i18n('saved', 'Saved') : i18n('not_saved', 'Not saved')); })
      .catch(function () { dirty = true; status.textContent = ' · ' + i18n('offline_retry', 'Offline — will retry'); });
  };
  form.addEventListener('input', function () { dirty = true; });
  form.addEventListener('change', function () { dirty = true; send(false); });
  window.setInterval(function () { send(false); }, 30000);
  var tick = function () {
    var s = Math.max(0, Math.round((end - Date.now()) / 1000));
    clock.textContent = Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2);
    if (s <= 60) { clock.classList.add('is-low'); }
    if (s === 0) { send(true); return; }
    window.setTimeout(tick, 1000);
  };
  tick();
})();
