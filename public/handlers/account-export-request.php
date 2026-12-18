<?php
/** IQSkool — POST /handlers/account-export-request: download your data (JSON) — account, children, progress, consents, invoices. Roles: signed-in adults · Step 0.8 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
if (!empty($user['is_child']) || !rate_limit('export:' . $user['id'], 5, 3600)) {
    flash('error', t('account.too_many'));
    redirect('/account/privacy');
}
audit('account.exported', 'user', $user['id'], 'user', $user['id']);
header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="iqskool-data-' . gmdate('Y-m-d') . '.json"');
header('Cache-Control: no-store');
echo json_encode(account_export($user), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
