<?php
/**
 * ExamPrep header band (PL-086): the learner's ExamPrep numbers and tabs (Exams · Overview · Mocks · Term exams).
 * Vars: $profile (?array), $active (exams|overview|mocks|term), $title?, $lead?, $exam? (code for the Mocks tab)
 */
declare(strict_types=1);
$mine = sm_learner_level($profile);
$exams = array_values(array_filter(examprep_exams(), fn ($x) => $x['level_code'] === $mine && ($x['kind'] ?? 'external') !== 'term'));
$examCode = (string) ($exam ?? ($exams[0]['code'] ?? ''));
$hist = $profile ? array_values(array_filter(ep_history($profile), fn ($h) => $h['status'] !== 'in_progress' && $h['pct'] !== null)) : [];
$best = $hist === [] ? '—' : max(array_map(fn ($h) => (int) $h['pct'], $hist)) . '%';
$tabs = [['exams', '/learn/examprep', 'exam', t('examprep.head_tab_exams')], ['overview', '/learn/examprep/overview' . ($examCode !== '' ? '?exam=' . rawurlencode($examCode) : ''), 'book', t('examprep.head_tab_overview')]];
if ($examCode !== '') {
    $tabs[] = ['mocks', '/learn/examprep/mocks?exam=' . rawurlencode($examCode), 'clock', t('examprep.head_tab_mocks')];
}
if (ep_term_mock($profile) !== null) {
    $tabs[] = ['term', '/learn/examprep?term=' . ep_school_term() . '#ep-term', 'calendar', t('examprep.head_tab_term')];
}
view('partials/mod-head', ['theme' => 'examprep', 'icon' => 'exam', 'eyebrow' => 'ExamPrep', 'title' => $title ?? t('examprep.head_title'),
    'lead' => $lead ?? t('examprep.head_lead'), 'tabsLabel' => t('examprep.head_tabs'), 'active' => $active, 'tabs' => $tabs,
    'stats' => [[t('examprep.head_stat_exams'), count($exams)], [t('examprep.head_stat_sittings'), count($hist)], [t('examprep.head_stat_best'), $best],
                [t('examprep.head_stat_last'), $hist === [] ? '—' : (int) $hist[0]['pct'] . '%']]]);
