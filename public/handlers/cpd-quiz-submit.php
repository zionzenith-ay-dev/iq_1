<?php
/** IQSkool — POST /handlers/cpd-quiz-submit: mark a lesson's quick check; completing all lessons issues a certificate. Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent', 'teacher', 'tutor', 'school');
$slug = (string) ($_POST['slug'] ?? '');
$m = (int) ($_POST['m'] ?? 0);
$result = cpd_submit_quiz($user, $slug, $m, (array) ($_POST['a'] ?? []));
if (!$result['ok']) {
    flash('error', $result['error']);
    redirect('/courses/course?slug=' . rawurlencode($slug));
}
$_SESSION['quiz_result'][$slug][$m] = $result;
redirect('/courses/lesson?slug=' . rawurlencode($slug) . '&m=' . $m . '#check');
