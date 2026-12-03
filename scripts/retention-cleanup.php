<?php
/**
 * IQSkool — daily retention job: erases every adult account whose 14-day deletion grace period has ended
 * (account_erase(): personal data removed, children with no other guardian anonymised, invoices and audit kept),
 * removes in-app notifications older than 180 days and study-helper conversations older than 30 days, deletes newsletter
 * sign-ups never confirmed within 30 days and anonymises addresses unsubscribed for over 30 days. Also removes expired
 * rate-limit counters, log files older than 90 days, rejected identity checks (KYC) older than 90 days with their
 * documents, and identity documents left without a record (config/ops.php retention).
 *
 * Usage:   php scripts/retention-cleanup.php [--dry-run]
 * Exit:    0 done · 1 error
 * Schedule: daily at 04:00 West Africa Time (docs/deployment.md §7). Safe to re-run.
 * Step 0.4 / L.1 · docs/privacy-engineering.md §2–3
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$dry = in_array('--dry-run', $argv, true);
try {
    $due = account_erasures_due();
    $erased = 0;
    foreach ($due as $id) {
        if (!$dry && account_erase($id)) {
            $erased++;
        }
    }
    $old = $dry ? 0 : retention_purge_notifications(180);
    $ai = $dry ? 0 : ai_retention();
    $nl = $dry ? 0 : newsletter_retention();
    $rl = $dry ? 0 : ops_purge_rate_limits();
    $logs = $dry ? 0 : ops_purge_logs((int) config('ops.retention.log_days', 90));
    $kyc = $dry ? 0 : ops_purge_kyc((int) config('ops.retention.kyc_rejected_days', 90));
    echo ($dry ? '[dry run] ' : '') . 'Accounts due for erasure: ' . count($due) . " · erased: $erased · old notifications removed: $old · helper conversations removed: $ai · newsletter rows cleaned: $nl"
        . " · rate-limit counters: $rl · old log files: $logs · identity checks and documents: $kyc\n";
    exit(0);
} catch (Throwable $e) {
    app_log('error', 'retention_failed', ['error' => $e->getMessage()]);
    fwrite(STDERR, 'retention failed: ' . $e->getMessage() . "\n");
    exit(1);
}
