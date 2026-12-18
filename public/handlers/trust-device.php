<?php
/** IQSkool — POST /handlers/trust-device: a guardian trusts this browser for child sign-in (180-day device cookie). Step 0.7b */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent');
device_trust($user['id'], (string) ($_POST['label'] ?? ''));
flash('success', t('child.trusted', ['url' => url('/child-login')]));
redirect('/parent/devices');
