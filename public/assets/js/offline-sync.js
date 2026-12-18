/*
 * IQSkool — offline learning on learner pages (step 1.6):
 *  - registers the service worker (/sw.js) and, on Wi-Fi or when data saver is off, fetches the learner's content packs
 *    so lessons and practice open without data
 *  - when the device is offline, a StudyMate practice form is kept in IndexedDB (with a client id) instead of being
 *    lost; the learner is told it will be sent later
 *  - when the connection returns (and on every page load), queued answers go to /api/v1/sync/batches; the server
 *    marks them again and ignores any it already has, so nothing counts twice
 *  - signing out clears pages and packs the service worker saved on this device; queued answers stay, tagged with the
 *    learner who gave them, and are only ever sent when that same learner is signed in (shared family devices)
 * Everything still works without JavaScript; this only adds offline support. docs/API.md §8 · docs/qa-guide.md QA-08
 */
(function () {
  'use strict';
  if (!('indexedDB' in window) || !window.fetch) { return; }
  var DB = 'iqs-offline', STORE = 'answers';
  var ownerMeta = document.querySelector('meta[name="iqs-learner"]');
  var owner = ownerMeta ? ownerMeta.content : '';
  if (!owner) { return; }

  function db() {
    return new Promise(function (resolve, reject) {
      var req = indexedDB.open(DB, 1);
      req.onupgradeneeded = function () { req.result.createObjectStore(STORE, { keyPath: 'client_id' }); };
      req.onsuccess = function () { resolve(req.result); };
      req.onerror = function () { reject(req.error); };
    });
  }
  function tx(mode, fn) {
    return db().then(function (d) {
      return new Promise(function (resolve, reject) {
        var t = d.transaction(STORE, mode), out = fn(t.objectStore(STORE));
        t.oncomplete = function () { resolve(out && out.result !== undefined ? out.result : out); };
        t.onerror = function () { reject(t.error); };
      });
    });
  }
  function clientId() {
    var a = new Uint8Array(12);
    (window.crypto || window.msCrypto).getRandomValues(a);
    return 'off_' + Array.prototype.map.call(a, function (b) { return ('0' + b.toString(16)).slice(-2); }).join('');
  }
  function csrf() {
    var m = document.querySelector('meta[name="csrf-token"]'), f = document.querySelector('input[name="_csrf"]');
    return (m && m.content) || (f && f.value) || '';
  }
  function announce(text) {
    var box = document.querySelector('[data-offline-status]');
    if (!box) {
      box = document.createElement('div');
      box.className = 'alert alert--info';
      box.setAttribute('role', 'status');
      box.setAttribute('data-offline-status', '');
      var main = document.getElementById('main');
      if (main) { main.insertBefore(box, main.firstChild); }
    }
    box.textContent = text;
  }

  /* Keep a practice set made offline. */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (navigator.onLine || !(form instanceof HTMLFormElement) || form.getAttribute('action') !== '/handlers/studymate-practice-submit') { return; }
    e.preventDefault();
    var data = new FormData(form), answers = [], i = 0;
    while (form.querySelector('input[name="a[' + i + ']"]')) { answers.push(data.get('a[' + i + ']')); i++; }
    var item = { owner: owner, client_id: clientId(), level: data.get('level'), subject: data.get('subject'), topic: data.get('topic'), answers: answers, answered_at: new Date().toISOString() };
    tx('readwrite', function (s) { return s.put(item); }).then(function () {
      form.removeAttribute('data-submitting');
      announce('You are offline. Your answers are saved on this device and will be marked when you are connected again.');
    });
  }, true);

  /* Send queued answers. */
  var sending = false;
  function sync() {
    if (sending || !navigator.onLine) { return; }
    sending = true;
    tx('readonly', function (s) { return s.getAll(); }).then(function (all) {
      var items = (all || []).filter(function (it) { return it.owner === owner; }).map(function (it) {
        return { client_id: it.client_id, level: it.level, subject: it.subject, topic: it.topic, answers: it.answers, answered_at: it.answered_at };
      });
      if (!items.length) { sending = false; return; }
      return fetch('/api/v1/sync/batches', { method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': csrf() },
        body: JSON.stringify({ items: items }) })
        .then(function (res) { return res.ok ? res.json() : Promise.reject(res.status); })
        .then(function (json) {
          var done = json.data.filter(function (r) { return r.status !== 'rejected' || r.error === 'stale'; }).map(function (r) { return r.client_id; });
          return tx('readwrite', function (s) { done.forEach(function (id) { s.delete(id); }); }).then(function () {
            if (json.applied) { announce(json.applied + ' practice set(s) you did offline have been marked. Well done!'); }
          });
        })
        .catch(function () { /* try again later */ })
        .then(function () { sending = false; });
    }).catch(function () { sending = false; });
  }
  window.addEventListener('online', sync);
  sync();

  /* Service worker and packs. */
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').then(function () {
      var c = navigator.connection;
      if (c && (c.saveData || c.type === 'cellular')) { return; }
      return fetch('/api/v1/content-packs', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : { data: [] }; })
        .then(function (j) { (j.data || []).slice(0, 6).forEach(function (p) { fetch(p.url, { credentials: 'same-origin' }).catch(function () {}); }); });
    }).catch(function () {});
    document.addEventListener('submit', function (e) {
      if (e.target instanceof HTMLFormElement && e.target.getAttribute('action') === '/handlers/logout' && navigator.serviceWorker.controller) {
        navigator.serviceWorker.controller.postMessage('iqs:signed-out');
      }
    });
  }
})();
