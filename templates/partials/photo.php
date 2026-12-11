<?php
/**
 * Photo with a local fallback: if the photo cannot load (offline, blocked or removed), app.js swaps in $fallback.
 * Vars: $src, $fallback, $alt ('' when decorative), $width?, $height?, $lazy? (default true), $class?
 */
declare(strict_types=1);
$remote = preg_match('#^https?://#', $src) === 1;
?>
<img<?= isset($class) ? ' class="' . e($class) . '"' : '' ?> src="<?= e($src) ?>" width="<?= (int) ($width ?? 600) ?>" height="<?= (int) ($height ?? 400) ?>" alt="<?= e($alt) ?>"<?= ($lazy ?? true) ? ' loading="lazy"' : '' ?> decoding="async"<?= $remote ? ' referrerpolicy="no-referrer"' : '' ?><?= $fallback !== $src ? ' data-fallback="' . e($fallback) . '"' : '' ?>>
