<?php
/** IQSkool — POST /handlers/job-apply: apply for a vacancy, or withdraw an application (action=withdraw). Roles: teacher · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher');
if (($_POST['action'] ?? '') === 'withdraw') {
    $ok = connect_application_withdraw($user, (string) ($_POST['id'] ?? ''));
    flash($ok ? 'success' : 'error', t($ok ? 'teach.jb_withdrawn' : 'teach.jb_err_missing'));
    redirect('/teach/jobs');
}
$job = (string) ($_POST['job'] ?? '');
$r = connect_job_apply($user, $job, (string) ($_POST['note'] ?? ''), array_filter((array) ($_POST['credentials'] ?? []), 'is_string'));
if (!$r['ok']) {
    form_fail('job-apply', ['note' => $r['error']], $_POST, '/teach/jobs?job=' . rawurlencode($job));
}
flash('success', t('teach.jb_sent'));
redirect('/teach/jobs');
