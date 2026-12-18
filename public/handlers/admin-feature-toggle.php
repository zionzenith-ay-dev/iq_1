<?php
/** IQSkool — POST /handlers/admin-feature-toggle: switch a feature on or off and set its early-access organisations. Roles: admin · Step 0.10 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('admin');
$early = preg_split('/[\s,]+/', (string) ($_POST['early'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
$ok = admin_feature_save($staff, (string) ($_POST['code'] ?? ''), ($_POST['enabled'] ?? '') === '1', array_slice($early, 0, 200));
flash($ok ? 'success' : 'error', t($ok ? 'admin.feature_saved' : 'admin.feature_missing'));
redirect('/admin/features');
