<?php
/** IQSkool — POST /handlers/escrow-dispute: the family raises a problem with a delivered class before it is released to the educator. Roles: parent · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent');
$r = escrow_dispute($user, (string) ($_POST['id'] ?? ''), (string) ($_POST['reason'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('escrow.disputed') : $r['error']);
redirect('/parent/escrow');
