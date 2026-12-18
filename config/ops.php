<?php
/**
 * IQSkool — operations: scheduled jobs and the alerts raised when something goes wrong (docs/security-qa-checklist.md
 * SQ-O02, SQ-O03). Every cron job runs through scripts/cron.php, which records a heartbeat in sys_job_heartbeats;
 * scripts/ops-check.php (every 5 minutes) emails OPS_ALERT_EMAIL when a job is late or failing, payouts or webhooks
 * fail, payments are stuck, the disk is filling or errors spike. /healthz answers load balancers and uptime monitors.
 * Spec: docs/observability.md
 */
declare(strict_types=1);

return [
    'alert_email' => (string) env('OPS_ALERT_EMAIL', ''),   // empty: alerts go to the log only
    'alert_repeat_minutes' => 60,                            // the same alert is sent at most once an hour
    // Job => minutes after which a missing successful run is an alert (schedule in infra/ansible/site.yml).
    'jobs' => [
        'webhooks-deliver' => 10,
        'broadcasts-send' => 20,
        'escrow-run' => 120,
        'renewals' => 120,
        'reconcile-payments' => 1500,
        'analytics-nightly' => 1500,
        'retention-cleanup' => 1500,
        'build-content-packs' => 1500,
        'weekly-parent-report' => 10200,
        'partition-maintenance' => 45000,
        'etutor-payouts' => 45000,
    ],
    'thresholds' => [
        'payment_pending_minutes' => 60,     // a payment still "pending" this long needs reconciling
        'payment_pending_max' => 5,
        'webhook_failed_24h' => 10,
        'payout_failed' => 1,                // any failed payout is an alert
        'jobs_failed_1h' => 5,
        'disk_free_pct' => 15,
        'errors_per_10min' => 50,           // "error" lines in today's app log in the last 10 minutes
    ],
    'retention' => [
        'log_days' => 90,                    // storage/logs files
        'kyc_rejected_days' => 90,           // rejected identity checks and their documents
    ],
];
