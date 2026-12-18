<?php
/**
 * IQSkool — POST /handlers/mentorship-request: ask a mentor (action=request), or accept, decline, end or complete a
 * mentorship. Roles: teacher · Step 2.4
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher');
$action = (string) ($_POST['action'] ?? '');
if ($action === 'request') {
    $mentor = (string) ($_POST['mentor'] ?? '');
    $r = connect_mentor_request($user, $mentor, (string) ($_POST['goals'] ?? ''));
    if (!$r['ok']) {
        form_fail('mentorship', ['goals' => $r['error']], $_POST, '/teach/mentoring?ask=' . rawurlencode($mentor) . '#mt-ask');
    }
    flash('success', t('teach.mt_sent'));
    redirect('/teach/mentoring');
}
$r = connect_mentorship_respond($user, (string) ($_POST['id'] ?? ''), $action, (float) ($_POST['hours'] ?? 0));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('teach.mt_done_' . $action) : $r['error']);
redirect('/teach/mentoring');
