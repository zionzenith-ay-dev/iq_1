<?php
/**
 * IQSkool — runs one scheduled job and records a heartbeat (sys_job_heartbeats) so a missed or failing job raises an
 * alert (scripts/ops-check.php). A lock stops a slow run overlapping the next one. Every cron entry in
 * infra/ansible/site.yml calls this rather than the job directly.
 *
 * Usage:   php scripts/cron.php <job> [job arguments…]      e.g. php scripts/cron.php escrow-run
 * Exit:    the job's own exit code · 2 unknown job · 3 still running from the last time (skipped)
 * Spec:    config/ops.php · docs/observability.md · docs/security-qa-checklist.md SQ-O03
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$job = (string) ($argv[1] ?? '');
if (!array_key_exists($job, (array) config('ops.jobs')) || !is_file(__DIR__ . "/$job.php")) {
    fwrite(STDERR, "Unknown job \"$job\". Jobs: " . implode(', ', array_keys((array) config('ops.jobs'))) . "\n");
    exit(2);
}
$lockDir = storage_path('cache');
@mkdir($lockDir, 0775, true);
$lock = fopen("$lockDir/cron-$job.lock", 'c');
if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
    app_log('warning', 'cron_overlap_skipped', ['job' => $job]);
    exit(3);
}
$cmd = array_merge([PHP_BINARY, __DIR__ . "/$job.php"], array_slice($argv, 2));
$start = hrtime(true);
try {
    ops_job_started($job);
} catch (Throwable $e) {
    app_log('error', 'heartbeat_failed', ['job' => $job, 'error' => $e->getMessage()]);
}
$proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
$out = $err = '';
$code = 1;
if (is_resource($proc)) {
    $out = (string) stream_get_contents($pipes[1]);
    $err = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($proc);
}
echo $out;
fwrite(STDERR, $err);
$ms = intdiv(hrtime(true) - $start, 1_000_000);
$summary = trim((string) strtok(trim($code === 0 ? $out : ($err !== '' ? $err : $out)), "\n"));
try {
    ops_job_finished($job, $code, $ms, $summary);
} catch (Throwable $e) {
    app_log('error', 'heartbeat_failed', ['job' => $job, 'error' => $e->getMessage()]);
}
app_log($code === 0 ? 'info' : 'error', 'cron_job_finished', ['job' => $job, 'exit' => $code, 'ms' => $ms]);
flock($lock, LOCK_UN);
exit($code);
