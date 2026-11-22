<?php
/**
 * IQSkool — POST /handlers/school-invite-answer: accept or decline a school's staff invitation sent to the signed-in
 * user's email (fields: invite, answer=accept|decline). Accepting adds the role and opens that dashboard.
 * Roles: any signed-in adult · Step 1.7 · includes/school_functions.php school_invite_answer()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
if (!empty($user['is_child'])) {
    redirect('/learn');
}
$accept = ($_POST['answer'] ?? '') === 'accept';
$invites = array_column(school_invitations_for($user), null, 'id');
$inv = $invites[(string) ($_POST['invite'] ?? '')] ?? null;
if ($inv === null || !school_invite_answer($user, (string) $inv['id'], $accept)) {
    flash('error', t('school.inv_missing'));
    redirect('/account/profile');
}
if ($accept) {
    auth_refresh_roles($user['id']);
}
flash('success', $accept ? t('school.inv_accepted', ['school' => $inv['org_name']]) : t('school.inv_declined'));
redirect($accept ? ($inv['role'] === 'school_admin' ? '/school' : '/teach') : '/account/profile');
