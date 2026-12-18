/*
 * IQSkool — form and component helpers. Every page works without JavaScript; these only make it smoother:
 *  - stops double submits: the clicked submit button is disabled and marked busy until the page changes
 *  - after a failed form, moves focus to the first field with an error so screen-reader users hear it
 *  - character counters for textareas with maxlength (announced politely, not on every key)
 *  - modals (templates/partials/modal.php): Escape or the backdrop closes; focus goes into the panel and back;
 *    a link to a modal's #id opens it
 *  - one-time messages (partials/toast.php): adds a close button (messages never vanish on a timer)
 *  - cookie notice (templates/cookie-notice.php): OK hides it and remembers that for a year
 *  - forms marked data-submit-on-change save as soon as a choice is picked
 *  - order and add-to-cart forms (form[data-offer], PL-069/070): the price follows the chosen item, term and hours
 * Loaded with defer on public and dashboard pages. Step 0.5 · docs/accessibility.md
 */
(function () {
  'use strict';

  /* Choice forms that save on change (the cart's plan cards, PL-069): picking a radio submits the form, and the
   * fallback submit button is hidden. Without JavaScript the button stays. Opt in with data-submit-on-change. */
  document.querySelectorAll('form[data-submit-on-change]').forEach(function (f) {
    f.querySelectorAll('input[type="radio"], select').forEach(function (el) {
      el.addEventListener('change', function () { if (f.requestSubmit) { f.requestSubmit(); } else { f.submit(); } });
    });
    var btn = f.querySelector('[data-submit-fallback]');
    if (btn) { btn.hidden = true; }
  });

  /* Double-submit guard. Forms can opt out with data-allow-resubmit. */
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-allow-resubmit') || e.defaultPrevented) { return; }
    if (form.method.toLowerCase() !== 'post') { return; }
    if (form.getAttribute('data-submitting') === '1') { e.preventDefault(); return; }
    form.setAttribute('data-submitting', '1');
    var button = e.submitter || form.querySelector('[type="submit"]');
    if (button) {
      // Disabled after this tick, so the clicked button's name and value are still in the post.
      setTimeout(function () { button.disabled = true; button.setAttribute('aria-busy', 'true'); }, 0);
    }
    // Downloads (receipts, CSV exports) don't leave the page: release the guard after a few seconds.
    setTimeout(function () { release(form); }, 8000);
  });
  // Coming back with the back button restores a page from cache: release the guard.
  function release(f) {
    f.removeAttribute('data-submitting');
    f.querySelectorAll('[aria-busy="true"]').forEach(function (b) { b.disabled = false; b.removeAttribute('aria-busy'); });
  }
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('form[data-submitting]').forEach(release);
  });

  /* Focus the first field in error. */
  var firstError = document.querySelector('.field--error input, .field--error select, .field--error textarea');
  if (firstError && !document.querySelector('[autofocus]')) { firstError.focus(); }

  /* Character counters. */
  document.querySelectorAll('textarea[maxlength]').forEach(function (area, i) {
    var max = parseInt(area.getAttribute('maxlength'), 10);
    if (!max) { return; }
    var out = document.createElement('p');
    out.className = 'field__hint field__count';
    out.id = area.id ? area.id + '-count' : 'count-' + i;
    out.setAttribute('aria-live', 'polite');
    area.insertAdjacentElement('afterend', out);
    area.setAttribute('aria-describedby', ((area.getAttribute('aria-describedby') || '') + ' ' + out.id).trim());
    var timer;
    function update(live) {
      var left = max - area.value.length;
      out.textContent = left + ' / ' + max;
      out.setAttribute('aria-live', live && left <= 20 ? 'polite' : 'off');
    }
    area.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { update(true); }, 400); });
    update(false);
  });

  /* Modals built on <details>. */
  // A link to a pop-up's id (e.g. /ednet?tab=schools#demo) opens it (PL-069).
  function openFromHash() {
    var id = window.location.hash.slice(1);
    var target = id ? document.getElementById(id) : null;
    if (target && target.matches('details[data-modal]')) { target.open = true; }
  }
  window.addEventListener('hashchange', openFromHash);
  document.querySelectorAll('details[data-modal]').forEach(function (modal) {
    var summary = modal.querySelector('summary');
    var panel = modal.querySelector('.modal__panel');
    modal.querySelectorAll('[data-modal-close]').forEach(function (el) {
      el.hidden = false;
      el.addEventListener('click', function () { modal.open = false; });
    });
    modal.addEventListener('toggle', function () {
      if (modal.open) { panel.focus(); } else if (summary) { summary.focus(); }
    });
    modal.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && modal.open) { e.preventDefault(); modal.open = false; }
    });
  });

  /* Dismissible one-time messages. */
  document.querySelectorAll('[data-toast]').forEach(function (toast) {
    var close = toast.querySelector('[data-toast-close]');
    if (!close) { return; }
    close.hidden = false;
    close.addEventListener('click', function () { toast.remove(); });
  });

  /* Cookie notice. */
  document.querySelectorAll('[data-cookie-notice]').forEach(function (notice) {
    var ok = notice.querySelector('[data-cookie-dismiss]');
    if (!ok) { return; }
    ok.hidden = false;
    ok.addEventListener('click', function () {
      var secure = location.protocol === 'https:' ? '; Secure' : '';
      document.cookie = 'iqs_cookie_notice=1; Max-Age=31536000; Path=/; SameSite=Lax' + secure;
      notice.remove();
    });
  });
  /* Order and add-to-cart forms (partials/offer-form.php and partials/buy-box.php): the shown price follows the choice.
   * Prices come from the chosen <option data-prices> or the form's data-prices ({months: kobo}); a specialist form has
   * data-rate (kobo an hour) × hours × months. currency.js then converts it (iqs:money-changed). */
  var naira = window.Intl ? new Intl.NumberFormat('en-NG', { maximumFractionDigits: 0 }) : null;
  document.querySelectorAll('form[data-offer]').forEach(function (form) {
    var select = form.querySelector('[data-offer-item]');
    var out = form.querySelector('[data-offer-price] [data-money]');
    if (!out) { return; }
    function checked(sel) { var el = form.querySelector(sel + ':checked'); return el ? el.value : null; }
    function update() {
      var months = checked('[data-offer-term]') || '3';
      var kobo;
      if (form.hasAttribute('data-rate')) {
        kobo = Number(form.getAttribute('data-rate')) * Number(checked('[data-offer-hours]') || 0) * Number(months);
      } else {
        var raw = select ? select.options[select.selectedIndex].getAttribute('data-prices') : form.getAttribute('data-prices');
        var prices = {};
        try { prices = JSON.parse(raw || '{}'); } catch (e) { prices = {}; }
        kobo = prices[months];
      }
      if (typeof kobo !== 'number' || isNaN(kobo)) { return; }
      out.setAttribute('data-money', String(kobo));
      out.removeAttribute('data-ngn');
      out.textContent = '₦' + (naira ? naira.format(kobo / 100) : String(kobo / 100));
      document.dispatchEvent(new CustomEvent('iqs:money-changed'));
    }
    form.addEventListener('change', update);
    update();
  });

  openFromHash();
})();
