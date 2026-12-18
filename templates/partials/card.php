<?php
/**
 * Content card. Vars: $title, $text?, $eyebrow?, $meta? (small line under the text), $href? (whole card links; one
 * link only, so screen readers hear the title once), $variant? (module colour: studymate, techkids, examprep,
 * mindgames, olympiad, ednet, resources; or 'feature'|'accent'), $level? (heading level 2–4, default 3), $body? (callable for extra content). Step 0.5
 */
declare(strict_types=1);
$variants = ['studymate', 'techkids', 'examprep', 'mindgames', 'olympiad', 'ednet', 'resources', 'feature', 'accent'];
$class = 'card' . (in_array($variant ?? '', $variants, true) ? ' card--' . $variant : '');
$h = 'h' . max(2, min(4, (int) ($level ?? 3)));
?>
<article class="<?= e($class) ?>">
  <?php if (!empty($eyebrow)): ?><p class="card__eyebrow"><?= e($eyebrow) ?></p><?php endif; ?>
  <<?= $h ?> class="card__title"><?php if (!empty($href)): ?><a class="card__link" href="<?= e($href) ?>"><?= e($title) ?></a><?php else: ?><?= e($title) ?><?php endif; ?></<?= $h ?>>
  <?php if (!empty($text)): ?><p><?= e($text) ?></p><?php endif; ?>
  <?php if (isset($body) && is_callable($body)) { $body(); } ?>
  <?php if (!empty($meta)): ?><p class="card__meta muted"><?= e($meta) ?></p><?php endif; ?>
</article>
