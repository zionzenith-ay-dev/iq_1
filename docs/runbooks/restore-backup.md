# IQSkool runbook — Restore a backup

> Owner: SRE · Last reviewed: 2026-11-19 · Status: Current
> Purpose: restore the database to a point in time, for a test or after data loss. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Routine (monthly test) · Sev-1 when real · **Applies:** production, once its monitoring is live (step L.1)

## 1. What it means

Monthly, the latest backup is restored to an isolated server and timed (RTO ≤ 4 h, RPO ≤ 15 min).

## 2. Check

1. Choose the backup and, for point-in-time recovery, the binlog position just before the incident.

## 3. Fix

1. Restore to an **isolated** server, never over production: `mariabackup --prepare` then `--copy-back`.
2. Apply binlogs up to the chosen position.
3. Run `php scripts/db-migrate.php` (it must report nothing to apply) and `php scripts/db-docs.php --check`.
4. For a real recovery, the tech lead approves switching production to the restored server.

## 4. Confirm it is fixed

- Row counts of key tables match the source within the RPO.
- Timings recorded in the restore log.

## 5. Escalate and record

Tech lead approves any production switch. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
