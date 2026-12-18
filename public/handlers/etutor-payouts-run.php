<?php
/** IQSkool — POST /handlers/etutor-payouts-run: finance runs the monthly eTutor class payouts for a month (idempotent; also run by cron on the 1st). Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('finance', 'admin');
$period = etutor_period((string) ($_POST['period'] ?? ''));
$r = etutor_run_payouts($period);
audit('etutor.payouts_run', 'staff', $user['id'], 'period', null, ['period' => $period] + $r);
flash('success', t('etutor.payouts_ran', ['n' => $r['places'], 'amount' => format_money($r['paid_minor']), 'owed' => format_money($r['owed_back_minor'])]));
redirect('/finance/payouts');
