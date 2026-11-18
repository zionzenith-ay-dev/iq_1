<?php
/**
 * IQSkool — layout for sign-in, registration and account-recovery pages: form card + reassurance panel.
 * Vars: $body (callable that prints the card content), $aside ('default'|'none')
 */
declare(strict_types=1);
?>
<section class="auth">
  <div class="container auth__grid<?= $aside === 'none' ? ' auth__grid--single' : '' ?>">
    <div class="auth__card"><?php $body(); ?></div>
    <?php if ($aside !== 'none'): ?>
      <aside class="auth__aside" aria-label="<?= e(t('auth.aside.label')) ?>">
        <p class="eyebrow"><?= e(t('common.brand')) ?></p>
        <h2><?= e(t('auth.aside.title')) ?></h2>
        <ul class="auth__points">
          <?php foreach (t_list('auth.aside.points') as $p): ?><li><?= icon('check') ?><span><?= e($p) ?></span></li><?php endforeach; ?>
        </ul>
        <p class="auth__modules">
          <?php foreach (site_modules() as $code => $m): ?><span class="module-dot module-dot--<?= e($m['color']) ?>" title="<?= e(t("common.modules.$code.name")) ?>" aria-hidden="true"><?= e($m['icon']) ?></span><?php endforeach; ?>
        </p>
      </aside>
    <?php endif; ?>
  </div>
</section>
