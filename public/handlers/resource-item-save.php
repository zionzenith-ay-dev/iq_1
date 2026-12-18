<?php
/** IQSkool — POST /handlers/resource-item-save: create or edit a Resource Hub item (edits to a published item send it back for review). Roles: admin · Step 2.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('admin');
$id = ($_POST['id'] ?? '') !== '' ? (string) $_POST['id'] : null;
$r = admin_rs_item_save($staff, $_POST, $id);
if (!$r['ok']) {
    form_fail('rs-item', $r['errors'], $_POST, $id ? '/admin/resource-hub?edit=' . rawurlencode($id) : '/admin/resource-hub?new=1');
}
flash('success', t('admin.rs_saved'));
redirect('/admin/resource-hub?edit=' . rawurlencode($r['id']));
