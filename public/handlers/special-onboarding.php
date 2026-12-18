<?php
/**
 * IQSkool — POST /handlers/special-onboarding (PL-075): the compulsory special-kid onboarding.
 *  - parents: action=request (child, needs, free times, concerns) or cancel (id)
 *  - specialists (approved mentors with the special-needs specialism): action=schedule (id, date, time, meeting_link) or
 *    complete (id, needs, evaluation, slots, per_week, minutes, track)
 * Spec: docs/billing.md §9f
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$action = (string) ($_POST['action'] ?? '');
if (in_array($action, ['schedule', 'complete'], true)) {
    $user = require_role('specialist');
    $id = (string) ($_POST['id'] ?? '');
    $r = $action === 'schedule' ? onboarding_schedule($user, $id, $_POST) : onboarding_complete($user, $id, $_POST);
    $back = '/specialist/onboarding#onb-' . substr($id, -8);
    if (!$r['ok']) {
        form_fail('onboarding-' . $id, $r['errors'], $_POST, $back);
    }
    flash('success', t($action === 'schedule' ? 'onboarding.scheduled_ok' : 'onboarding.completed_ok'));
    redirect($back);
}
$user = require_role('parent');
if ($action === 'cancel') {
    $done = onboarding_cancel($user, (string) ($_POST['id'] ?? ''));
    flash($done ? 'success' : 'error', t($done ? 'onboarding.cancelled_ok' : 'onboarding.err_missing'));
    redirect('/parent/etutoring#onboarding');
}
$r = onboarding_request($user, $_POST);
if (!$r['ok']) {
    form_fail('special-onboarding', $r['errors'], $_POST, '/parent/etutoring#onboarding');
}
flash('success', t('onboarding.requested_ok'));
redirect('/parent/etutoring#onboarding');
