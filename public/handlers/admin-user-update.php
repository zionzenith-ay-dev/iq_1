<?php
/** IQSkool — POST /handlers/admin-user-update: lock or unlock an account, grant or remove a staff role. Roles: admin · Step 0.10 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('admin');
$id = (string) ($_POST['id'] ?? '');
$r = admin_user_update($staff, $id, (string) ($_POST['action'] ?? ''), (string) ($_POST['role'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('admin.saved') : $r['error']);
redirect('/admin/users?id=' . rawurlencode($id));
