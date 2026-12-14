/*
 * IQSkool — Q-fit photo viewer (/q-fit-academy and /q-fit-academy/media). Each photo in a [data-lightbox] gallery is a
 * link to the image file; with JavaScript a click opens it larger in a <dialog> with its caption, previous and next
 * buttons, arrow keys and Escape. Only photos visible under the current filter are stepped through.
 * Without JavaScript the link simply opens the image.
 */
(function () {
  'use strict';
  var galleries = document.querySelectorAll('[data-lightbox]');
  if (!galleries.length || typeof HTMLDialogElement !== 'function') { return; }

  var dlg = document.createElement('dialog');
  dlg.className = 'lightbox';
  dlg.setAttribute('aria-label', 'Photo viewer');
  dlg.innerHTML = '<figure class="lightbox__figure"><img class="lightbox__img" alt=""><figcaption class="lightbox__caption"></figcaption></figure>' +
    '<button type="button" class="lightbox__btn lightbox__btn--prev" aria-label="Previous photo">‹</button>' +
    '<button type="button" class="lightbox__btn lightbox__btn--next" aria-label="Next photo">›</button>' +
    '<button type="button" class="lightbox__close" aria-label="Close">×</button>';
  document.body.appendChild(dlg);
  var img = dlg.querySelector('.lightbox__img');
  var cap = dlg.querySelector('.lightbox__caption');
  var links = [];
  var at = 0;

  function show(i) {
    at = (i + links.length) % links.length;
    var a = links[at];
    img.src = a.getAttribute('href');
    img.alt = a.getAttribute('data-caption') || '';
    cap.textContent = a.getAttribute('data-caption') || '';
  }

  galleries.forEach(function (g) {
    g.addEventListener('click', function (ev) {
      var a = ev.target.closest('.qfit-photo__link');
      if (!a) { return; }
      ev.preventDefault();
      links = Array.prototype.filter.call(g.querySelectorAll('.qfit-photo__link'), function (l) { return l.offsetParent !== null; });
      show(links.indexOf(a));
      dlg.showModal();
    });
  });
  dlg.querySelector('.lightbox__btn--prev').addEventListener('click', function () { show(at - 1); });
  dlg.querySelector('.lightbox__btn--next').addEventListener('click', function () { show(at + 1); });
  dlg.querySelector('.lightbox__close').addEventListener('click', function () { dlg.close(); });
  dlg.addEventListener('click', function (ev) { if (ev.target === dlg) { dlg.close(); } });
  dlg.addEventListener('keydown', function (ev) {
    if (ev.key === 'ArrowLeft') { show(at - 1); }
    if (ev.key === 'ArrowRight') { show(at + 1); }
  });
})();
