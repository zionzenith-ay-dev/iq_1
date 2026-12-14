<?php
/**
 * Light/dark theme switch (public header and dashboard top bar). theme.js shows it, flips <html data-theme> and saves
 * the choice in the iq_theme cookie, which the layouts read back (theme_attr()) so the next page opens in that theme.
 * Hidden without JavaScript: the site then simply follows the device setting. Vars: $class? (extra class)
 */
declare(strict_types=1);
?>
<button type="button" class="theme-toggle<?= isset($class) ? ' ' . e($class) : '' ?>" data-theme-toggle hidden
        data-label-dark="<?= e(t('common.nav.theme_dark')) ?>" data-label-light="<?= e(t('common.nav.theme_light')) ?>"
        aria-label="<?= e(t('common.nav.theme')) ?>" title="<?= e(t('common.nav.theme')) ?>">
  <span class="theme-toggle__icon theme-toggle__icon--moon" aria-hidden="true"><?= icon('moon') ?></span>
  <span class="theme-toggle__icon theme-toggle__icon--sun" aria-hidden="true"><?= icon('sun') ?></span>
</button>
