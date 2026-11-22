<?php
/** IQSkool — POST /handlers/finance-invoice: record a bank transfer against a school invoice (action=paid) or void it (action=void). Roles: finance, admin · Step 2.5 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('finance', 'admin');
$invoice = (string) ($_POST['invoice'] ?? '');
$r = ($_POST['action'] ?? '') === 'void' ? finance_invoice_void($staff, $invoice, (string) ($_POST['reason'] ?? ''))
                                          : finance_invoice_mark_paid($staff, $invoice, (string) ($_POST['bank_ref'] ?? ''));
if (!$r['ok']) {
    form_fail('finance-invoice', ['invoice' => $r['error']], [], '/finance/invoices');
}
flash('success', t(($_POST['action'] ?? '') === 'void' ? 'admin.fin_inv_voided' : 'admin.fin_inv_paid_done'));
redirect('/finance/invoices');
