<?php
/**
 * IQSkool — POST /handlers/kyc-submit: an educator submits their identity check for payouts (legal name, date of birth,
 * ID number and a photo or scan of the ID; the number and file are stored encrypted). Roles: tutor, teacher · Step 4.x
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('tutor', 'teacher');
$back = in_array($_POST['back'] ?? '', ['/tutor/payouts', '/teach/etutor'], true) ? (string) $_POST['back'] : '/tutor/payouts';
require_confirmed_email($back);
if (!rate_limit('kyc-submit:' . $user['id'], 5, 3600)) {
    flash('error', t('auth.login.rate_limited'));
    redirect($back . '#kyc');
}
$r = kyc_submit($user, $_POST, $_FILES['document'] ?? null);
if (!$r['ok']) {
    form_fail('kyc', $r['errors'], array_diff_key($_POST, ['id_number' => 1]), $back . '#kyc');
}
flash('success', t('kyc.submitted'));
redirect($back . '#kyc');
