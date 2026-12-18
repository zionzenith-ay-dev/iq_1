<?php
/**
 * IQSkool — POST /handlers/report-comment-approve: draft comments for learners who have none (action=draft), or save /
 * approve one learner's comment. Roles: teacher · Step 2.4
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher');
$classId = (string) ($_POST['class'] ?? '');
$term = preg_match('#^\d{4}/\d{2} T[123]$#', (string) ($_POST['term'] ?? '')) ? (string) $_POST['term'] : ws_term();
$back = '/teach/report-comments?class=' . rawurlencode($classId) . '&term=' . rawurlencode($term);
$action = (string) ($_POST['action'] ?? 'save');
if ($action === 'draft') {
    $data = ws_report_comments($user, $classId, $term, true);
    flash($data === null ? 'error' : 'success', $data === null ? t('classroom.err_class') : t('teach.cm_drafted'));
    redirect($back);
}
$r = ws_comment_save($user, $classId, (string) ($_POST['learner'] ?? ''), $term, (string) ($_POST['text'] ?? ''), $action === 'approve');
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t($action === 'approve' ? 'teach.cm_approved_done' : 'teach.cm_saved') : $r['error']);
redirect($back);
