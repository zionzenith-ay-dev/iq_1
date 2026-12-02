/*
 * IQSkool — streamed AI replies (step 2.3): a form marked data-ai-stream="<url>" posts to that endpoint and shows the
 * reply as it arrives (server-sent events: "data:" lines, ending with "event: done"), into the element named by
 * data-ai-output. Only the self-hosted AI gateway is ever called (same origin; the policy allows nothing else). If
 * streaming fails, the form is submitted normally and the page shows the whole reply.
 */
(function () {
  'use strict';
  document.querySelectorAll('form[data-ai-stream]').forEach(function (form) {
    var out = document.querySelector(form.getAttribute('data-ai-output') || '#ai-reply');
    if (!out || !window.fetch || !window.ReadableStream || !window.TextDecoder) { return; }
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = form.querySelector('button[type=submit]');
      if (btn) { btn.disabled = true; }
      out.textContent = '';
      out.setAttribute('aria-busy', 'true');
      fetch(form.getAttribute('data-ai-stream'), { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { Accept: 'text/event-stream' } })
        .then(function (r) {
          if (!r.ok || !r.body) { throw new Error('stream'); }
          var reader = r.body.getReader(), dec = new TextDecoder(), buf = '';
          var pump = function () {
            return reader.read().then(function (chunk) {
              if (chunk.done) { return; }
              buf += dec.decode(chunk.value, { stream: true });
              var parts = buf.split('\n\n');
              buf = parts.pop();
              parts.forEach(function (ev) {
                ev.split('\n').forEach(function (line) { if (line.indexOf('data: ') === 0) { out.textContent += line.slice(6); } });
              });
              return pump();
            });
          };
          return pump();
        })
        .then(function () { out.removeAttribute('aria-busy'); if (btn) { btn.disabled = false; } })
        .catch(function () { out.removeAttribute('aria-busy'); form.removeAttribute('data-ai-stream'); form.submit(); });
    });
  });
})();
