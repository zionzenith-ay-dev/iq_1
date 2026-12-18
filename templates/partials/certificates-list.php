<?php
/** The signed-in user's certificates and CPD hours. Vars: $user */
declare(strict_types=1);
$certs = cred_for_user($user['id']);
?>
<section class="panel panel--hero">
  <div><h2 class="panel__title"><?= e(t('cpd.achievements')) ?></h2></div>
  <div class="stats stats--small hero-stats">
    <div class="stat"><p class="stat__label"><?= e(t('cpd.my_certificates')) ?></p><p class="stat__value"><?= e(count($certs)) ?></p></div>
    <div class="stat"><p class="stat__label"><?= e(t('cpd.my_hours')) ?></p><p class="stat__value"><?= e(rtrim(rtrim(number_format(cpd_hours($user['id']), 1), '0'), '.')) ?></p></div>
  </div>
</section>
<?php if ($certs === []): ?>
  <section class="panel panel--empty"><?= icon('medal', 'panel__empty-icon') ?><p><?= e(t('cpd.no_certificates')) ?></p><a class="btn btn--primary" href="/courses"><?= e(t('cpd.browse')) ?></a></section>
<?php endif; ?>
<ul class="list-plain"><?php foreach ($certs as $c): ?>
  <li class="row-card"><span><?= icon('medal') ?> <strong><?= e($c['title']) ?></strong><br><small class="muted"><?= e(format_date($c['issued_at'])) ?> · <?= e($c['verification_code']) ?><?= $c['hours'] ? ' · ' . e(t('cpd.hours', ['n' => $c['hours']])) : '' ?></small></span>
    <a class="btn btn--secondary btn--sm" href="/certificate?code=<?= e($c['verification_code']) ?>"><?= e(t('cpd.view_certificate')) ?></a></li>
<?php endforeach; ?></ul>
