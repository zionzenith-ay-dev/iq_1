<?php
/**
 * Button or button-styled link. Vars: $label, $href? (renders <a>), $variant? ('primary'|'secondary'|'ghost'|'light',
 * default primary), $size? ('sm'|'lg'), $type? ('button'|'submit', default submit for <button>), $name?, $value?,
 * $disabled?, $block? (full width), $icon? (icon name from the sprite, shown before the label), $external? (new tab, safe rel). Step 0.5
 */
declare(strict_types=1);
$variant = in_array($variant ?? 'primary', ['primary', 'secondary', 'ghost', 'light'], true) ? ($variant ?? 'primary') : 'primary';
$class = 'btn btn--' . $variant . (in_array($size ?? '', ['sm', 'lg'], true) ? ' btn--' . $size : '') . (!empty($block) ? ' btn--block' : '');
$inner = (!empty($icon) ? icon((string) $icon) . ' ' : '') . e($label);
if (!empty($href)): ?>
<a class="<?= e($class) ?>" href="<?= e($href) ?>"<?= !empty($external) ? ' target="_blank" rel="noopener noreferrer"' : '' ?><?= !empty($disabled) ? ' aria-disabled="true" tabindex="-1"' : '' ?>><?= $inner ?></a>
<?php else: ?>
<button class="<?= e($class) ?>" type="<?= e(in_array($type ?? 'submit', ['button', 'submit', 'reset'], true) ? ($type ?? 'submit') : 'submit') ?>"<?= isset($name) ? ' name="' . e($name) . '"' : '' ?><?= isset($value) ? ' value="' . e($value) . '"' : '' ?><?= !empty($disabled) ? ' disabled' : '' ?>><?= $inner ?></button>
<?php endif;
