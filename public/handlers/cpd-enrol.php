<?php
/** IQSkool — POST /handlers/cpd-enrol: enrol in an EdNet course (free during the pilot; plan entitlements in step 0.9). Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent', 'teacher', 'tutor', 'school');
$slug = (string) ($_POST['slug'] ?? '');
if (cpd_enroll($user, $slug)) {
    flash('success', t('cpd.enrolled'));
    redirect('/courses/lesson?slug=' . rawurlencode($slug) . '&m=0');
}
flash('error', t('cpd.not_found'));
redirect('/courses');
