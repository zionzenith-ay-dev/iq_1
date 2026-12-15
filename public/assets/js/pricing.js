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
