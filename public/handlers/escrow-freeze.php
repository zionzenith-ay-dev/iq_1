<?php
/** IQSkool — POST /handlers/escrow-freeze: finance freezes (nothing released) or unfreezes an escrow hold. Roles: finance, admin · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('finance', 'admin');
$freeze = ($_POST['freeze'] ?? '1') === '1';
$ok = escrow_freeze($user, (string) ($_POST['id'] ?? ''), $freeze);
flash($ok ? 'success' : 'error', t($ok ? ($freeze ? 'escrow.frozen_ok' : 'escrow.unfrozen_ok') : 'escrow.err_not_found'));
redirect('/finance/escrow');
