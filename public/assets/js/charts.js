/*
 * IQSkool — progress charts (step 1.5): draws a simple bar chart above any table marked data-chart, from the labels in
 * the first column and the numbers in the column given by data-chart-col (0-based). The table stays: it is the
 * accessible version and what prints. The chart is an SVG with a text title, so no styles or scripts are inlined (CSP).
 */
(function () {
  'use strict';
  var NS = 'http://www.w3.org/2000/svg';
  var el = function (name, attrs, text) {
    var n = document.createElementNS(NS, name);
    Object.keys(attrs).forEach(function (k) { n.setAttribute(k, attrs[k]); });
    if (text !== undefined) { n.textContent = text; }
    return n;
  };
  document.querySelectorAll('table[data-chart]').forEach(function (table) {
    var col = parseInt(table.getAttribute('data-chart-col') || '1', 10);
    var max = parseFloat(table.getAttribute('data-chart-max') || '0');
    var rows = [];
    table.querySelectorAll('tbody tr').forEach(function (tr) {
      var cells = tr.querySelectorAll('th, td');
      if (cells.length <= col) { return; }
      var v = parseFloat(cells[col].textContent.replace(/[^0-9.\-]/g, ''));
      if (!isNaN(v)) { rows.push({ label: cells[0].textContent.trim(), value: v }); }
    });
    if (rows.length < 2) { return; }
    max = max || Math.max.apply(null, rows.map(function (r) { return r.value; })) || 1;
    var barH = 22, gap = 8, labelW = 160, width = 520, height = rows.length * (barH + gap);
    var svg = el('svg', { viewBox: '0 0 ' + width + ' ' + height, class: 'chart', role: 'img', 'aria-hidden': 'true', focusable: 'false' });
    rows.forEach(function (r, i) {
      var y = i * (barH + gap);
      var w = Math.max(2, Math.round((width - labelW - 60) * Math.max(0, r.value) / max));
      svg.appendChild(el('text', { x: 0, y: y + 15, class: 'chart__label' }, r.label.length > 22 ? r.label.slice(0, 21) + '…' : r.label));
      svg.appendChild(el('rect', { x: labelW, y: y, width: w, height: barH, rx: 4, class: 'chart__bar' }));
      svg.appendChild(el('text', { x: labelW + w + 6, y: y + 15, class: 'chart__value' }, String(r.value)));
    });
    var fig = document.createElement('figure');
    fig.className = 'chart-figure no-print';
    fig.appendChild(svg);
    table.closest('.table-wrap') ? table.closest('.table-wrap').before(fig) : table.before(fig);
  });
})();
