<?php
/**
 * IQSkool — POST /handlers/portfolio-visibility: choose what shows in the portfolio (add or remove a finished project or
 * completed course) and who can see a project (private or also teachers). Roles: learner (Pro) · Step 1.3
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$profile = current_learner_profile();
if ($profile === null) {
    redirect('/learn/techkids/portfolio');
}
if (isset($_POST['project'])) {
    $id = (string) $_POST['project'];
    tk_project_update($profile, $id, 'visibility', $_POST);
    redirect('/learn/techkids/project?id=' . rawurlencode($id) . '#board');
}
$kind = in_array($_POST['kind'] ?? '', ['project', 'course'], true) ? (string) $_POST['kind'] : 'project';
tk_portfolio_change($profile, ($_POST['action'] ?? '') === 'remove' ? 'remove' : 'add', $kind, (string) ($_POST['ref'] ?? ''), (string) ($_POST['note'] ?? ''));
redirect('/learn/techkids/portfolio');
