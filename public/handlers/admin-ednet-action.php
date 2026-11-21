<?php
/** IQSkool — POST /handlers/admin-ednet-action: set a CPD course's status, revoke a credential, or publish/remove an educator resource. Roles: admin · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('admin');
$ok = match ((string) ($_POST['action'] ?? '')) {
    'course_status' => admin_ednet_course_status($staff, (string) ($_POST['slug'] ?? ''), (string) ($_POST['status'] ?? '')),
    'credential_revoke' => admin_ednet_credential_revoke($staff, (string) ($_POST['id'] ?? ''), (string) ($_POST['reason'] ?? '')),
    'resource_status' => admin_ednet_resource_status($staff, (string) ($_POST['id'] ?? ''), (string) ($_POST['status'] ?? '')),
    default => false,
};
flash($ok ? 'success' : 'error', t($ok ? 'admin.en_saved' : 'admin.en_failed'));
redirect('/admin/ednet');
