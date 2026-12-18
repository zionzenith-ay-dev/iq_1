<?php
/** IQSkool — POST /handlers/report-share-revoke: turn off a shared report link. Step 1.5 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
if (report_share_revoke($user, (string) ($_POST['id'] ?? ''))) {
    flash('success', t('report.revoked'));
}
$back = (string) ($_POST['back'] ?? '/parent/reports');
redirect(str_starts_with($back, '/parent/reports') ? $back . '#share' : '/parent/reports');
