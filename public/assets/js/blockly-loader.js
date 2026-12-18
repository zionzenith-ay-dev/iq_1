/*
 * IQSkool — block coding (step 1.3) for younger learners: a box marked data-blockly becomes a Blockly workspace whose
 * blocks write the program text into that box (still what the form sends and the server checks). Blockly is
 * self-hosted at /assets/vendor/blockly/ (no CDN); when it is not installed, the plain text box stays as it is.
 */
(function () {
  'use strict';
  var boxes = document.querySelectorAll('textarea[data-blockly]');
  if (!boxes.length) { return; }
  var s = document.createElement('script');
  s.src = '/assets/vendor/blockly/blockly_compressed.js';
  s.onload = function () {
    var more = document.createElement('script');
    more.src = '/assets/vendor/blockly/blocks_compressed.js';
    more.onload = function () {
      var gen = document.createElement('script');
      gen.src = '/assets/vendor/blockly/python_compressed.js';
      gen.onload = function () {
        boxes.forEach(function (box) {
          var host = document.createElement('div');
          host.className = 'blockly-host';
          box.before(host);
          var ws = window.Blockly.inject(host, { toolbox: document.getElementById(box.getAttribute('data-blockly')) || undefined, trashcan: true, scrollbars: true });
          ws.addChangeListener(function () { box.value = window.python.pythonGenerator.workspaceToCode(ws); });
          box.setAttribute('readonly', 'readonly');
        });
      };
      document.head.appendChild(gen);
    };
    document.head.appendChild(more);
  };
  s.onerror = function () { /* not installed: keep the text box */ };
  document.head.appendChild(s);
})();
