# IQSkool runbook — Slow pages

> Owner: Tech lead · Last reviewed: 2026-11-19 · Status: Current
> Purpose: pages are slow (p95 above 800 ms for 10 minutes). Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Sev-2 · **Applies:** production, once its monitoring is live (step L.1)

## 1. What it means

Core pages (sign-in, `/learn`, practice) are slower than the SLO in devops-guide.md §5.

## 2. Check

1. PHP-FPM: busy workers near `pm.max_children`?
2. MariaDB: `SHOW FULL PROCESSLIST` — queries running longer than 5 s; the slow-query log.
3. Redis reachable? (`redis-cli -u $REDIS_URL ping`.) Without Redis, sessions and rate limits fall back to files and get slower.
4. A traffic spike (exam season, a promotion, a bot)? Cloudflare analytics.

## 3. Fix

1. Kill a runaway query (`KILL <id>`), then add the missing index in a new migration.
2. Raise `pm.max_children` only if the server has free memory; otherwise add an app server ([add-app-server](./add-app-server.md)).
3. Bots → [block-ip-range](./block-ip-range.md).

## 4. Confirm it is fixed

- p95 back under 800 ms for 30 minutes.

## 5. Escalate and record

Tech lead if not improving in 30 minutes. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
