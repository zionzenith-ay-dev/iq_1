# IQSkool — Observability

> Owner: DevOps/SRE · Last reviewed: 2026-12-03 · Status: Current
> Purpose: SLOs, logs, metrics, alerts, dashboards and on-call. Related: [devops-guide.md §5](./devops-guide.md) · [runbooks/README.md](./runbooks/README.md)

## 1. Signals

| Signal | How |
|---|---|
| Logs | Structured JSON from PHP (request ID, user/learner pseudo ID, route, status, duration); no secrets or personal data; shipped to Loki |
| Metrics | Nginx, PHP-FPM, MariaDB, Redis, queue depth, realtime rooms, GPU (DCGM) → Prometheus |
| Traces | Request ID propagated to workers and the AI gateway; OpenTelemetry PHP where useful |
| Errors | Sentry (self-hosted or EU region) for PHP and JS |
| Uptime | Checks from two regions on `/status`, sign-in, checkout |
| Real users | Web Vitals by country, network type and device class (first-party) |

## 2. Alerts (each links to a runbook)

| Alert | Threshold | Severity |
|---|---|---|
| 5xx rate | > 2% for 5 min | Sev-1/2 |
| Latency p95 core pages | > 800 ms for 10 min | Sev-2 |
| Payment success | < 80% for 15 min | Sev-1 |
| Webhook backlog | > 100 unprocessed | Sev-2 |
| Queue depth | > 5,000 jobs or age > 10 min | Sev-2 |
| DB replication lag | > 30 s | Sev-2 |
| Disk | > 85% | Sev-3 |
| Sign-ups drop | −50% vs same hour last week | Sev-3 |
| AI TTFT p95 / queue | > 3 s / > 200 | Sev-2 |
| AI safety flags spike | 3× baseline | Sev-1 |
| AI cost | > daily budget | Sev-3 |
| Safeguarding case past SLA | Any | Sev-1 |
| Backup failed | Any | Sev-2 |

## 3. Dashboards

Engineering (SLOs, errors, latency, saturation), business (sign-ups, payments, active learners), AI (requests, TTFT, GPU, cost), safety (queue and SLAs).

## 4. On-call

Weekly primary and secondary rota; paging only for user-facing impact; a test alert must reach the on-call person in under 10 minutes; hand-over notes each week.

## 5. Incidents

Severity, comms and post-mortems as in [OPERATIONS.md P12](./OPERATIONS.md); status page updates within 15 minutes for Sev-1.

## 6. Jobs, alerts and health (built)

| Piece | What it does |
|---|---|
| `scripts/cron.php <job>` | Every cron entry runs its job through this wrapper: a lock stops overlapping runs, and `sys_job_heartbeats` records start, finish, exit code, duration, last success and failures in a row |
| `scripts/ops-check.php` | Every 5 minutes: a job late past its limit or failing (limits in `config/ops.php`), failed educator payouts, payments pending over an hour, failed partner webhooks, failed queue jobs, disk under 15% free, more than 50 errors in 10 minutes. Logs each problem and emails `OPS_ALERT_EMAIL` (the same problem at most hourly); exits 1 so cron mail or a wrapper can page too |
| `/healthz` | JSON for load balancers and uptime monitors: web, database and cache up or not; 200 or 503; no versions or hosts |
| `infra/monitoring/promtail/promtail.yml` | Ships app, cron, nginx and SSH logs to Loki over TLS |
| `infra/monitoring/alerts/iqskool-logs.rules.yml` | Loki alerts: error spike, ops-check problem, failed cron job, bot-check surge, rate-limit store down, SSH brute force, edge rate limiting |

Logs and operational data are kept 90 days: `scripts/retention-cleanup.php` removes old log files, expired rate-limit counters and rejected identity checks.

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| OB-01 | Request ID on every response, log line and error page | ✅ | 0.3 | `includes/bootstrap.php` · `includes/security_functions.php` |
| OB-02 | Structured JSON logs per day in `storage/logs/` | ✅ | 0.3 | `includes/bootstrap.php` |
| OB-03 | Public status page with database check | ✅ | 0.6 | `public/status.php` · `includes/site_functions.php` |
| OB-04 | One runbook per alert and routine task | ✅ | 3.6 | `docs/runbooks/README.md` · `docs/runbooks/high-5xx.md` · `docs/runbooks/payment-success-low.md` · `docs/runbooks/restore-backup.md` |
| OB-05 | Logs to Loki, metrics to Prometheus, errors to Sentry | ◐ | L.1 | `infra/monitoring/promtail/promtail.yml` ships logs to Loki; Prometheus exporters and Sentry are left |
| OB-06 | Alert rules with the thresholds in §2 | ◐ | L.1 | `scripts/ops-check.php` · `infra/monitoring/alerts/iqskool-logs.rules.yml`; metric-based rules (latency, 5xx, replication lag) wait for Prometheus |
| OB-07 | Uptime checks from two regions; public status page | ◐ | L.1 | `public/healthz.php` · `public/status.php`; the two-region uptime service is chosen at launch |
| OB-08 | Engineering, business, AI and safety dashboards | ☐ | L.2 | `infra/monitoring/` |
| OB-12 | Every scheduled job records a heartbeat; late or failing jobs, failed payouts, stuck payments, low disk and error spikes alert ops | ✅ | 0.10 | `scripts/cron.php` · `scripts/ops-check.php` · `includes/ops_functions.php` · `config/ops.php` |
| OB-09 | On-call rota and paging test | ☐ | L.2 | `docs/OPERATIONS.md` |
| OB-10 | Real-user Web Vitals (first-party) | ☐ | 1.6 | `public/assets/js/app.js` |
| OB-11 | AI metrics (TTFT, queue, GPU, cost) | ☐ | 2.3 | `ai-gateway/includes/metering_functions.php` |
