<?php
/**
 * IQSkool — POST /handlers/studybox: My Studybox actions (PL-080). Planner (plan_add, plan_set, plan_delete), My Diary
 * (diary_add, diary_achieve, diary_delete), Capacity Builder (cap_add, cap_update, cap_delete) and the Study Forum
 * (forum_post, held for a moderator). Every change is limited to the signed-in learner's own rows. Roles: learner (Pro) · Step 1.2
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
$profile = current_learner_profile();
$op = (string) ($_POST['op'] ?? '');
$tab = match (true) {
    str_starts_with($op, 'diary_') => 'diary',
    str_starts_with($op, 'cap_') => 'capacity',
    str_starts_with($op, 'forum_') => 'forum',
    default => 'planner',
};
$back = '/learn/studybox?tab=' . $tab;
$week = (string) ($_POST['week'] ?? '');
if ($tab === 'planner' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $week)) {
    $back .= '&week=' . $week;
}
if ($profile === null || !learner_has_tier($profile['id'], 'pro')) {
    flash('error', t('learner.no_profile'));
    redirect('/learn/studymate');
}
$level = sm_learner_level($profile);
$id = (string) ($_POST['id'] ?? '');

$r = match ($op) {
    'plan_add' => sb_plan_add($profile, $level, $_POST),
    'plan_set' => ['ok' => sb_plan_set($profile, $id, (string) ($_POST['status'] ?? ''))],
    'plan_delete' => (function () use ($profile, $id) {
        sb_plan_delete($profile, $id);
        return ['ok' => true];
    })(),
    'diary_add' => sb_diary_add($profile, $_POST),
    'diary_achieve' => (function () use ($profile, $id) {
        sb_diary_achieve($profile, $id, ($_POST['achieved'] ?? '') === '1');
        return ['ok' => true];
    })(),
    'diary_delete' => (function () use ($profile, $id) {
        sb_diary_delete($profile, $id);
        return ['ok' => true];
    })(),
    'cap_add' => sb_capacity_add($profile, $_POST),
    'cap_update' => (function () use ($profile, $id) {
        sb_capacity_update($profile, $id, (int) ($_POST['pct'] ?? 0), (string) ($_POST['next_step'] ?? ''));
        return ['ok' => true];
    })(),
    'cap_delete' => (function () use ($profile, $id) {
        sb_capacity_delete($profile, $id);
        return ['ok' => true];
    })(),
    'forum_post' => sb_forum_post($profile, $level, $_POST),
    default => ['ok' => false, 'error' => t('studybox.err_kind')],
};

if (!$r['ok']) {
    if (in_array($op, ['plan_add', 'diary_add', 'forum_post'], true)) {
        form_fail('studybox', [$r['error'] ?? t('studybox.err_kind')], $_POST, $back);
    }
    flash('error', $r['error'] ?? t('studybox.err_kind'));
    redirect($back);
}
flash('success', t($op === 'forum_post' ? 'studybox.forum_sent' : 'studybox.saved'));
redirect($back);
