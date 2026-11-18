<?php
/** IQSkool — POST /handlers/cpd-enrol: start a booked EdNet course, or go to checkout to book it (3, 6 or 12 months). Step 2.4 / 0.9 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent', 'teacher', 'tutor', 'school');
$slug = (string) ($_POST['slug'] ?? '');
if (course_access_until($user['id'], $slug) === null) {   // courses are booked: send to checkout for 3, 6 or 12 months
    redirect('/checkout?type=course&slug=' . rawurlencode($slug) . '&months=' . (int) ($_POST['months'] ?? 3));
}
if (cpd_enroll($user, $slug)) {
    flash('success', t('cpd.enrolled'));
    redirect('/courses/lesson?slug=' . rawurlencode($slug) . '&m=0');
}
flash('error', t('cpd.not_found'));
redirect('/courses');
