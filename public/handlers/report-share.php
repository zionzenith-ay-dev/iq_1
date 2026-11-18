<?php
/** IQSkool — POST /handlers/report-share: a guardian (or adult learner) creates a read-only report link. Step 1.5 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$profile = db_one('SELECT * FROM prf_learner_profiles WHERE id = ?', [(string) ($_POST['child'] ?? '')]);
if ($profile === null || !report_can_share($user, $profile)) {
    flash('error', t('report.cannot_share'));
    redirect(auth_home_path());
}
if (!rate_limit('report-share:' . $user['id'], 20, 3600)) {
    flash('error', t('auth.login.rate_limited'));
    redirect('/parent/reports');
}
$type = (string) ($_POST['type'] ?? 'study');
$days = (int) ($_POST['days'] ?? 30);
$token = report_share_create($user, $profile, $type, $days, (int) ($_POST['expires'] ?? 30), (string) ($_POST['note'] ?? ''));
$_SESSION['share_url'] = url('/report?t=' . $token);
redirect('/parent/reports?child=' . rawurlencode($profile['id']) . '&type=' . rawurlencode($type) . '&days=' . $days . '#share');
