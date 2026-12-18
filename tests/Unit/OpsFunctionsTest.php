<?php
/** IQSkool — Unit tests for includes/ops_functions.php: job heartbeats, the operations check and retention of operational data. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class OpsFunctionsTest extends TestCase
{
    protected function setUp(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
    }

    public function test_heartbeats_record_success_and_count_failures(): void
    {
        $job = 'test-job-' . bin2hex(random_bytes(3));
        ops_job_started($job);
        ops_job_finished($job, 1, 120, "boom\nmore");
        ops_job_started($job);
        ops_job_finished($job, 2, 80, 'boom again');
        $row = db_one('SELECT * FROM sys_job_heartbeats WHERE job = ?', [$job]);
        $this->assertSame(2, (int) $row['failures']);
        $this->assertNull($row['last_ok_at']);
        ops_job_started($job);
        ops_job_finished($job, 0, 50, 'done');
        $row = db_one('SELECT * FROM sys_job_heartbeats WHERE job = ?', [$job]);
        $this->assertSame(0, (int) $row['failures'], 'a success resets the count');
        $this->assertNotNull($row['last_ok_at']);
        $this->assertSame(0, (int) $row['exit_code']);
        db_exec('DELETE FROM sys_job_heartbeats WHERE job = ?', [$job]);
    }

    public function test_the_check_reports_late_failing_and_missing_jobs(): void
    {
        $jobs = array_keys((array) config('ops.jobs'));
        $saved = db_all('SELECT * FROM sys_job_heartbeats');
        db_exec('DELETE FROM sys_job_heartbeats WHERE job IN (?, ?, ?)', [$jobs[0], $jobs[1], $jobs[2]]);
        db_exec('INSERT INTO sys_job_heartbeats (job, started_at, finished_at, exit_code, last_ok_at, failures) VALUES
                 (?, UTC_TIMESTAMP(3), UTC_TIMESTAMP(3), 0, UTC_TIMESTAMP(3), 0),
                 (?, UTC_TIMESTAMP(3), UTC_TIMESTAMP(3), 1, UTC_TIMESTAMP(3), 2),
                 (?, UTC_TIMESTAMP(3), UTC_TIMESTAMP(3), 0, DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 30 DAY), 0)', [$jobs[0], $jobs[1], $jobs[2]]);
        $keys = array_column(ops_problems(), 0);
        $this->assertNotContains("job-late:{$jobs[0]}", $keys);
        $this->assertNotContains("job-failing:{$jobs[0]}", $keys);
        $this->assertContains("job-failing:{$jobs[1]}", $keys);
        $this->assertContains("job-late:{$jobs[2]}", $keys);
        db_exec('DELETE FROM sys_job_heartbeats WHERE job IN (?, ?, ?)', [$jobs[0], $jobs[1], $jobs[2]]);
        foreach ($saved as $r) {
            db_exec('REPLACE INTO sys_job_heartbeats (job, started_at, finished_at, exit_code, duration_ms, last_ok_at, failures, summary) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$r['job'], $r['started_at'], $r['finished_at'], $r['exit_code'], $r['duration_ms'], $r['last_ok_at'], $r['failures'], $r['summary']]);
        }
    }

    public function test_health_answer_has_no_details_beyond_up_or_down(): void
    {
        $h = ops_health();
        $this->assertContains($h['status'], ['ok', 'degraded']);
        $this->assertSame(['status', 'checks', 'time'], array_keys($h));
        foreach ($h['checks'] as $ok) {
            $this->assertIsBool($ok);
        }
    }

    public function test_expired_rate_limit_counters_are_removed(): void
    {
        $b = 'test:' . bin2hex(random_bytes(4));
        db_exec('INSERT INTO sys_rate_limits (bucket, hits, expires_at) VALUES (?, 3, DATE_SUB(UTC_TIMESTAMP(3), INTERVAL 1 MINUTE)), (?, 1, DATE_ADD(UTC_TIMESTAMP(3), INTERVAL 1 HOUR))', [$b . 'a', $b . 'b']);
        $this->assertGreaterThanOrEqual(1, ops_purge_rate_limits());
        $this->assertNull(db_one('SELECT 1 AS x FROM sys_rate_limits WHERE bucket = ?', [$b . 'a']));
        $this->assertNotNull(db_one('SELECT 1 AS x FROM sys_rate_limits WHERE bucket = ?', [$b . 'b']));
        db_exec('DELETE FROM sys_rate_limits WHERE bucket = ?', [$b . 'b']);
    }

    public function test_old_log_files_are_removed(): void
    {
        $old = storage_path('logs') . '/test-old-' . bin2hex(random_bytes(3)) . '.log';
        $new = storage_path('logs') . '/test-new-' . bin2hex(random_bytes(3)) . '.log';
        file_put_contents($old, 'x');
        file_put_contents($new, 'x');
        touch($old, time() - 100 * 86400);
        ops_purge_logs(90);
        $this->assertFileDoesNotExist($old);
        $this->assertFileExists($new);
        unlink($new);
    }
}
