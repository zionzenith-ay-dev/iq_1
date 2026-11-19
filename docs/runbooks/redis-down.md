# IQSkool runbook — Redis down

> Owner: SRE · Last reviewed: 2026-11-19 · Status: Current
> Purpose: sessions and rate limits are degraded. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Sev-2 · **Applies:** production, once its monitoring is live (step L.1)

## 1. What it means

When `REDIS_URL` is set and Redis is down, sessions can't be read (people are signed out) and rate limits fall back to the session.

## 2. Check

1. `redis-cli -u $REDIS_URL ping`.
2. Memory: `INFO memory` — at `maxmemory`?

## 3. Fix

1. Fail over to the replica, or restart Redis.
2. Emergency only: unset `REDIS_URL` and reload PHP-FPM — sessions move to files on each app server (people must sign in again; sticky sessions needed with several servers).

## 4. Confirm it is fixed

- Sign-in works and stays signed in across pages.

## 5. Escalate and record

Tech lead if Redis can't be restored in 30 minutes. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
