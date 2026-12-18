<?php
/**
 * Modal panel that works without JavaScript: a <details> disclosure whose <summary> is the trigger button and whose
 * panel overlays the page. forms.js adds Escape to close, a click on the backdrop to close, focus moved into the
 * panel and back to the trigger. Vars: $id, $trigger (button text), $title, $body (callable), $variant? (button
 * variant, default secondary), $open? (start open, e.g. after a failed form). Step 0.5
 */
declare(strict_types=1);
$variant = in_array($variant ?? 'secondary', ['primary', 'secondary', 'ghost'], true) ? ($variant ?? 'secondary') : 'secondary';
?>
<details class="modal" id="<?= e($id) ?>" data-modal<?= !empty($open) ? ' open' : '' ?>>
  <summary class="btn btn--<?= e($variant) ?>"><?= e($trigger) ?></summary>
  <div class="modal__backdrop" data-modal-close></div>
  <div class="modal__panel" role="dialog" aria-modal="false" aria-labelledby="<?= e($id) ?>-title" tabindex="-1">
    <div class="modal__head">
      <h2 class="modal__title" id="<?= e($id) ?>-title"><?= e($title) ?></h2>
      <button class="btn btn--ghost btn--sm modal__close" type="button" data-modal-close hidden><?= e(t('common.actions.close')) ?></button>
    </div>
    <div class="modal__body"><?php $body(); ?></div>
  </div>
</details>
