/*
 * IQSkool — add-ons checklist (/pricing-v2, PL-084). In the add-ons modal each tick puts that course or resource in
 * the cart at once (and an untick takes it out): the form is posted for that one item to /handlers/cart with ajax=1,
 * which answers in JSON. The cart badge in the social bar and a status line update to match. Without JavaScript the
 * "Update cart" button posts the whole checklist the same way.
 */
(function () {
  'use strict';
  var form = document.querySelector('[data-addons]');
  if (!form || typeof fetch !== 'function') { return; }
  var status = form.querySelector('[data-addons-status]');
  var submit = form.querySelector('[data-addons-submit]');
  if (submit) { submit.hidden = true; }   // ticks save themselves

  function badge(n) {
    var cart = document.querySelector('.social-bar__link--cart');
    if (!cart) { return; }
    var b = cart.querySelector('.social-bar__badge');
    if (n > 0) {
      if (!b) { b = document.createElement('span'); b.className = 'social-bar__badge'; b.setAttribute('aria-hidden', 'true'); cart.insertBefore(b, cart.querySelector('.visually-hidden')); }
      b.textContent = String(n);
    } else if (b) { b.remove(); }
  }

  form.addEventListener('change', function (ev) {
    var box = ev.target;
    if (!box.matches('input[type=checkbox][name="pick[]"]')) { return; }
    var data = new FormData();
    data.append('_csrf', form.querySelector('input[name=_csrf]').value);
    data.append('action', 'addons');
    data.append('ajax', '1');
    data.append('shown[]', box.value);
    if (box.checked) { data.append('pick[]', box.value); }
    box.disabled = true;
    status.textContent = form.getAttribute('data-adding') || '';
    fetch(form.getAttribute('action'), { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.ok) { box.checked = !box.checked; }
        status.textContent = j.message || '';
        badge(j.count || 0);
      })
      .catch(function () { box.checked = !box.checked; status.textContent = form.getAttribute('data-error') || ''; })
      .then(function () { box.disabled = false; });
  });
})();
