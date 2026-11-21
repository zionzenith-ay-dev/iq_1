<?php
/**
 * One-time messages after a form (flash()): shown at the top of the content, errors announced at once (role="alert"),
 * others politely (role="status"). They stay until dismissed — nothing disappears on a timer (WCAG 2.2.1); forms.js
 * adds a close button. Vars: $messages (list of ['type', 'message'] from flash_take()). Step 0.5
 */
declare(strict_types=1);
if (($messages ?? []) === []) {
    return;
}
?>
<div class="toasts">
  <?php foreach ($messages as $m): $type = in_array($m['type'], ['success', 'warning', 'error', 'info'], true) ? $m['type'] : 'info'; ?>
    <div class="alert alert--<?= e($type) ?> toast" role="<?= $type === 'error' ? 'alert' : 'status' ?>" data-toast>
      <p class="alert__text"><?= e($m['message']) ?></p>
      <button class="toast__close" type="button" data-toast-close hidden aria-label="<?= e(t('common.actions.dismiss')) ?>">×</button>
    </div>
  <?php endforeach; ?>
</div>
