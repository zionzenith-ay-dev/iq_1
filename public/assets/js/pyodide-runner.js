/*
 * IQSkool — run Python in the browser (step 1.3), in a Web Worker so a long loop never freezes the page. A code box
 * marked data-python gets a Run button and an output area. It uses Pyodide from /assets/vendor/pyodide/ (self-hosted;
 * no CDN) and needs 'wasm-unsafe-eval' in the policy for lab pages. When either is missing, nothing is added and the
 * lab works as before (the server-side checks still mark the work). The same file is the worker (self.importScripts).
 */
(function (global) {
  'use strict';
  if (typeof global.document === 'undefined') {   // worker side
    var ready = null;
    global.onmessage = function (e) {
      ready = ready || (function () { global.importScripts('/assets/vendor/pyodide/pyodide.js'); return global.loadPyodide({ indexURL: '/assets/vendor/pyodide/' }); })();
      Promise.resolve(ready).then(function (py) {
        var out = [];
        py.setStdout({ batched: function (s) { out.push(s); } });
        py.setStderr({ batched: function (s) { out.push(s); } });
        try { py.runPython(e.data.code); global.postMessage({ ok: true, out: out.join('\n') }); }
        catch (err) { global.postMessage({ ok: false, out: out.join('\n') + '\n' + String(err.message || err) }); }
      }).catch(function () { global.postMessage({ ok: false, unavailable: true }); });
    };
    return;
  }
  var boxes = global.document.querySelectorAll('textarea[data-python]');
  if (!boxes.length || !global.Worker || typeof global.WebAssembly === 'undefined') { return; }
  var i18n = global.IQS && global.IQS.t ? global.IQS.t : function (k, d) { return d; };
  fetch('/assets/vendor/pyodide/pyodide.js', { method: 'HEAD' }).then(function (r) {
    if (!r.ok) { return; }
    boxes.forEach(function (box) {
      var run = global.document.createElement('button');
      run.type = 'button'; run.className = 'btn btn--secondary btn--sm'; run.textContent = i18n('run', 'Run');
      var out = global.document.createElement('pre');
      out.className = 'code-output'; out.setAttribute('role', 'status'); out.setAttribute('aria-live', 'polite');
      box.after(run, out);
      var worker = null, timer = null;
      run.addEventListener('click', function () {
        if (worker) { worker.terminate(); }
        worker = new Worker('/assets/js/pyodide-runner.js');
        out.textContent = i18n('running', 'Running…');
        timer = global.setTimeout(function () { worker.terminate(); worker = null; out.textContent = i18n('too_long', 'Stopped: it ran for more than 10 seconds.'); }, 10000);
        worker.onmessage = function (m) {
          global.clearTimeout(timer);
          out.textContent = m.data.unavailable ? i18n('runner_off', 'Running Python is not available on this device.') : (m.data.out || '');
        };
        worker.postMessage({ code: box.value });
      });
    });
  }).catch(function () { /* runner not installed */ });
})(this);
