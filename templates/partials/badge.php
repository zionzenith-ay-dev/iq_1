<?php
/**
 * Badge: a short label such as a plan tier or a source. Vars: $label, $variant? ('free'|'pro'|'elite'|'genius'|'own'|
 * 'affiliate'|'muted'), $srPrefix? (visually hidden words read before the label, e.g. "Plan:"). Step 0.5
 */
declare(strict_types=1);
$variants = ['free', 'pro', 'elite', 'genius', 'own', 'affiliate', 'muted'];
$class = 'badge' . (in_array($variant ?? '', $variants, true) ? ' badge--' . $variant : '');
?>
<span class="<?= e($class) ?>"><?php if (!empty($srPrefix)): ?><span class="visually-hidden"><?= e($srPrefix) ?> </span><?php endif; ?><?= e($label) ?></span>
