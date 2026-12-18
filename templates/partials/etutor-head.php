<?php
/**
 * eTutoring header band (PL-086): this month's eTutoring numbers and tabs, for learners, families and educators.
 * Vars: $role (learner|parent|teach), $active (tab key), $learnerIds? (learner and parent), $educatorId? (teach),
 *       $title?, $lead?
 */
declare(strict_types=1);
$s = etutor_head_stats($role === 'teach' ? (string) $educatorId : null, $learnerIds ?? []);
if ($role === 'teach') {
    $stats = [[t('etutor.head_stat_students'), $s['students']], [t('etutor.head_stat_open'), $s['classes']],
              [t('etutor.head_stat_month'), $s['lessons']], [t('etutor.head_stat_delivered'), $s['delivered']]];
    $tabs = [['hub', '/teach/etutor', 'video', t('etutor.head_tab_hub')], ['students', '/teach/etutor#et-students', 'users', t('etutor.head_tab_students')],
             ['classroom', '/teach/etutor/classroom', 'calendar', t('etutor.head_tab_classroom')], ['classes', '/teach/etutor#et-classes', 'layers', t('etutor.head_tab_classes')]];
} else {
    $stats = [[t('etutor.head_stat_educators'), $s['educators']], [t('etutor.head_stat_classes'), $s['classes']],
              [t('etutor.head_stat_month'), $s['lessons']], [t('etutor.head_stat_upcoming'), $s['upcoming']]];
    $tabs = $role === 'parent'
        ? [['classes', '/parent/etutoring', 'video', t('etutor.head_tab_classes')], ['find', '/parent/etutoring#find', 'search', t('etutor.head_tab_find')],
           ['specialists', '/parent/etutoring#specialists', 'heart', t('etutor.head_tab_specialists')]]
        : [['classes', '/learn/etutoring', 'video', t('etutor.head_tab_classes')], ['lessons', '/learn/etutoring#et-lessons', 'calendar', t('etutor.head_tab_lessons')],
           ['subjects', '/learn/studymate/tutor-subjects', 'star', t('etutor.head_tab_subjects')]];
}
view('partials/mod-head', ['theme' => 'etutor', 'icon' => 'video', 'eyebrow' => 'eTutoring', 'title' => $title ?? t('etutor.head_title'),
    'lead' => $lead ?? t('etutor.head_lead_' . $role), 'tabsLabel' => t('etutor.head_tabs'), 'active' => $active, 'tabs' => $tabs, 'stats' => $stats]);
