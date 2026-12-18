<?php
/** IQSkool — POST /handlers/studymate-review-submit: mark a spaced-review set and move the cards between boxes. Roles: learner (Pro) · Step 1.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$r = sm_submit_review(current_learner_profile(), (array) ($_POST['a'] ?? []));
if (!$r['ok']) {
    flash('error', $r['error']);
} else {
    $_SESSION['sm_review'] = $r;
}
redirect('/learn/studymate/review#review');
