/*
 * IQSkool — Q-Lang (step 3.3): a "Listen" button next to each word in the language being learned, spoken by the
 * device's own speech engine in that language (nothing is sent anywhere). Without speech support nothing is added.
 */
(function () {
  'use strict';
  if (!('speechSynthesis' in window)) { return; }
  var i18n = window.IQS && window.IQS.t ? window.IQS.t : function (k, d) { return d; };
  var voices = function () { return window.speechSynthesis.getVoices(); };
  document.querySelectorAll('.role-picker strong[lang], .row-card strong[lang]').forEach(function (w) {
    var lang = w.getAttribute('lang');
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'btn btn--ghost btn--sm';
    b.textContent = '🔊'; b.setAttribute('aria-label', i18n('listen', 'Listen') + ': ' + w.textContent.trim());
    b.addEventListener('click', function () {
      window.speechSynthesis.cancel();
      var u = new SpeechSynthesisUtterance(w.textContent.trim());
      u.lang = lang;
      var v = voices().filter(function (x) { return x.lang && x.lang.toLowerCase().indexOf(lang.toLowerCase()) === 0; })[0];
      if (v) { u.voice = v; }
      u.rate = 0.85;
      window.speechSynthesis.speak(u);
    });
    w.after(' ', b);
  });
})();
