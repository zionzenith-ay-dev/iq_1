# IQSkool runbook — Open next month's partitions

> Owner: SRE · Last reviewed: 2026-11-19 · Status: Current
> Purpose: make sure large tables have partitions ahead of time. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Routine (monthly, 1st, 01:00 WAT) · **Applies:** from step 3.6

## 1. What it means

Learning events and logs are partitioned by month; an insert with no partition fails.

## 2. Check

1. Which tables are partitioned and their last partition.

## 3. Fix

1. Run `php scripts/partition-maintenance.php` (step 3.6), or add the partition by hand in a migration.

## 4. Confirm it is fixed

- Next month's partition exists for every partitioned table.

## 5. Escalate and record

Tech lead if the job fails twice. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
