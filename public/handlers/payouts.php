<?php
/**
 * IQSkool — POST /handlers/payouts: finance approves pending payouts, sends approved ones through the payout provider
 * (a different person from the approver), downloads the bank file (manual provider) or marks a transfer batch paid.
 * Roles: finance, admin · Step 4.x · docs/paystack-integration.md §8–9
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('finance', 'admin');
switch ((string) ($_POST['action'] ?? '')) {
    case 'approve':
        flash('success', t('escrow.approved_n', ['n' => payouts_approve($user)]));
        break;
    case 'send':
        $r = payouts_send($user);
        flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('escrow.sent', ['n' => $r['sent'], 'amount' => format_money($r['amount']), 'skipped' => $r['skipped']]) : $r['error']);
        break;
    case 'bank_file':
        audit('payout.bank_file', 'staff', $user['id']);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="iqskool-payouts-' . gmdate('Ymd-His') . '.csv"');
        header('Cache-Control: no-store');
        echo payouts_bank_file();
        exit;
    case 'mark_paid':
        $ref = (string) ($_POST['ref'] ?? '');
        $n = payout_transfer_result($ref, 'success');
        audit('payout.marked_paid', 'staff', $user['id'], 'payout_batch', null, ['ref' => $ref, 'count' => $n]);
        flash($n > 0 ? 'success' : 'error', t($n > 0 ? 'escrow.marked_paid' : 'escrow.err_not_found'));
        break;
    default:
        flash('error', t('escrow.err_not_found'));
}
redirect('/finance/payouts#send');
