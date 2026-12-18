<?php
/** IQSkool — POST /handlers/payout-account: an educator saves the bank account payouts go to (checked with the bank by name enquiry; the number is stored encrypted). Roles: tutor, teacher · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('tutor', 'teacher');
$back = in_array($_POST['back'] ?? '', ['/tutor/payouts', '/teach/etutor'], true) ? (string) $_POST['back'] : '/tutor/payouts';
require_confirmed_email($back);
if (!rate_limit('payout-account:' . $user['id'], 10, 3600)) {
    flash('error', t('auth.login.rate_limited'));
    redirect($back . '#bank');
}
$r = payout_account_save($user, (string) ($_POST['bank'] ?? ''), (string) ($_POST['account_number'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('escrow.bank_saved', ['name' => $r['name']]) : $r['error']);
redirect($back . '#bank');
