<?php
/** IQSkool — POST /handlers/examprep-cbt-start: start (or resume) a timed mock for an exam. Roles: learner (Pro) · Step 2.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$exam = (string) ($_POST['exam'] ?? '');
$r = ep_cbt_start(current_learner_profile(), $exam, (string) ($_POST['scheduled'] ?? ''));
if (!$r['ok']) {
    flash('error', $r['error']);
    redirect('/learn/examprep/mocks?exam=' . rawurlencode($exam));
}
redirect('/learn/examprep/cbt?session=' . rawurlencode($r['id']));
