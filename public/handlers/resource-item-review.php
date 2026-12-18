<?php
/** IQSkool — POST /handlers/resource-item-review: submit, approve (safety and privacy review), send back or retire a Resource Hub item. Roles: admin · Step 2.7 · SG-09 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('admin');
$ok = admin_rs_review($staff, (string) ($_POST['id'] ?? ''), (string) ($_POST['decision'] ?? ''));
flash($ok ? 'success' : 'error', t($ok ? 'admin.rs_reviewed_ok' : 'admin.rs_review_fail'));
redirect('/admin/resource-hub');
