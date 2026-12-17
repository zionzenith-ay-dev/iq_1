<?php
/** IQSkool — POST /handlers/finance-transfer-account: add a direct-transfer account (op=add) or switch one on/off (op=on|off). Roles: finance, admin · PL-080 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('finance', 'admin');
$op = (string) ($_POST['op'] ?? '');
if ($op === 'on' || $op === 'off') {
    gp_transfer_account_toggle($staff, (string) ($_POST['id'] ?? ''), $op === 'on');
    flash('success', t('admin.fin_ta_saved'));
    redirect('/finance/transfer-accounts');
}
$r = gp_transfer_account_save($staff, $_POST);
if (!$r['ok']) {
    $keep = array_intersect_key($_POST, array_flip(['provider', 'currency', 'label', 'bank_name', 'account_name', 'routing_number', 'swift_code', 'bank_address', 'instructions']));
    form_fail('finance-transfer-account', ['account' => $r['error']], $keep, '/finance/transfer-accounts');
}
flash('success', t('admin.fin_ta_saved'));
redirect('/finance/transfer-accounts');
