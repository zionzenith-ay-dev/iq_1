<?php
/** IQSkool — POST /handlers/kyc-document: finance downloads an educator's ID document (decrypted on the fly; every view audited). Roles: finance, admin · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('finance', 'admin');
$doc = kyc_document($user, (string) ($_POST['user'] ?? ''));
if ($doc === null) {
    flash('error', t('kyc.err_no_document'));
    redirect('/finance/kyc');
}
[$mime, $bytes, $ext] = $doc;
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="kyc-document.' . $ext . '"');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
echo $bytes;
