/*
 * IQSkool — small progressive enhancements for public pages (the site works without JavaScript).
 * - Pricing tenure toggle: shows monthly, 6-month or 12-month prices (all rendered server-side).
 * - Photos with data-fallback (partials/photo.php) show IQSkool's own illustration if the photo cannot load.
 */
(function () {
  'use strict';
  document.querySelectorAll('[data-tenure-toggle]').forEach(function (toggle) {
    var buttons = toggle.querySelectorAll('button[data-tenure]');
    buttons.forEach(function (button) {
      button.addEventListener('click', function () {
        var n = button.getAttribute('data-tenure');
        buttons.forEach(function (b) { b.setAttribute('aria-pressed', String(b === button)); });
        document.querySelectorAll('.price-card').forEach(function (card) {
          var options = card.querySelectorAll('.price-card__price[data-tenure]');
          if (!options.length) { return; }
          var match = card.querySelector('.price-card__price[data-tenure="' + n + '"]');
          options.forEach(function (p) { p.hidden = match ? p !== match : p.getAttribute('data-tenure') !== '3'; });
        });
      });
    });
    toggle.hidden = false;
  });
})();

/*
 * Registration: show only the fields for the chosen role (all fields stay visible without JavaScript).
 */
(function () {
  'use strict';
  document.querySelectorAll('[data-register-form]').forEach(function (form) {
    function update() {
      var checked = form.querySelector('input[name="role"]:checked');
      var role = checked ? checked.value : '';
      form.querySelectorAll('[data-for-roles]').forEach(function (block) {
        block.hidden = block.getAttribute('data-for-roles').split(' ').indexOf(role) === -1;
      });
    }
    form.addEventListener('change', function (e) { if (e.target.name === 'role') { update(); } });
    update();
  });
})();

/*
 * Show / hide a password (every password field has a hidden "Show" button that only appears with JavaScript).
 */
(function () {
  'use strict';
  document.querySelectorAll('[data-reveal]').forEach(function (btn) {
    var input = document.getElementById(btn.getAttribute('data-reveal'));
    if (!input) { return; }
    var show = btn.textContent;
    var hide = btn.getAttribute('data-hide') || 'Hide';
    btn.hidden = false;
    btn.addEventListener('click', function () {
      var visible = input.type === 'text';
      input.type = visible ? 'password' : 'text';
      btn.textContent = visible ? show : hide;
      btn.setAttribute('aria-pressed', visible ? 'false' : 'true');
    });
  });
})();

/*
 * Picture password pad: shows one grid of pictures; each tap fills the next step's (hidden) radio buttons.
 * Without JavaScript the page shows one row of pictures per step instead.
 */
(function () {
  'use strict';
  document.querySelectorAll('[data-picture-pad]').forEach(function (pad) {
    var steps = Array.prototype.slice.call(pad.querySelectorAll('.picture-step'));
    if (!steps.length) { return; }
    var length = steps.length;
    var grid = steps[0].querySelector('.picture-grid').cloneNode(true);
    grid.classList.add('picture-grid--tap');
    grid.querySelectorAll('input').forEach(function (i) { i.remove(); });
    var tiles = grid.querySelectorAll('.picture-tile');
    var strip = document.createElement('div');
    strip.className = 'picture-strip';
    strip.setAttribute('aria-live', 'polite');
    var clear = document.createElement('button');
    clear.type = 'button';
    clear.className = 'btn btn--ghost btn--sm';
    clear.textContent = pad.getAttribute('data-clear-label') || 'Start again';
    var chosen = [];
    function render() {
      strip.innerHTML = '';
      for (var i = 0; i < length; i++) {
        var dot = document.createElement('span');
        dot.className = 'picture-dot' + (chosen[i] ? ' is-filled' : '');
        dot.textContent = chosen[i] ? chosen[i].emoji : '';
        strip.appendChild(dot);
      }
      steps.forEach(function (step, i) {
        step.querySelectorAll('input').forEach(function (r) { r.checked = chosen[i] ? r.value === chosen[i].code : false; });
      });
    }
    tiles.forEach(function (tile, idx) {
      var code = steps[0].querySelectorAll('input')[idx].value;
      var emoji = tile.querySelector('span[aria-hidden]').textContent;
      tile.setAttribute('role', 'button');
      tile.setAttribute('tabindex', '0');
      function pick() { if (chosen.length < length) { chosen.push({ code: code, emoji: emoji }); render(); } }
      tile.addEventListener('click', pick);
      tile.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(); } });
    });
    clear.addEventListener('click', function () { chosen = []; render(); });
    steps.forEach(function (s) { s.hidden = true; });
    pad.appendChild(strip);
    pad.appendChild(grid);
    pad.appendChild(clear);
    render();
  });

  // Add-child form: show the PIN or the picture block for the chosen method.
  document.querySelectorAll('[data-method-form]').forEach(function (form) {
    function update() {
      var c = form.querySelector('input[name="method"]:checked');
      form.querySelectorAll('[data-for-method]').forEach(function (b) { b.hidden = !c || b.getAttribute('data-for-method') !== c.value; });
    }
    form.addEventListener('change', function (e) { if (e.target.name === 'method') { update(); } });
    update();
  });
})();

