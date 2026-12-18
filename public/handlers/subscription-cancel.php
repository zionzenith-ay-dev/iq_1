<?php
/**
 * IQSkool — POST /handlers/subscription-cancel: prepaid plans have nothing to cancel, so this switches renewal
 * reminders off for a plan period (action=stop) or back on (action=resume). Access runs to its end date either way.
 * Roles: guardians, adults · Step 0.9 · docs/billing.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$on = ($_POST['action'] ?? '') === 'resume';
$ok = empty($user['is_child']) && billing_reminders_set($user, (string) ($_POST['subscription'] ?? ''), $on);
flash($ok ? 'success' : 'error', t($ok ? ($on ? 'billing.reminders_resumed' : 'billing.reminders_stopped') : 'billing.change_invalid'));
redirect('/account/billing');
