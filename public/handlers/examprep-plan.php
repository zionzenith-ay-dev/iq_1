<?php
/**
 * IQSkool — POST /handlers/examprep-plan: set or clear the date of the learner's next mock attempt for an exam
 * (date = Y-m-d, or clear=1), with the level they plan to sit. Roles: learner · PL-081 · ep_plan_set()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$profile = current_learner_profile();
$exam = (string) ($_POST['exam'] ?? '');
$return = (string) ($_POST['return'] ?? '');
$back = preg_match('~^/learn/examprep(/mocks\?exam=[a-z0-9-]+)?$~', $return) ? $return : '/learn/examprep';
if ($profile === null) {
    redirect('/learn');
}
$clear = ($_POST['clear'] ?? '') === '1';
$r = ep_plan_set($profile, $exam, $clear ? '' : (string) ($_POST['date'] ?? ''), (string) ($_POST['difficulty'] ?? 'std'));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t($clear ? 'examprep.set_date_cleared' : 'examprep.set_date_saved') : $r['error']);
redirect($back);
