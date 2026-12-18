<?php
/**
 * IQSkool — POST /handlers/content-save-draft: save a lesson, question or lab draft (kind=lesson|item|lab; id to edit),
 * add a skill (kind=skill) or link/unlink a prerequisite (kind=skill_link|skill_unlink). Roles: author · Step 1.1
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('author');
$kind = (string) ($_POST['kind'] ?? '');
$id = ($_POST['id'] ?? '') !== '' ? (string) $_POST['id'] : null;
$pages = ['lesson' => '/author/lessons', 'item' => '/author/items', 'lab' => '/author/labs'];
if (isset($pages[$kind])) {
    $r = match ($kind) {
        'lesson' => cnt_lesson_save($user, $_POST, $id), 'item' => cnt_item_save($user, $_POST, $id), default => cnt_lab_save($user, $_POST, $id)
    };
    if (!$r['ok']) {
        form_fail("cnt-$kind", $r['errors'], $_POST, $pages[$kind] . ($id ? '?id=' . rawurlencode($id) : '?new=1'));
    }
    flash('success', t('author.saved'));
    redirect($pages[$kind] . '?id=' . rawurlencode($r['id']));
}
$subject = (string) ($_POST['subject'] ?? '');
$back = '/author/skills?subject=' . rawurlencode($subject);
if ($kind === 'skill') {
    $r = cnt_skill_save($user, $_POST);
    if (!$r['ok']) {
        form_fail('cnt-skill', $r['errors'], $_POST, $back);
    }
    flash('success', t('author.skill_saved'));
} elseif ($kind === 'skill_link') {
    $err = cnt_skill_link($user, (string) ($_POST['skill'] ?? ''), (string) ($_POST['prerequisite'] ?? ''));
    flash($err === null ? 'success' : 'error', $err ?? t('author.linked'));
} elseif ($kind === 'skill_unlink') {
    cnt_skill_unlink($user, (string) ($_POST['skill'] ?? ''), (string) ($_POST['code'] ?? ''));
    flash('success', t('author.unlinked'));
}
redirect($back);
