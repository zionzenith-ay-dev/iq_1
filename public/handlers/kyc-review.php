<?php
/** IQSkool — POST /handlers/kyc-review: finance verifies or rejects an educator's identity check (never their own; rejecting needs a reason). Roles: finance, admin · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('finance', 'admin');
$r = kyc_review($user, (string) ($_POST['user'] ?? ''), (string) ($_POST['decision'] ?? ''), (string) ($_POST['note'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('kyc.reviewed_' . ($_POST['decision'] === 'verify' ? 'verify' : 'reject')) : $r['error']);
redirect('/finance/kyc');
