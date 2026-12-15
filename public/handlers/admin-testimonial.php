<?php
/** IQSkool — POST /handlers/admin-testimonial: save (new or edit), archive or restore a testimonial. Roles: admin · Step 0.6 · PL-070 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('admin');
$action = (string) ($_POST['action'] ?? '');
$id = (string) ($_POST['id'] ?? '');
if ($action === 'archive' || $action === 'restore') {
    testimonial_set_archived($staff, $id, $action === 'archive');
    flash('success', t($action === 'archive' ? 'admin.ts_archived' : 'admin.ts_restored'));
    redirect('/admin/testimonials');
}
$r = testimonial_save($staff, $_POST);
if (!$r['ok']) {
    form_fail('testimonial', $r['errors'], $_POST, '/admin/testimonials' . ($id !== '' ? '?edit=' . rawurlencode($id) : '') . '#testimonial-form');
}
flash('success', t('admin.ts_saved'));
redirect('/admin/testimonials');
