<?php
/**
 * IQSkool — build the offline content packs: one signed JSON file per StudyMate level and subject that has lessons
 * (storage/packs/, listed in cnt_content_packs). A new version is written only when the content changed, so re-running
 * is cheap and the service worker only downloads what is new.
 *
 * Usage:    php scripts/build-content-packs.php [--level=middle-school]
 * Exit:     0 done · 1 error
 * Schedule: nightly and after publishing content (docs/deployment.md §7).
 * Step 1.6 · includes/sync_functions.php pack_build()
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$only = null;
foreach ($argv ?? [] as $a) {
    if (preg_match('/^--level=([a-z-]+)$/', $a, $m)) {
        $only = $m[1];
    }
}
try {
    $counts = ['built' => 0, 'unchanged' => 0, 'empty' => 0];
    foreach (sm_live_subjects() as $level => $subjects) {
        if ($only !== null && $level !== $only) {
            continue;
        }
        foreach (array_keys($subjects) as $subject) {
            $r = pack_build($level, (string) $subject);
            $counts[$r['status']]++;
            echo str_pad("$level/$subject", 40) . $r['status'] . (isset($r['version']) ? " v{$r['version']}" : '') . (isset($r['bytes']) ? ' (' . round($r['bytes'] / 1024) . ' KB)' : '') . "\n";
        }
    }
    echo "Packs built: {$counts['built']} · unchanged: {$counts['unchanged']} · without lessons: {$counts['empty']}\n";
    exit(0);
} catch (Throwable $e) {
    app_log('error', 'content_packs_failed', ['error' => $e->getMessage()]);
    fwrite(STDERR, 'content packs failed: ' . $e->getMessage() . "\n");
    exit(1);
}
