# IQSkool runbook — Database replication lag

> Owner: SRE · Last reviewed: 2026-11-19 · Status: Current
> Purpose: a replica is behind the primary. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Sev-2 (more than 30 s) · **Applies:** production, once its monitoring is live (step L.1)

## 1. What it means

Reports and dashboards read from a replica may show old data. Writes are not affected.

## 2. Check

1. `SHOW REPLICA STATUS\G` → `Seconds_Behind_Master`, `Last_Error`.
2. Long queries on the replica (`SHOW FULL PROCESSLIST`).

## 3. Fix

1. Kill the long report query; move heavy reports to the nightly job.
2. Route reads to another replica (MaxScale) while it catches up.
3. If replication stopped with an error, rebuild the replica from the latest backup ([restore-backup](./restore-backup.md)).

## 4. Confirm it is fixed

- Lag under 5 s for 15 minutes.

## 5. Escalate and record

Tech lead if a replica must be rebuilt. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