/*
 * Header: a soft shadow once the page has scrolled.
 */
(function () {
  'use strict';
  var header = document.querySelector('.site-header');
  if (!header) { return; }
  var update = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
  window.addEventListener('scroll', update, { passive: true });
  update();

  // Photos with a local fallback (templates/partials/photo.php): swap in the illustration if the photo fails.
  document.querySelectorAll('img[data-fallback]').forEach(function (img) {
    var swap = function () {
      var fb = img.getAttribute('data-fallback');
      if (fb && img.getAttribute('src') !== fb) { img.removeAttribute('referrerpolicy'); img.setAttribute('src', fb); }
    };
    img.addEventListener('error', swap);
    if (img.complete && img.naturalWidth === 0) { swap(); }
  });

  // EdNet Lab menu (partials/nav-links.php): close on Escape (focus back on the toggle), on an outside click,
  // and when another menu opens.
  var menus = Array.prototype.slice.call(document.querySelectorAll('[data-nav-menu]'));
  menus.forEach(function (menu) {
    menu.addEventListener('toggle', function () {
      if (menu.open) { menus.forEach(function (other) { if (other !== menu) { other.open = false; } }); }
    });
  });
  document.addEventListener('click', function (event) {
    menus.forEach(function (menu) { if (menu.open && !menu.contains(event.target)) { menu.open = false; } });
  });
  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') { return; }
    menus.forEach(function (menu) {
      if (menu.open) { menu.open = false; var s = menu.querySelector('summary'); if (s) { s.focus(); } }
    });
  });
})();

/*
 * "Plan for" menus (PL-075, partials/plan-for.php on /pricing and /cart): choosing the student's age picks the class
 * category for that age; on /pricing the choice is copied into every "Choose this plan" form, so no reload is needed
 * (without JavaScript the "Show" button reloads /pricing?level=&age=).
 */
(function () {
  'use strict';
  document.querySelectorAll('.plan-for__fields').forEach(function (box) {
    var level = box.querySelector('[data-plan-level]');
    var age = box.querySelector('[data-plan-age]');
    if (!level || !age) { return; }
    var form = box.closest('[data-plan-for]');
    function sync() {
      if (!form) { return; }
      document.querySelectorAll('[data-plan-for-level]').forEach(function (i) { i.value = level.value; });
      document.querySelectorAll('[data-plan-for-age]').forEach(function (i) { i.value = age.value; });
    }
    age.addEventListener('change', function () {
      var opt = age.options[age.selectedIndex];
      var want = opt ? opt.getAttribute('data-level') : '';
      if (want && level.value !== want) { level.value = want; }
      sync();
    });
    level.addEventListener('change', sync);
    if (form) {
      var go = form.querySelector('[data-plan-for-go]');
      if (go) { go.hidden = true; }
      form.addEventListener('submit', function (e) { e.preventDefault(); sync(); });
    }
  });
})();

/* Share menu (PL-082): the phone's share sheet when there is one, and Copy link. */
(function () {
  'use strict';
  document.querySelectorAll('[data-share]').forEach(function (b) {
    if (!navigator.share) { return; }
    b.hidden = false;
    b.addEventListener('click', function () {
      navigator.share({ title: b.getAttribute('data-share-title') || document.title, url: b.getAttribute('data-share-url') || location.href }).catch(function () {});
    });
  });
})();

/* Copy-to-clipboard for share links on public pages (data-copy next to data-copy-source). */
(function () {
  'use strict';
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var src = b.parentNode.querySelector('[data-copy-source]');
      if (!src || !navigator.clipboard) { return; }
      navigator.clipboard.writeText(src.textContent.trim()).then(function () { b.textContent = b.getAttribute('data-copied-label') || 'Copied'; });
    });
  });
})();
