# IQSkool runbook — Backup failed

> Owner: SRE · Last reviewed: 2026-11-19 · Status: Current
> Purpose: last night's backup did not complete. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Sev-2 · **Applies:** production, once its monitoring is live (step L.1)

## 1. What it means

There may be no restore point for the last 24 hours.

## 2. Check

1. The backup log for the night.
2. Disk space at the backup target; credentials for object storage.

## 3. Fix

1. Fix the cause and run the backup again now.
2. Check the off-site copy arrived.

## 4. Confirm it is fixed

- A backup from today exists and its checksum is recorded.
- The next monthly restore test uses it ([restore-backup](./restore-backup.md)).

## 5. Escalate and record

Tech lead if two nights fail in a row. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
