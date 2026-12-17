<?php
/**
 * IQSkool — POST /handlers/admin-curriculum: the Curriculum manager's saves. action=topics saves term[code] (''|1–3)
 * and hidden[] for one subject; action=subject switches a subject on or off (active 0|1). Roles: admin · PL-081
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('admin');
$classes = curriculum_classes();
$key = (string) ($_POST['class'] ?? '');
$class = $classes[$key] ?? null;
$subject = (string) ($_POST['subject'] ?? '');
$back = '/admin/curriculum?' . http_build_query(['class' => $class === null ? '' : $key, 'subject' => $subject]);
if ($class === null || !preg_match('/^[a-z-]{2,60}$/', $subject)) {
    flash('error', t('curriculum.admin_error'));
    redirect('/admin/curriculum');
}
if (($_POST['action'] ?? '') === 'subject') {
    $ok = cur_subject_set_active($staff, $class['level'], $subject, ($_POST['active'] ?? '') === '1');
    flash($ok ? 'success' : 'error', $ok ? t('curriculum.admin_subject_saved') : t('curriculum.admin_error'));
} else {
    $terms = array_filter((array) ($_POST['term'] ?? []), 'is_string');
    $hidden = array_values(array_filter((array) ($_POST['hidden'] ?? []), 'is_string'));
    $ok = cur_topics_save($staff, $class['level'], $subject, $terms, $hidden);
    flash($ok ? 'success' : 'error', $ok ? t('curriculum.admin_saved') : t('curriculum.admin_error'));
}
redirect($back);
