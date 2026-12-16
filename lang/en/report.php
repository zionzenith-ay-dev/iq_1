<?php
/** IQSkool — English: progress reports and share links. Spec: docs/content-guide.md */
declare(strict_types=1);

return [
    'types' => ['study' => 'Study report', 'mindgames' => 'MindGames report', 'olympiad' => 'Olympiad report'],
    'type_leads' => [
        'study' => 'StudyMate practice, TechKids projects and ExamPrep mocks.',
        'mindgames' => 'Games played, results, ratings and puzzles.',
        'olympiad' => 'Contests, scores, ranks, awards and certificates.',
    ],
    'periods' => [7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 3 months', 365 => 'Last 12 months'],
    'heading' => '{type} for {name}', 'meta' => '{band} · age {age} · {period}', 'generated' => 'Generated {date}',
    'view' => 'Show report', 'child' => 'Child', 'type' => 'Report', 'period' => 'Period', 'print' => 'Print or save as PDF',
    'no_children' => 'Add a child first to see reports.',
    'empty' => 'No activity in this period yet. Reports fill up as {name} learns and plays.',
    'table' => 'Show as a table',
    // study
    'minutes' => 'Minutes learning', 'active_days' => 'Active days', 'streak' => 'Current streak', 'streak_days' => '{n} days',
    'questions' => 'Questions answered', 'accuracy' => 'Accuracy', 'lessons' => 'Lessons completed', 'mastered' => 'Skills mastered',
    'projects' => 'TechKids projects and labs', 'mocks' => 'Mock exams',
    'minutes_chart' => 'Minutes learning per day', 'minutes_chart_weekly' => 'Minutes learning per week',
    'by_subject' => 'Accuracy by subject', 'attempts' => 'Questions', 'subject' => 'Subject',
    'strengths' => 'Going well', 'focus' => 'Worth more practice', 'none_yet' => 'Not enough answers yet',
    'mock_exam' => 'Exam', 'date' => 'Date', 'score' => 'Score', 'techkids_done' => 'TechKids work completed', 'day' => 'Day',
    // mindgames
    'games' => 'Games played', 'won' => 'Games won', 'win_rate' => 'Win rate', 'puzzles' => 'Puzzles solved', 'best_rating' => 'Best rating',
    'by_title' => 'Results by game', 'game' => 'Game', 'played' => 'Played', 'wins' => 'Won', 'draws' => 'Drawn', 'losses' => 'Lost',
    'ratings' => 'Ratings', 'pool' => 'Rating pool', 'rating' => 'Rating', 'peak' => 'Peak', 'chess_trend' => 'IQ-Chess rating over the period',
    'recent' => 'Recent games', 'result' => 'Result', 'r_win' => 'Win', 'r_draw' => 'Draw', 'r_loss' => 'Loss', 'vs_ai' => 'vs computer (level {n})', 'vs_player' => 'vs player',
    // olympiad
    'contests' => 'Contests entered', 'best_award' => 'Best award', 'avg_percentile' => 'Average percentile', 'certificates' => 'Certificates',
    'contest' => 'Contest', 'rank' => 'Rank', 'percentile' => 'Top {n}%', 'award' => 'Award', 'certificate' => 'Certificate',
    'score_trend' => 'Contest scores (% of maximum)', 'awards' => ['gold' => 'Gold', 'silver' => 'Silver', 'bronze' => 'Bronze', 'merit' => 'Merit', 'participation' => 'Participation'],
    'verify' => 'Verify',
    // sharing
    'share_title' => 'Share this report', 'share_lead' => 'Create a read-only link for a teacher, tutor or relative. It shows the first name and age band only, expires, and you can turn it off at any time.',
    'expires' => 'Link works for', 'expires_days' => ['7' => '7 days', '30' => '30 days', '90' => '90 days'],
    'note' => 'Who is it for? (only you see this)', 'note_placeholder' => 'e.g. Mrs Bello, maths teacher', 'create' => 'Create link',
    'created' => 'Link created. Copy it now — for safety we only show it once.', 'copy' => 'Copy link', 'copied' => 'Copied',
    'active_links' => 'Active links', 'no_links' => 'No active links.', 'views' => '{n} views', 'expires_on' => 'expires {date}', 'revoke' => 'Turn off', 'revoked' => 'Link turned off.',
    'cannot_share' => 'Only a parent or guardian can share a child’s report.',
    // public share page
    'shared_title' => 'Shared IQSkool progress report', 'shared_by' => 'Shared by a parent or guardian through IQSkool. Read-only; first name only.',
    'shared_invalid' => 'This report link has expired or was turned off.', 'shared_cta' => 'Learn about IQSkool',
];
