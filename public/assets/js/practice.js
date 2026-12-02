/*
 * IQSkool — StudyMate practice (step 1.2): keeps chosen answers in this tab while the learner works (so a reload or a
 * slip of the finger loses nothing), says how many are still unanswered before submitting, and reveals a hint only
 * when asked. Nothing leaves the device until the learner submits; the server marks the answers.
 */
(function () {
  'use strict';
  var form = document.querySelector('form[action="/handlers/studymate-practice-submit"]');
  if (!form) { return; }
  var i18n = window.IQS && window.IQS.t ? window.IQS.t : function (k, d) { return d; };
  var key = 'iqs.practice.' + location.search;
  var store = { get: function () { try { return JSON.parse(sessionStorage.getItem(key) || '{}'); } catch (e) { return {}; } },
                set: function (v) { try { sessionStorage.setItem(key, JSON.stringify(v)); } catch (e) { /* storage blocked */ } },
                clear: function () { try { sessionStorage.removeItem(key); } catch (e) { /* storage blocked */ } } };
  var saved = store.get();
  Object.keys(saved).forEach(function (name) {
    var el = form.querySelector('input[type=radio][name="' + name + '"][value="' + saved[name] + '"]');
    if (el && !form.querySelector('input[type=radio][name="' + name + '"]:checked')) { el.checked = true; }
  });
  form.addEventListener('change', function (e) {
    if (e.target.type === 'radio') { var s = store.get(); s[e.target.name] = e.target.value; store.set(s); }
  });
  form.addEventListener('submit', function (e) {
    var groups = {};
    form.querySelectorAll('input[type=radio]').forEach(function (r) { groups[r.name] = groups[r.name] || !!form.querySelector('input[name="' + r.name + '"]:checked'); });
    var missing = Object.keys(groups).filter(function (n) { return !groups[n]; }).length;
    if (missing > 0 && !window.confirm(i18n('unanswered', '{n} questions are not answered yet. Submit anyway?').replace('{n}', missing))) { e.preventDefault(); return; }
    store.clear();
  });
  form.querySelectorAll('[data-hint]').forEach(function (h) {
    h.hidden = true;
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'btn btn--ghost btn--sm'; b.textContent = i18n('show_hint', 'Show a hint');
    b.addEventListener('click', function () { h.hidden = false; b.remove(); h.focus(); });
    h.setAttribute('tabindex', '-1');
    h.parentNode.insertBefore(b, h);
  });
})();
