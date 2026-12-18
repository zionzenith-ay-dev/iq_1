<?php
/**
 * IQSkool — POST /handlers/job-post-create: post a vacancy (verified schools), close or reopen it, or shortlist,
 * decline or hire an applicant (action=status). Roles: school (admins) · Step 2.4
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('school');
$org = (string) ($_POST['org_id'] ?? '');
$back = '/school/teachers?org=' . rawurlencode($org) . '#vacancies';
if (($_POST['action'] ?? '') === 'status') {
    $ok = connect_job_status($user, $org, (string) ($_POST['job'] ?? ''), (string) ($_POST['status'] ?? ''), (string) ($_POST['application'] ?? ''));
    flash($ok ? 'success' : 'error', t($ok ? 'teach.jb_updated' : 'teach.jb_err_missing'));
    redirect($back);
}
$r = connect_job_post($user, $_POST);
if (!$r['ok']) {
    form_fail('job-post', $r['errors'], $_POST, $back);
}
flash('success', t('teach.jb_posted'));
redirect($back);
