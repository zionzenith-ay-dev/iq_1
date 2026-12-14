/*
 * IQSkool — Get a Tutor booking form (/get-a-tutor#book): a live estimate (hourly rate × hours a week × weeks) from the
 * rates in the form's data-rates attribute (en_class_rates). The server prices the booking itself; this is only a
 * preview. Without JavaScript the estimate shows after the booking is sent.
 */
(function () {
  'use strict';
  var form = document.querySelector('form[data-rates]');
  var box = document.querySelector('[data-estimate]');
  if (!form || !box) { return; }
  var rates = {};
  try { rates = JSON.parse(form.getAttribute('data-rates') || '{}'); } catch (e) { return; }
  var total = box.querySelector('[data-estimate-total]');
  var line = box.querySelector('[data-estimate-line]');
  var hint = line.textContent;
  var naira = function (minor) { return '₦' + Math.round(minor / 100).toLocaleString('en-NG'); };

  function update() {
    var subject = form.elements.subject.value;
    var category = form.elements.category.value;
    var modeInput = form.querySelector('input[name="mode"]:checked');
    var hours = parseInt(form.elements.hours_per_week.value, 10) || 0;
    var weeks = parseInt(form.elements.weeks.value, 10) || 0;
    var rate = modeInput && rates[subject] && rates[subject][category] ? rates[subject][category][modeInput.value] : undefined;
    if (!rate || !hours || !weeks) {
      total.textContent = '—';
      line.textContent = hint;
      box.classList.remove('is-ready');
      return;
    }
    total.textContent = naira(rate * hours * weeks);
    line.textContent = line.getAttribute('data-template').replace('{hours}', String(hours * weeks)).replace('{rate}', naira(rate));
    box.classList.add('is-ready');
  }
  form.addEventListener('change', update);
  update();
})();
