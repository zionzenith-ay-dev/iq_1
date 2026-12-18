/*
 * IQSkool — pricing page helpers (/pricing, PL-069). The page works without JavaScript; this only makes it quicker:
 *  - "Who is it for?" chips marked data-pick-group open that tab in the group card (Family, Teacher Pro, …) as the
 *    link scrolls to the plans
 *  (the add-on order forms' prices are kept up to date by forms.js, which loads on every page)
 * Loaded with defer on /pricing only.
 */
(function () {
  'use strict';
  document.querySelectorAll('[data-pick-group]').forEach(function (a) {
    a.addEventListener('click', function () {
      var radio = document.getElementById('group-' + a.getAttribute('data-pick-group'));
      if (radio) { radio.checked = true; }
    });
  });

}());

/*
 * Course fees | Resources tabs (PL-074): links to #resource-prices (and [data-pick-fees]) open the Resources tab, and the
 * Type/Sort menus filter and sort the resource table in place (without JavaScript the form reloads the page instead).
 */
(function () {
  'use strict';
  function openResources() {
    var r = document.getElementById('fee-tab-resources');
    if (r) { r.checked = true; }
  }
  if (location.hash === '#resource-prices') { openResources(); }
  window.addEventListener('hashchange', function () { if (location.hash === '#resource-prices') { openResources(); } });
  document.querySelectorAll('[data-pick-fees="resources"], a[href="#resource-prices"]').forEach(function (a) {
    a.addEventListener('click', openResources);
  });

  var form = document.querySelector('[data-res-filter]');
  var table = document.querySelector('[data-res-table]');
  if (!form || !table) { return; }
  var tbody = table.tBodies[0];
  var count = form.querySelector('[data-res-count]');
  var empty = document.querySelector('[data-res-empty]');
  var caption = table.getAttribute('data-caption') || '{n}';
  form.setAttribute('data-live', '');
  function apply() {
    var type = form.elements.rtype.value;
    var sort = form.elements.rsort.value;
    var rows = Array.prototype.slice.call(tbody.rows);
    rows.sort(function (a, b) {
      var pa = +a.getAttribute('data-price'), pb = +b.getAttribute('data-price');
      if (sort === 'price_asc') { return (pa || Infinity) - (pb || Infinity); }
      if (sort === 'price_desc') { return pb - pa; }
      if (sort === 'title') { return a.getAttribute('data-title').localeCompare(b.getAttribute('data-title')); }
      return a.getAttribute('data-order') - b.getAttribute('data-order');
    });
    var shown = 0;
    rows.forEach(function (row) {
      var on = type === '' || row.getAttribute('data-cat') === type;
      row.hidden = !on;
      if (on) { shown++; }
      tbody.appendChild(row);
    });
    if (count) { count.textContent = caption.replace('{n}', String(shown)); }
    if (empty) { empty.hidden = shown !== 0; }
  }
  form.addEventListener('change', apply);
  form.addEventListener('submit', function (e) { e.preventDefault(); apply(); });
}());
