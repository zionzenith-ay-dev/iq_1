<?php
/** IQSkool — POST /handlers/invoice-download: download one of your receipts as an HTML file (print or save as PDF). Roles: signed-in adults · Step 0.9 · docs/billing.md */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$inv = empty($user['is_child']) ? billing_invoice($user['id'], (string) ($_POST['invoice'] ?? '')) : null;
if ($inv === null) {
    flash('error', t('billing.receipt_missing'));
    redirect('/account/billing');
}
header('Content-Type: text/html; charset=utf-8');
header('Content-Disposition: attachment; filename="iqskool-receipt-' . preg_replace('/[^A-Za-z0-9-]/', '', (string) $inv['number']) . '.html"');
header('Cache-Control: no-store');
echo billing_receipt_document($inv, (string) $user['name']);
