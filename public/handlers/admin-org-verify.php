<?php
/** IQSkool — POST /handlers/admin-org-verify: verify a school, club or tutor organisation (or remove verification). Roles: admin · Step 0.10 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('admin');
$on = ($_POST['verified'] ?? '') === '1';
$ok = org_set_verified($staff, (string) ($_POST['id'] ?? ''), $on);
flash($ok ? 'success' : 'error', t($ok ? ($on ? 'admin.org_verified' : 'admin.org_unverified') : 'admin.org_missing'));
redirect('/admin/orgs');
