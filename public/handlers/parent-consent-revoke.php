<?php
/**
 * IQSkool — POST /handlers/parent-consent-revoke: a parent withdraws one consent for their child (field: id). The
 * feature switches off at once; withdrawing account consent pauses the child's access. Recorded in the consent trail.
 * Roles: parent · Step 1.5 · includes/parent_functions.php parent_consent_withdraw()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent');
$ok = parent_consent_withdraw($user, (string) ($_POST['id'] ?? ''));
flash($ok ? 'success' : 'error', t($ok ? 'parent.cn_done' : 'parent.cn_failed'));
redirect('/parent/consent');
