<?php
/**
 * IQSkool — POST /handlers/school-data: accept the data-processing agreement (action=dpa), or add, pause, resume or
 * delete a webhook (action=webhook_add|webhook_pause|webhook_resume|webhook_delete). Roles: school (admins) · Steps 2.5, 2.6
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('school');
$orgId = (string) ($_POST['org'] ?? '');
$back = '/school/data?org=' . rawurlencode($orgId);
$action = (string) ($_POST['action'] ?? '');
if ($action === 'dpa') {
    if (empty($_POST['agree'])) {
        form_fail('school-data', ['agree' => t('school.dt_err_agree')], $_POST, $back . '#dt-dpa');
    }
    $r = school_dpa_accept($user, $orgId, (string) ($_POST['role'] ?? ''));
    if (!$r['ok']) {
        form_fail('school-data', ['role' => $r['error']], $_POST, $back . '#dt-dpa');
    }
    flash('success', t('school.dt_dpa_thanks'));
    redirect($back);
}
if ($action === 'webhook_add') {
    $r = webhook_subscribe($user, $orgId, (string) ($_POST['url'] ?? ''), array_filter((array) ($_POST['events'] ?? []), 'is_string'));
    if (!$r['ok']) {
        form_fail('school-data', [str_contains($r['error'], 'event') ? 'events' : 'url' => $r['error']], $_POST, $back . '#dt-wh');
    }
    $_SESSION['webhook_secret'] = $r['secret'];
    flash('success', t('school.wh_added'));
    redirect($back . '#dt-wh');
}
if (str_starts_with($action, 'webhook_') && webhook_update($user, $orgId, (string) ($_POST['id'] ?? ''), substr($action, 8))) {
    flash('success', t('school.wh_updated'));
} else {
    flash('error', t('school.no_org'));
}
redirect($back . '#dt-wh');
