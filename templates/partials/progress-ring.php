<?php
/**
 * Progress ring (SVG, no inline styles): a circle filled to $pct with the number in the middle. Vars: $pct (0–100),
 * $label (what it measures, read by screen readers with the value), $size? ('sm'|'md'|'lg', default md),
 * $variant? ('success'|'warning' or a module colour). Step 0.5
 */
declare(strict_types=1);
$pct = max(0, min(100, (float) $pct));
$r = 42;
$c = 2 * M_PI * $r;
$class = 'progress-ring progress-ring--' . (in_array($size ?? 'md', ['sm', 'md', 'lg'], true) ? ($size ?? 'md') : 'md')
       . (!empty($variant) ? ' progress-ring--' . preg_replace('/[^a-z]/', '', (string) $variant) : '');
?>
<figure class="<?= e($class) ?>">
  <svg viewBox="0 0 100 100" role="img" aria-label="<?= e($label . ': ' . round($pct) . '%') ?>">
    <circle class="progress-ring__track" cx="50" cy="50" r="<?= $r ?>" fill="none" stroke-width="10"/>
    <circle class="progress-ring__bar" cx="50" cy="50" r="<?= $r ?>" fill="none" stroke-width="10" stroke-linecap="round"
            stroke-dasharray="<?= round($c, 2) ?>" stroke-dashoffset="<?= round($c * (1 - $pct / 100), 2) ?>" transform="rotate(-90 50 50)"/>
    <text class="progress-ring__value" x="50" y="50" text-anchor="middle" dominant-baseline="central" aria-hidden="true"><?= e(round($pct)) ?>%</text>
  </svg>
  <figcaption class="progress-ring__label"><?= e($label) ?></figcaption>
</figure>
