<?php
/**
 * IQSkool — POST /handlers/school-staff: school administration actions. action=invite (email, role), cancel (invite),
 * remove (user, role), archive_class (class). Field org on every action. Roles: school (admins) · Step 1.7 ·
 * includes/school_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('school');
$org = (string) ($_POST['org'] ?? '');
$action = (string) ($_POST['action'] ?? '');
switch ($action) {
    case 'invite':
        $r = school_invite($user, $org, $_POST);
        if (!$r['ok']) {
            form_fail('school-invite', $r['errors'], $_POST, '/school/teachers?org=' . rawurlencode($org));
        }
        flash('success', t('school.st_sent'));
        redirect('/school/teachers?org=' . rawurlencode($org));
        // no break
    case 'cancel':
        school_invite_cancel($user, $org, (string) ($_POST['invite'] ?? ''));
        flash('success', t('school.st_cancelled'));
        redirect('/school/teachers?org=' . rawurlencode($org));
        // no break
    case 'remove':
        $ok = school_staff_remove($user, $org, (string) ($_POST['user'] ?? ''), (string) ($_POST['role'] ?? ''));
        flash($ok ? 'success' : 'error', t($ok ? 'school.st_removed' : 'school.st_remove_failed'));
        redirect('/school/teachers?org=' . rawurlencode($org));
        // no break
    case 'archive_class':
        $ok = school_class_archive($user, $org, (string) ($_POST['class'] ?? ''));
        flash($ok ? 'success' : 'error', t($ok ? 'school.cl_archived' : 'school.err_not_admin'));
        redirect('/school/classes?org=' . rawurlencode($org));
}
redirect('/school');
