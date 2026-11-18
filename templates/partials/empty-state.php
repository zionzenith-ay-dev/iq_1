<?php /** Empty state. Vars: $text, $url?, $label? */ declare(strict_types=1); ?>
<div class="empty-state"><p><?= e($text) ?></p><?php if (!empty($url)): ?><a class="btn btn--secondary" href="<?= e($url) ?>"><?= e($label ?? t('common.actions.contact_us')) ?></a><?php endif; ?></div>
