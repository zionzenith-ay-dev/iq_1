<?php
/**
 * IQSkool — POST /handlers/affiliate-conversions-import: import a partner's conversions CSV (action=import, file up to
 * 1 MB) or mark its approved commission as paid (action=mark_paid). Roles: finance, admin · Step 2.7
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('finance', 'admin');
$partner = (string) ($_POST['partner'] ?? '');
if (($_POST['action'] ?? '') === 'mark_paid') {
    flash('success', t('admin.aff_marked_paid', ['n' => aff_mark_paid($staff, $partner)]));
    redirect('/finance/affiliates');
}
$f = $_FILES['file'] ?? null;
if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int) $f['size'] > 1048576 || !is_uploaded_file((string) $f['tmp_name'])) {
    flash('error', t('admin.aff_err_file'));
    redirect('/finance/affiliates#aff-import');
}
$r = aff_conversions_import($staff, $partner, (string) file_get_contents((string) $f['tmp_name']));
if (!$r['ok']) {
    flash('error', $r['error']);
} else {
    $_SESSION['aff_import'] = ['inserted' => $r['inserted'], 'updated' => $r['updated'], 'skipped' => $r['skipped']];
}
redirect('/finance/affiliates#aff-import');
