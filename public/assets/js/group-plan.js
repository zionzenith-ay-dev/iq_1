/*
 * IQSkool — Family & school builder on /pricing-v2 (PL-080). The builder works without JavaScript (three student rows,
 * a <details> that opens and closes); this adds:
 *  - "Add a student" (up to the family or school maximum, from the form's data-max-* attributes)
 *  - the school name field only for schools
 *  - the sidebar starts closed on small screens, so the plans come first
 * Loaded with defer on /pricing-v2 only.
 */
(function () {
  'use strict';
  var box = document.querySelector('[data-gp]');
  var form = document.querySelector('[data-gp-form]');
  if (!box || !form) { return; }
  if (window.matchMedia && window.matchMedia('(max-width: 1099px)').matches) { box.removeAttribute('open'); }

  var rows = form.querySelector('[data-gp-rows]');
  var tpl = form.querySelector('[data-gp-template]');
  var add = form.querySelector('[data-gp-add]');
  var school = form.querySelector('[data-gp-school]');

  function kind() {
    var k = form.querySelector('[data-gp-kind]:checked');
    return k ? k.value : 'family';
  }
  function max() { return parseInt(form.getAttribute('data-max-' + kind()), 10) || 8; }
  function sync() {
    var n = rows.querySelectorAll('[data-gp-row]').length;
    add.hidden = n >= max();
    if (school) { school.hidden = kind() !== 'school'; }
  }
  add.addEventListener('click', function () {
    var n = rows.querySelectorAll('[data-gp-row]').length;
    if (n >= max() || !tpl) { return; }
    var html = tpl.innerHTML.split('__N__').join(String(n)).replace(/(<legend>[^<]*?)#/, '$1' + (n + 1));
    rows.insertAdjacentHTML('beforeend', html);
    var input = rows.querySelectorAll('[data-gp-row]')[n].querySelector('input');
    if (input) { input.focus(); }
    sync();
  });
  form.querySelectorAll('[data-gp-kind]').forEach(function (r) { r.addEventListener('change', sync); });
  sync();
}());
