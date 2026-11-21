<?php
/** IQSkool — POST /handlers/admin-data-request: erase an account whose grace period has ended (action=erase) or cancel its deletion (action=cancel). Roles: admin · Step L.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('admin');
$id = (string) ($_POST['id'] ?? '');
if (($_POST['action'] ?? '') === 'cancel') {
    $u = auth_find_user($id);
    if ($u !== null) {
        account_delete_cancel(['id' => $id]);
        audit('admin.deletion_cancelled', 'staff', $staff['id'], 'user', $id);
    }
    flash('success', t('admin.dr_cancelled'));
} else {
    $ok = account_erase($id, 'staff', $staff['id']);
    flash($ok ? 'success' : 'error', t($ok ? 'admin.dr_erased_ok' : 'admin.dr_erase_fail'));
}
redirect('/admin/data-requests');
