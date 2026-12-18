/*
 * IQSkool — Q-fit photo viewer (/q-fit-academy and /q-fit-academy/media). Each photo in a [data-lightbox] gallery is a
 * link to the image file; with JavaScript a click opens it larger in a <dialog> with its caption, previous and next
 * buttons, arrow keys and Escape. Only photos visible under the current filter are stepped through.
 * Without JavaScript the link simply opens the image. PL-084: in the card's gallery ([data-qfit-show]) a thumbnail
 * shows its photo on the large stage (tag, caption, "n / 6"); the stage opens the viewer at that photo.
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

  function visible(g) {
    return Array.prototype.filter.call(g.querySelectorAll('.qfit-photo__link'), function (l) { return l.offsetParent !== null; });
  }

  galleries.forEach(function (g) {
    var stage = g.closest('[data-qfit-show]');   // PL-084: the card's gallery — a thumbnail goes on the stage first
    g.addEventListener('click', function (ev) {
      var a = ev.target.closest('.qfit-photo__link');
      if (!a) { return; }
      ev.preventDefault();
      if (stage) { setStage(stage, g, a); return; }
      links = visible(g);
      show(links.indexOf(a));
      dlg.showModal();
    });
    if (stage) {
      var open = stage.querySelector('[data-show-open]');
      if (open) {
        open.addEventListener('click', function (ev) {
          ev.preventDefault();
          links = visible(g);
          var cur = g.querySelector('.qfit-photo__link[aria-current="true"]');
          show(Math.max(0, links.indexOf(cur)));
          dlg.showModal();
        });
      }
    }
  });

  function setStage(stage, g, a) {
    var all = Array.prototype.slice.call(g.querySelectorAll('.qfit-photo__link'));
    var img = stage.querySelector('.qfit-show__img');
    var link = stage.querySelector('[data-show-open]');
    stage.classList.remove('is-swapping');
    void stage.offsetWidth;   // restart the fade
    stage.classList.add('is-swapping');
    img.src = a.getAttribute('href');
    img.alt = a.getAttribute('data-caption') || '';
    link.setAttribute('href', a.getAttribute('href'));
    stage.querySelector('[data-show-text]').textContent = a.getAttribute('data-caption') || '';
    stage.querySelector('[data-show-tag]').textContent = a.getAttribute('data-tag-label') || '';
    stage.querySelector('[data-show-count]').textContent = (all.indexOf(a) + 1) + ' / ' + all.length;
    all.forEach(function (l) { l.removeAttribute('aria-current'); });
    a.setAttribute('aria-current', 'true');
  }
  dlg.querySelector('.lightbox__btn--prev').addEventListener('click', function () { show(at - 1); });
  dlg.querySelector('.lightbox__btn--next').addEventListener('click', function () { show(at + 1); });
  dlg.querySelector('.lightbox__close').addEventListener('click', function () { dlg.close(); });
  dlg.addEventListener('click', function (ev) { if (ev.target === dlg) { dlg.close(); } });
  dlg.addEventListener('keydown', function (ev) {
    if (ev.key === 'ArrowLeft') { show(at - 1); }
    if (ev.key === 'ArrowRight') { show(at + 1); }
  });
})();
