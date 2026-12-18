<?php
/**
 * IQSkool — POST /handlers/roster-import: a school administrator uploads a CSV roster (field roster, max 1 MB, org).
 * Learners are added with picture passwords; the one-time result (printable passwords and failed lines) is shown on
 * /school/roster-import. Roles: school (admins) · Step 1.7 · includes/school_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('school');
$org = (string) ($_POST['org'] ?? '');
$back = '/school/roster-import?org=' . rawurlencode($org);
$file = $_FILES['roster'] ?? null;
if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int) $file['size'] > 1048576 || (int) $file['size'] === 0) {
    flash('error', t('school.ri_bad_file'));
    redirect($back);
}
$parsed = school_roster_parse((string) file_get_contents((string) $file['tmp_name']));
if ($parsed['rows'] === []) {
    $_SESSION['roster_result'] = ['added' => [], 'failed' => $parsed['errors']];
    redirect($back);
}
$result = school_roster_import($user, $org, $parsed['rows']);
$result['failed'] = array_merge($parsed['errors'], $result['failed']);
$_SESSION['roster_result'] = $result;
flash('success', t('school.ri_done', ['added' => count($result['added'])]));
redirect($back);
