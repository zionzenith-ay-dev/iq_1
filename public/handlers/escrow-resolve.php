<?php
/** IQSkool — POST /handlers/escrow-resolve: finance resolves a disputed class — release it to the educator or refund it to the family. Roles: finance, admin · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('finance', 'admin');
$r = escrow_resolve($user, (string) ($_POST['id'] ?? ''), (string) ($_POST['decision'] ?? ''), (string) ($_POST['note'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('escrow.resolved_ok') : $r['error']);
redirect('/finance/escrow#disputes');
