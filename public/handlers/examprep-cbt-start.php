<?php
/**
 * IQSkool — POST /handlers/examprep-cbt-start: start (or resume) a timed mock for an exam, at a difficulty level
 * (std, adv, genius, super-kid; PL-081), or the end-of-term mock (exam = term-<level>, term = 1–3, PL-086). Roles: learner (Pro) · Step 2.1
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$exam = (string) ($_POST['exam'] ?? '');
$r = ep_cbt_start(current_learner_profile(), $exam, (string) ($_POST['scheduled'] ?? ''), (string) ($_POST['difficulty'] ?? 'std'), (int) ($_POST['term'] ?? 0));
if (!$r['ok']) {
    flash('error', $r['error']);
    redirect(str_starts_with($exam, 'term-') ? '/learn/examprep' : '/learn/examprep/mocks?exam=' . rawurlencode($exam));
}
redirect('/learn/examprep/cbt?session=' . rawurlencode($r['id']));
