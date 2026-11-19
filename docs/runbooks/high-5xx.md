# IQSkool runbook — High 5xx rate

> Owner: Tech lead · Last reviewed: 2026-11-19 · Status: Current
> Purpose: users are seeing error pages. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Sev-1 above 5% · Sev-2 above 2% for 5 minutes · **Applies:** production, once its monitoring is live (step L.1)

## 1. What it means

More than 2% of requests return a 5xx status. Every error page shows a request ID (`X-Request-Id`), and the same ID is on the log line.

## 2. Check

1. Was there a release in the last hour? (`ls -l /srv/iqskool/current`, or the deploy log.)
2. Read the newest errors: `tail -n 200 storage/logs/app-$(date -u +%F).log | grep '"level":"error"'` — group by `msg`.
3. Database up? `curl -s <APP_URL>/status` shows `database: ok`; `mariadb-admin ping` on the database host.
4. PHP-FPM up and not saturated? `systemctl status php8.3-fpm`; the FPM status page `active processes` vs `max children`.
5. Disk full? `df -h` on app servers (logs and sessions).

## 3. Fix

1. Bad release → roll back: point `current` at the previous release and `systemctl reload php8.3-fpm` (deployment.md §4).
2. One feature failing → switch it off (`sys_feature_switches`, or `/admin/features` once step 0.10 ships).
3. Database down → [db-primary-down](./db-primary-down.md). FPM saturated → [slow-pages](./slow-pages.md).
4. Disk full → delete rotated logs older than 14 days; then fix log rotation.

## 4. Confirm it is fixed

- 5xx rate under 0.5% for 15 minutes.
- `scripts/smoke-test.php <APP_URL>` passes.

## 5. Escalate and record

Page the tech lead for Sev-1. Post on the status page within 15 minutes for Sev-1. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
