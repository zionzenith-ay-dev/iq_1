<?php
/** IQSkool — POST /handlers/escrow-run: finance runs the escrow job now (release classes past the dispute window, close finished holds and refund what was not delivered). Roles: finance, admin · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('finance', 'admin');
$r = escrow_run();
mentoring_end_due();
audit('escrow.run', 'staff', $user['id'], null, null, $r);
flash('success', t('escrow.ran', ['n' => $r['released'], 'closed' => $r['closed'], 'amount' => format_money($r['refunded_minor'])]));
redirect('/finance/escrow');
