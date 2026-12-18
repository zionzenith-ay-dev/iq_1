<?php
/**
 * IQSkool — nightly analytics: rebuilds yesterday's and today's per-learner daily activity (an_daily_learner_activity),
 * the per-question statistics used to flag questions for review (an_item_stats) and learning streaks (gm_streaks).
 *
 * Usage:    php scripts/analytics-nightly.php [--days=2]     (rebuild the last N Lagos days; re-running is safe)
 * Exit:     0 done · 1 error
 * Schedule: daily 03:00 West Africa Time on the replica (docs/deployment.md §7).
 * Step 1.4 · includes/progress_functions.php analytics_*()
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$days = 2;
foreach ($argv ?? [] as $a) {
    if (preg_match('/^--days=(\d{1,3})$/', $a, $m)) {
        $days = max(1, (int) $m[1]);
    }
}
try {
    $tz = new DateTimeZone('Africa/Lagos');
    $to = (new DateTimeImmutable('now', $tz))->format('Y-m-d');
    $from = (new DateTimeImmutable('now', $tz))->modify('-' . ($days - 1) . ' days')->format('Y-m-d');
    $daily = analytics_daily_build($from, $to);
    $items = analytics_item_stats();
    $streaks = analytics_streaks($to);
    $classes = class_default_sync_all();
    $cups = mg_cup_close_due();   // Weekly Cup: store last week's places and award gold, silver and bronze
    echo "Daily activity $from..$to: $daily rows · questions with stats: $items · streaks updated: $streaks · Academy classes changed: $classes · Weekly Cups closed: $cups\n";
    exit(0);
} catch (Throwable $e) {
    app_log('error', 'analytics_nightly_failed', ['error' => $e->getMessage()]);
    fwrite(STDERR, 'analytics failed: ' . $e->getMessage() . "\n");
    exit(1);
}
