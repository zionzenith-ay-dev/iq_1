/*
 * IQSkool — form and component helpers. Every page works without JavaScript; these only make it smoother:
 *  - stops double submits: the clicked submit button is disabled and marked busy until the page changes
 *  - after a failed form, moves focus to the first field with an error so screen-reader users hear it
 *  - character counters for textareas with maxlength (announced politely, not on every key)
 *  - modals (templates/partials/modal.php): Escape or the backdrop closes; focus goes into the panel and back
 *  - one-time messages (partials/toast.php): adds a close button (messages never vanish on a timer)
 *  - cookie notice (templates/cookie-notice.php): OK hides it and remembers that for a year
 * Loaded with defer on public and dashboard pages. Step 0.5 · docs/accessibility.md
 */
(function () {
  'use strict';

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
})();
