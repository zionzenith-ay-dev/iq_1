# IQSkool runbook — Disaster-recovery drill

> Owner: SRE · Last reviewed: 2026-11-19 · Status: Current
> Purpose: prove we can run from the second region. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md) · [OPERATIONS.md §6.5](../OPERATIONS.md)

**Severity:** Routine (quarterly) · **Applies:** from step 3.6

## 1. What it means

A full failover to af-south-1 within RPO ≤ 15 minutes and RTO ≤ 4 hours. Detail: OPERATIONS.md §6.5.

## 2. Check

1. Date agreed; not in a freeze window.

## 3. Fix

1. Restore the latest backup and binlogs in the DR region.
2. Deploy the current release; point a test hostname at it.
3. Run the regression pack against it.

## 4. Confirm it is fixed

- Times recorded; gaps become tickets.

## 5. Escalate and record

CTO reviews the result. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
