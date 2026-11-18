<?php
/** IQSkool — POST /handlers/royalties-run: finance calculates tutor-subject royalties for a month (idempotent). Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('finance', 'admin');
$period = preg_match('/^\d{4}-\d{2}$/', (string) ($_POST['period'] ?? '')) ? (string) $_POST['period'] : gmdate('Y-m');
$r = market_run_royalties($period);
audit('market.royalties_run', 'staff', $user['id'], 'period', null, ['period' => $period, 'lines' => $r['lines'], 'total' => $r['total_minor']]);
flash('success', t('market.ran', ['n' => $r['lines'], 'amount' => format_money($r['total_minor'])]));
redirect('/finance/payouts');
