<?php
/**
 * MindGames header band (PL-086): the learner's game numbers and tabs (Hub · Chess · Sqrabble · IQ Ninja · Leagues · Cup).
 * Vars: $profile (?array), $active (hub|chess|duel|ninja|leagues|cup|lab), $title?, $lead?
 */
declare(strict_types=1);
$rating = $profile ? mg_chess_rating($profile) : null;
$puzzles = $profile ? mg_puzzles($profile) : [];
$duel = $profile ? wd_record($profile) : null;
$streak = $profile ? ol_daily_streak($profile) : 0;
$tabs = [['hub', '/play', 'grid', t('mindgames.head_tab_hub')], ['chess', '/play/chess', 'chess', t('mindgames.chess')], ['duel', '/play/wordduel', 'type', t('play.wd_title')],
         ['ninja', '/play/ninja', 'zap', t('mindgames.ninja')], ['leagues', '/play/leagues', 'trophy', t('mindgames.head_tab_leagues')], ['cup', '/play/tournaments', 'award', t('mindgames.head_tab_cup')]];
view('partials/mod-head', ['theme' => 'mindgames', 'icon' => 'puzzle', 'eyebrow' => 'MindGames', 'title' => $title ?? t('mindgames.hub_title'),
    'lead' => $lead ?? t('mindgames.hub_lead'), 'tabsLabel' => t('mindgames.sections'), 'active' => $active, 'tabs' => $tabs,
    'stats' => [[t('mindgames.head_stat_rating'), $rating ?? '—'],
                [t('mindgames.head_stat_puzzles'), count(array_filter($puzzles, fn ($p) => $p['solved_at'] !== null)) . '/' . count($puzzles)],
                [t('mindgames.head_stat_duels'), $duel !== null ? (int) ($duel['won'] ?? 0) : 0],
                [t('mindgames.head_stat_streak'), $streak]]]);
