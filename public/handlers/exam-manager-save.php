<?php
/**
 * IQSkool — POST /handlers/exam-manager-save: save an exam's details (action=exam), save a mock blueprint
 * (action=blueprint) or return to the default blueprint (action=reset). Roles: exam-manager · Step 2.1
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('exam-manager');
$code = (string) ($_POST['code'] ?? '');
$action = (string) ($_POST['action'] ?? '');
if ($action === 'exam') {
    $r = em_exam_save($staff, $code, $_POST);
    if (!$r['ok']) {
        form_fail('exam-manager', $r['errors'], $_POST, '/exam-manager/exams?code=' . rawurlencode($code) . '#em-edit');
    }
    flash('success', t('examprep.em_saved'));
    redirect('/exam-manager/exams');
}
if ($action === 'reset') {
    em_blueprint_reset($staff, $code);
    flash('success', t('examprep.em_bp_reset_done'));
    redirect('/exam-manager/blueprints?exam=' . rawurlencode($code));
}
$r = em_blueprint_save($staff, $code, $_POST);
if (!$r['ok']) {
    form_fail('blueprint', $r['errors'], $_POST, '/exam-manager/blueprints?exam=' . rawurlencode($code) . '#bp-form');
}
flash('success', t('examprep.em_bp_saved'));
redirect('/exam-manager/blueprints?exam=' . rawurlencode($code));
