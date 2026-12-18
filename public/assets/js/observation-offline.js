/*
 * IQSkool — lesson observation offline (step 3.4): while an appraiser writes an observation, the notes are kept on
 * this device (so a lost connection in a classroom loses nothing) and restored if the page is reopened; they are
 * cleared once the form is sent. If the device is offline when sending, the form waits and says so instead of
 * failing. Notes never leave the device except through the form itself.
 */
(function () {
  'use strict';
  var form = document.querySelector('form[action="/handlers/observation-save"]');
  if (!form) { return; }
  var i18n = window.IQS && window.IQS.t ? window.IQS.t : function (k, d) { return d; };
  var id = form.querySelector('input[name=id]');
  var key = 'iqs.observation.' + (id ? id.value : 'new');
  var store = { get: function () { try { return JSON.parse(localStorage.getItem(key) || 'null'); } catch (e) { return null; } },
                set: function (v) { try { localStorage.setItem(key, JSON.stringify(v)); } catch (e) { /* storage blocked */ } },
                clear: function () { try { localStorage.removeItem(key); } catch (e) { /* storage blocked */ } } };
  var fields = function () { return form.querySelectorAll('textarea, select, input[type=text], input[type=number], input[type=radio], input[type=checkbox]'); };
  var status = document.createElement('p');
  status.className = 'muted'; status.setAttribute('role', 'status');
  form.prepend(status);
  var draft = store.get();
  if (draft) {
    fields().forEach(function (f) {
      if (!(f.name in draft)) { return; }
      if (f.type === 'radio' || f.type === 'checkbox') { f.checked = draft[f.name] === f.value || (Array.isArray(draft[f.name]) && draft[f.name].indexOf(f.value) > -1); }
      else if (!f.value) { f.value = draft[f.name]; }
    });
    status.textContent = i18n('draft_restored', 'Your unsent notes were restored from this device.');
  }
  var save = function () {
    var d = {};
    fields().forEach(function (f) {
      if (f.type === 'radio') { if (f.checked) { d[f.name] = f.value; } }
      else if (f.type === 'checkbox') { if (f.checked) { (d[f.name] = d[f.name] || []).push(f.value); } }
      else { d[f.name] = f.value; }
    });
    store.set(d);
  };
  form.addEventListener('input', save);
  form.addEventListener('change', save);
  form.addEventListener('submit', function (e) {
    if (navigator.onLine === false) {
      e.preventDefault();
      save();
      status.textContent = i18n('offline_wait', 'You are offline. Your notes are kept on this device; send them when you are back online.');
      window.addEventListener('online', function () { status.textContent = i18n('back_online', 'Back online — you can send now.'); }, { once: true });
      return;
    }
    store.clear();
  });
})();
