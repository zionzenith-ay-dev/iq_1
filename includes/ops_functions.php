<?php
/**
 * IQSkool — operations: job heartbeats, health and alert checks, and retention of operational data.
 * Used by scripts/cron.php, scripts/ops-check.php, scripts/retention-cleanup.php and public/healthz.php.
 * Spec: config/ops.php · docs/observability.md · docs/security-qa-checklist.md SQ-O02–O04, SQ-K09
 */
declare(strict_types=1);

/** Mark a job as started. */
function ops_job_started(string $job): void
{
    db_exec('INSERT INTO sys_job_heartbeats (job, started_at) VALUES (?, UTC_TIMESTAMP(3))
             ON DUPLICATE KEY UPDATE started_at = UTC_TIMESTAMP(3)', [$job]);
}

/** Record how a job ended. A non-zero exit counts as a failure; success resets the failure count. */
function ops_job_finished(string $job, int $exitCode, int $durationMs, string $summary = ''): void
{
    $ok = $exitCode === 0;
    db_exec('UPDATE sys_job_heartbeats SET finished_at = UTC_TIMESTAMP(3), exit_code = ?, duration_ms = ?, summary = ?,
             last_ok_at = IF(?, UTC_TIMESTAMP(3), last_ok_at), failures = IF(?, 0, failures + 1) WHERE job = ?',
        [$exitCode, $durationMs, mb_substr($summary, 0, 255), $ok ? 1 : 0, $ok ? 1 : 0, $job]);
}

/** @return list<array<string,mixed>> every recorded job */
function ops_jobs(): array
{
    return db_all('SELECT * FROM sys_job_heartbeats ORDER BY job');
}

/**
 * Everything that needs a person now. Each problem is [key, message]; the key de-duplicates repeat alerts.
 * @return list<array{0:string,1:string}>
 */
function ops_problems(?int $now = null): array
{
    $now ??= time();
    $t = (array) config('ops.thresholds');
    $out = [];
    $seen = [];
    foreach (ops_jobs() as $j) {
        $seen[$j['job']] = $j;
    }
    foreach ((array) config('ops.jobs') as $job => $maxMinutes) {
        $j = $seen[$job] ?? null;
        $lastOk = $j && $j['last_ok_at'] ? strtotime($j['last_ok_at'] . ' UTC') : 0;
        if ($j === null) {
            $out[] = ["job-never:$job", "Job $job has never run through scripts/cron.php."];
        } elseif ((int) $j['failures'] > 0) {
            $out[] = ["job-failing:$job", "Job $job failed " . $j['failures'] . ' time(s) in a row (exit ' . $j['exit_code'] . '): ' . $j['summary']];
        } elseif ($now - $lastOk > (int) $maxMinutes * 60) {
            $out[] = ["job-late:$job", "Job $job has not succeeded for " . intdiv($now - $lastOk, 60) . " minutes (limit $maxMinutes)."];
        }
    }
    $pending = (int) (db_one("SELECT COUNT(*) AS n FROM bil_payments WHERE status = 'pending' AND created_at < DATE_SUB(UTC_TIMESTAMP(3), INTERVAL ? MINUTE)
                              AND created_at > DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 2 DAY)", [(int) $t['payment_pending_minutes']])['n'] ?? 0);
    if ($pending >= (int) $t['payment_pending_max']) {
        $out[] = ['payments-stuck', "$pending payments have been pending for over {$t['payment_pending_minutes']} minutes. Check Paystack and run reconcile-payments."];
    }
    $payouts = (int) (db_one("SELECT COUNT(*) AS n FROM en_payouts WHERE status = 'failed'")['n'] ?? 0);
    if ($payouts >= (int) $t['payout_failed']) {
        $out[] = ['payouts-failed', "$payouts educator payouts failed at the provider. Finance must check them (/finance/payouts)."];
    }
    $hooks = (int) (db_one("SELECT COUNT(*) AS n FROM sys_webhook_deliveries WHERE status = 'failed' AND updated_at > DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 1 DAY)")['n'] ?? 0);
    if ($hooks >= (int) $t['webhook_failed_24h']) {
        $out[] = ['webhooks-failed', "$hooks partner webhook deliveries failed in the last 24 hours."];
    }
    $jobs = (int) (db_one('SELECT COUNT(*) AS n FROM sys_jobs_failed WHERE failed_at > DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 1 HOUR)')['n'] ?? 0);
    if ($jobs >= (int) $t['jobs_failed_1h']) {
        $out[] = ['queue-failed', "$jobs queued jobs failed in the last hour (sys_jobs_failed)."];
    }
    $free = @disk_free_space(IQS_ROOT);
    $total = @disk_total_space(IQS_ROOT);
    if ($free !== false && $total) {
        $pct = (int) floor($free / $total * 100);
        if ($pct < (int) $t['disk_free_pct']) {
            $out[] = ['disk-low', "Only $pct% disk space is free on the app server."];
        }
    }
    $errors = ops_recent_errors(600, $now);
    if ($errors >= (int) $t['errors_per_10min']) {
        $out[] = ['errors-spike', "$errors errors were logged in the last 10 minutes."];
    }
    return $out;
}

/** Error lines in today's app log written in the last $seconds. */
function ops_recent_errors(int $seconds, ?int $now = null): int
{
    $now ??= time();
    $file = storage_path('logs') . '/app-' . gmdate('Y-m-d', $now) . '.log';
    if (!is_file($file)) {
        return 0;
    }
    $n = 0;
    $fh = fopen($file, 'r');
    if ($fh === false) {
        return 0;
    }
    $size = filesize($file);
    if ($size > 2_000_000) {
        fseek($fh, -2_000_000, SEEK_END);   // only the tail matters
    }
    while (($line = fgets($fh)) !== false) {
        if (!str_contains($line, '"level":"error"') && !str_contains($line, '"level":"critical"')) {
            continue;
        }
        $d = json_decode($line, true);
        if (is_array($d) && isset($d['ts']) && strtotime((string) $d['ts']) >= $now - $seconds) {
            $n++;
        }
    }
    fclose($fh);
    return $n;
}

/** Send alerts by email (and the log), at most once per alert_repeat_minutes for the same key. Returns how many were sent. */
function ops_alert(array $problems): int
{
    if ($problems === []) {
        return 0;
    }
    $stateFile = storage_path('cache') . '/ops-alerts.json';
    $state = is_file($stateFile) ? (array) json_decode((string) file_get_contents($stateFile), true) : [];
    $repeat = 60 * (int) config('ops.alert_repeat_minutes', 60);
    $new = [];
    foreach ($problems as [$key, $msg]) {
        app_log('error', 'ops_alert', ['key' => $key, 'message' => $msg]);
        if (time() - (int) ($state[$key] ?? 0) >= $repeat) {
            $new[] = $msg;
            $state[$key] = time();
        }
    }
    $to = (string) config('ops.alert_email');
    if ($new !== [] && $to !== '') {
        mail_send($to, '[IQSkool ' . config('app.env') . '] ' . count($new) . ' problem(s) need attention', implode("\n\n", $new) . "\n\n— scripts/ops-check.php");
    }
    @mkdir(dirname($stateFile), 0775, true);
    @file_put_contents($stateFile, json_encode($state));
    return count($new);
}

/** Small health answer for load balancers and uptime monitors: no personal data, no versions. */
function ops_health(): array
{
    $checks = site_status();
    $ok = !in_array(false, $checks, true);
    return ['status' => $ok ? 'ok' : 'degraded', 'checks' => $checks, 'time' => gmdate('c')];
}

/* ---------------------------------------------------------------------------------------------------- retention */

/** Remove expired rate-limit counters. */
function ops_purge_rate_limits(): int
{
    return db_exec('DELETE FROM sys_rate_limits WHERE expires_at < UTC_TIMESTAMP(3)');
}

/** Delete log files older than $days (app, cron and access logs under storage/logs). */
function ops_purge_logs(int $days): int
{
    $n = 0;
    foreach (glob(storage_path('logs') . '/*.log') ?: [] as $f) {
        if (filemtime($f) < time() - $days * 86400 && @unlink($f)) {
            $n++;
        }
    }
    return $n;
}

/** Delete rejected identity checks older than $days with their documents, and documents whose record is gone. */
function ops_purge_kyc(int $days): int
{
    $n = 0;
    foreach (db_all("SELECT user_id, document_file FROM en_payout_kyc WHERE status = 'rejected' AND updated_at < DATE_SUB(UTC_TIMESTAMP(3), INTERVAL ? DAY)", [$days]) as $r) {
        @unlink(kyc_dir() . '/' . basename((string) $r['document_file']));
        $n += db_exec("DELETE FROM en_payout_kyc WHERE user_id = ? AND status = 'rejected'", [$r['user_id']]);
    }
    $known = array_flip(array_map(fn ($r) => basename((string) $r['document_file']), db_all('SELECT document_file FROM en_payout_kyc')));
    foreach (glob(kyc_dir() . '/*') ?: [] as $f) {
        if (is_file($f) && !isset($known[basename($f)]) && filemtime($f) < time() - 86400 && @unlink($f)) {
            $n++;   // orphaned document (account erased, or a newer upload replaced it)
        }
    }
    return $n;
}
