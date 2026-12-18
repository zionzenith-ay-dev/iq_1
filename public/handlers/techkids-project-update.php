<?php
/** IQSkool — POST /handlers/techkids-project-update: add, move or delete a card; finish or reopen a project. Roles: learner (Pro) · Step 1.3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$profile = current_learner_profile();
$id = (string) ($_POST['project'] ?? '');
$r = $profile && learner_has_tier($profile['id'], 'pro') ? tk_project_update($profile, $id, (string) ($_POST['action'] ?? ''), $_POST) : ['ok' => false, 'error' => t('learner.topic_locked')];
if (!$r['ok']) {
    flash('error', $r['error']);
}
redirect('/learn/techkids/project?id=' . rawurlencode($id) . '#board');
