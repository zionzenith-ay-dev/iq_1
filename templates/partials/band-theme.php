<?php
/**
 * Read-aloud control for learner text, shown by bands.css on the Little Explorers and Junior Builders themes and
 * switched on by dashboard.js only when the browser can speak (Web Speech API; nothing is sent anywhere).
 * Vars: $target (CSS selector of the element to read, e.g. '#lesson')
 */
declare(strict_types=1);
?>
<button class="read-aloud btn btn--secondary btn--sm" type="button" data-read-aloud="<?= e($target) ?>" hidden><?= icon('play') ?><span><?= e(t('learner.read_aloud')) ?></span></button>
