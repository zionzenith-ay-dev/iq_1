<?php
/** IQSkool — POST /handlers/techkids-quiz-submit: mark a TechKids module quiz (2 of 3 passes). Roles: learner · Step 1.3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$slug = (string) ($_POST['slug'] ?? '');
$m = (int) ($_POST['m'] ?? 0);
$r = techkids_submit_quiz(current_learner_profile(), $slug, $m, (array) ($_POST['a'] ?? []));
if (!$r['ok']) {
    flash('error', $r['error']);
    redirect('/learn/techkids/course?slug=' . rawurlencode($slug) . (techkids_course($slug) ? '&m=' . $m : ''));
}
$_SESSION['tk_result'][$slug][$m] = $r;
redirect('/learn/techkids/course?slug=' . rawurlencode($slug) . '&m=' . $m . '#quiz');
