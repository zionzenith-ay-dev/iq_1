<?php
/** IQSkool — POST /handlers/examprep-cbt-save: save the current answer and flag, then move to another question or submit. Roles: learner (Pro) · Step 2.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$profile = current_learner_profile();
$id = (string) ($_POST['session'] ?? '');
$pos = (int) ($_POST['pos'] ?? 0);
$given = isset($_POST['a']) && $_POST['a'] !== '' ? (int) $_POST['a'] : null;
if ($profile === null) {
    redirect('/learn/examprep');
}
$open = ep_save_answer($profile, $id, $pos, $given, !empty($_POST['flag']));
if (!empty($_POST['submit']) || !$open) {
    ep_submit($profile, $id);
    redirect('/learn/examprep/report?session=' . rawurlencode($id));
}
redirect('/learn/examprep/cbt?session=' . rawurlencode($id) . '&q=' . max(0, (int) ($_POST['go'] ?? $pos)) . '#cbt');
