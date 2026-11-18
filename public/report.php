<?php
/**
 * IQSkool — public read-only shared report (/report?t=…). Opened from a link a guardian created; shows first name and
 * age band only; noindex; expires; can be turned off. Roles: public (link holder) · Step 1.5
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
$share = report_share_open((string) ($_GET['t'] ?? ''));
$report = null;
if ($share !== null) {
    $profile = db_one("SELECT * FROM prf_learner_profiles WHERE id = ? AND status = 'active'", [$share['learner_id']]);
    $report = $profile ? report_build($share['report_type'], $profile, (int) $share['period_days']) : null;
}
if ($report === null) {
    http_response_code(404);
}
public_page(['key' => 'shared-report', 'title' => t('report.shared_title') . ' | IQSkool', 'noindex' => true, 'css' => ['dashboard']], function () use ($report): void { ?>
<section class="section"><div class="container">
  <?php if ($report === null): ?>
    <div class="prose"><h1><?= e(t('report.shared_title')) ?></h1><p class="lead"><?= e(t('report.shared_invalid')) ?></p>
      <p><a class="btn btn--primary" href="/"><?= e(t('report.shared_cta')) ?></a></p></div>
  <?php else: ?>
    <p class="alert"><?= icon('shield') ?> <?= e(t('report.shared_by')) ?></p>
    <div class="panel report-public"><?php view('partials/report', ['report' => $report, 'public' => true]); ?></div>
  <?php endif; ?>
</div></section>
<?php });
