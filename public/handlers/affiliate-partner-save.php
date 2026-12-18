<?php
/** IQSkool — POST /handlers/affiliate-partner-save: create or update an affiliate partner. Roles: finance, admin · Step 2.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('finance', 'admin');
$r = aff_partner_save($staff, $_POST);
if (!$r['ok']) {
    form_fail('affiliate-partner', $r['errors'], $_POST, '/finance/affiliates' . (($_POST['id'] ?? '') !== '' ? '?partner=' . rawurlencode((string) $_POST['id']) : '') . '#aff-form');
}
flash('success', t('admin.aff_saved'));
redirect('/finance/affiliates');
