<?php
/**
 * Alert. Vars: $message, $type? ('info'|'success'|'warning'|'error', default info), $title?.
 * Errors use role="alert" (announced at once); the rest role="status" (announced politely). Step 0.5
 */
declare(strict_types=1);
$type = in_array($type ?? 'info', ['info', 'success', 'warning', 'error'], true) ? ($type ?? 'info') : 'info';
?>
<div class="alert alert--<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>">
  <?php if (!empty($title)): ?><p class="alert__title"><strong><?= e($title) ?></strong></p><?php endif; ?>
  <p class="alert__text"><?= e($message) ?></p>
</div>
