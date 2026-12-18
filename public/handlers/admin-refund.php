<?php
/**
 * IQSkool — POST /handlers/admin-refund: request a refund on an order (action=request), or approve / reject one that
 * someone else requested (action=approve|reject). Roles: finance, admin · Step 0.10 · docs/billing.md §8
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('finance', 'admin');
$action = (string) ($_POST['action'] ?? '');
if ($action === 'request') {
    $invoice = (string) ($_POST['invoice'] ?? '');
    $back = '/finance/orders?invoice=' . rawurlencode($invoice);
    $naira = trim((string) ($_POST['naira'] ?? ''));
    $r = ctype_digit($naira) ? billing_refund_request($staff, $invoice, (int) $naira * 100, (string) ($_POST['reason'] ?? ''))
                             : ['ok' => false, 'error' => t('admin.refund_amount', ['max' => format_money(billing_refundable($invoice))])];
    if (!$r['ok']) {
        form_fail('refund', ['naira' => $r['error']], $_POST, $back);
    }
    flash('success', t('admin.refund_requested_ok'));
    redirect($back);
}
$r = billing_refund_decide($staff, (string) ($_POST['refund'] ?? ''), $action === 'approve');
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t($r['status'] === 'processed' ? 'admin.refund_done' : 'admin.refund_rejected') : $r['error']);
redirect('/finance/refunds');
