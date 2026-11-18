<?php /** Call-to-action band. Vars: $title, $text, $url?, $label? */ declare(strict_types=1);
$url ??= feature_on('auth.registration') ? '/register' : '/contact?topic=waitlist';
$label ??= feature_on('auth.registration') ? t('common.nav.start') : t('common.nav.waitlist'); ?>
<section class="cta-band">
  <div class="container cta-band__inner">
    <div><h2><?= e($title) ?></h2><p><?= e($text) ?></p></div>
    <a class="btn btn--light btn--lg" href="<?= e($url) ?>"><?= e($label) ?></a>
  </div>
</section>
