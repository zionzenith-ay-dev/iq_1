# IQSkool — Observability

> Owner: DevOps/SRE · Last reviewed: 2026-11-18 · Status: Current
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
