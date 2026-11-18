<?php
/** IQSkool — POST /handlers/device-revoke: a guardian removes a trusted device (children can no longer sign in on it). Step 0.7b */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent');
if (device_revoke($user['id'], (string) ($_POST['id'] ?? ''))) {
    flash('success', t('child.revoked'));
}
redirect('/parent/devices');
