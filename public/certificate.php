<?php
/**
 * IQSkool — printable certificate (/certificate?code=IQS-…): shows a signed EdNet course certificate and whether it
 * verifies. Public so holders can share it with employers. Roles: public · Step 2.4
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$code = strtoupper((string) ($_GET['code'] ?? ''));
$cert = str_starts_with($code, 'IQS-') ? cred_verify($code) : null;
if ($cert === null) {
    http_response_code(404);
}
public_page(['key' => 'certificate', 'title' => t('cpd.certificate') . ' | IQSkool', 'noindex' => true, 'css' => ['dashboard']], function () use ($cert, $code): void { ?>
<section class="section"><div class="container">
  <?php if ($cert === null): ?>
    <div class="prose"><h1><?= e(t('cpd.verify_invalid')) ?></h1><p><?= e(t('cpd.verify_not_found')) ?></p><p><a class="btn btn--primary" href="/verify-certificate"><?= e(t('cpd.verify_title')) ?></a></p></div>
  <?php else: ?>
    <p class="no-print"><span class="chip <?= $cert['valid'] ? 'chip--win' : 'chip--loss' ?>"><?= icon($cert['valid'] ? 'shield' : 'alert') ?> <?= e(t($cert['valid'] ? 'cpd.verify_valid' : 'cpd.verify_invalid')) ?></span>
      <button class="btn btn--secondary btn--sm" type="button" data-print><?= e(t('report.print')) ?></button></p>
    <article class="certificate">
      <p class="certificate__brand"><span class="brand__mark" aria-hidden="true">IQ</span> IQSkool EdNet</p>
      <p class="eyebrow"><?= e(t('cpd.certificate')) ?></p>
      <p><?= e(t('cpd.certifies')) ?></p>
      <h1 class="certificate__name"><?= e($cert['holder']) ?></h1>
      <p><?= e(t('cpd.has_completed')) ?></p>
      <h2 class="certificate__course"><?= e($cert['details']['course'] ?? $cert['title']) ?></h2>
      <p class="muted"><?= e(t('cpd.hours', ['n' => $cert['details']['cpd_hours'] ?? '—'])) ?> · <?= e(t('cpd.modules', ['n' => $cert['details']['modules'] ?? '—'])) ?> · <?= e(t('cpd.issued', ['date' => format_date(str_replace(['T', 'Z'], [' ', ''], (string) $cert['issued_at']))])) ?></p>
      <p class="certificate__code"><?= e(t('cpd.code')) ?>: <strong><?= e($code) ?></strong></p>
      <p class="muted"><?= e(t('cpd.verify_at', ['url' => url('/verify-certificate?code=' . $code)])) ?> · <?= e(t('cpd.signed')) ?></p>
    </article>
  <?php endif; ?>
</div></section>
<?php });
