<?php
/**
 * IQSkool — POST /handlers/support-reply: reply to a ticket (emailed) or add an internal note, and set its status;
 * or resend a verification email (action=resend_verification). Roles: support · Step 0.10
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('support');
if (($_POST['action'] ?? '') === 'resend_verification') {
    $ok = sup_resend_verification($staff, (string) ($_POST['user'] ?? ''));
    flash($ok ? 'success' : 'error', t($ok ? 'support.resent' : 'support.resend_failed'));
    redirect('/support/users?q=' . rawurlencode((string) ($_POST['q'] ?? '')));
}
$id = (string) ($_POST['ticket'] ?? '');
$internal = ($_POST['internal'] ?? '') === '1';
$body = trim((string) ($_POST['body'] ?? ''));
$macro = (string) ($_POST['macro'] ?? '');
if ($body === '' && in_array($macro, SUP_MACROS, true)) {
    $body = t('support.macros.' . $macro);
}
$r = sup_reply($staff, $id, $body, $internal, (string) ($_POST['status'] ?? ''));
if (!$r['ok']) {
    flash('error', $r['error']);
} else {
    flash('success', t($internal ? 'support.noted' : ($r['emailed'] ? 'support.replied' : 'support.not_emailed')));
}
redirect('/support?id=' . rawurlencode($id));
