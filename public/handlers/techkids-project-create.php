<?php
/** IQSkool — POST /handlers/techkids-project-create: start a project with starter cards. Roles: learner (Pro) · Step 1.3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$profile = current_learner_profile();
if ($profile === null || !learner_has_tier($profile['id'], 'pro')) {
    flash('error', t('learner.topic_locked'));
    redirect('/learn/techkids/project');
}
$r = tk_project_create($profile, $_POST);
if (!$r['ok']) {
    form_fail('tk-project', $r['errors'], $_POST, '/learn/techkids/project');
}
redirect('/learn/techkids/project?id=' . rawurlencode($r['id']) . '#board');
