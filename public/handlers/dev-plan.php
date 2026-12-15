<?php
/** IQSkool — POST /handlers/dev-plan: a mentor saves a mentee's strengths and focus, adds plan steps or moves a step's status (PL-071). Roles: tutor · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('tutor');
$sub = (string) ($_POST['sub'] ?? '');
$back = '/tutor/growth-plan?sub=' . rawurlencode($sub);
if (!rate_limit('dev-plan:' . $user['id'], 60, 600)) {
    flash('error', t('mentoring.too_many'));
    redirect($back);
}
$action = (string) ($_POST['action'] ?? '');
if ($action === 'profile') {
    $r = dev_plan_save_profile($user, $sub, $_POST);
    flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('mentoring.profile_saved') : $r['error']);
    redirect($back . '#profile');
}
if ($action === 'item_add') {
    $r = dev_plan_add_item($user, $sub, $_POST);
    flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('mentoring.item_added') : $r['error']);
    redirect($back . '#add');
}
if ($action === 'item_status') {
    $ok = dev_plan_item_status($user, (string) ($_POST['id'] ?? ''), (string) ($_POST['status'] ?? ''));
    flash($ok ? 'success' : 'error', $ok ? t('mentoring.item_saved') : t('mentoring.err_not_found'));
}
redirect($back);
