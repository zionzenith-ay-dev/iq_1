<?php
/** IQSkool — POST /handlers/admin-broadcast: create (send now or schedule) or cancel a broadcast. Roles: admin · Step L.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('admin');
if (($_POST['action'] ?? '') === 'cancel') {
    admin_broadcast_cancel($staff, (string) ($_POST['id'] ?? ''));
    flash('success', t('admin.bc_cancelled'));
    redirect('/admin/broadcasts');
}
$r = admin_broadcast_create($staff, $_POST);
if (!$r['ok']) {
    form_fail('broadcast', $r['errors'], $_POST, '/admin/broadcasts');
}
flash('success', trim((string) ($_POST['when'] ?? '')) === '' ? t('admin.bc_saved_now', ['n' => $r['sent']]) : t('admin.bc_saved_later'));
redirect('/admin/broadcasts');
