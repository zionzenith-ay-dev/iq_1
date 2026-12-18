<?php
/** IQSkool — POST /handlers/admin-announcement: save (new or edit), end now, archive or restore an announcement. Roles: admin · Step 0.6 · PL-066 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('admin');
$action = (string) ($_POST['action'] ?? '');
$id = (string) ($_POST['id'] ?? '');
if ($action === 'end') {
    announcement_end($staff, $id);
    flash('success', t('admin.an_ended'));
    redirect('/admin/announcements');
}
if ($action === 'archive' || $action === 'restore') {
    announcement_set_archived($staff, $id, $action === 'archive');
    flash('success', t($action === 'archive' ? 'admin.an_archived' : 'admin.an_restored'));
    redirect('/admin/announcements');
}
$r = announcement_save($staff, $_POST);
if (!$r['ok']) {
    form_fail('announcement', $r['errors'], $_POST, '/admin/announcements' . ($id !== '' ? '?edit=' . rawurlencode($id) : '') . '#announcement-form');
}
flash('success', t('admin.an_saved'));
redirect('/admin/announcements');
