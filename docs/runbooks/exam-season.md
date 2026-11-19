# IQSkool runbook — Exam-season checklist

> Owner: Tech lead + Operations · Last reviewed: 2026-11-19 · Status: Current
> Purpose: prepare for JAMB, WAEC and NECO peaks. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md) · [OPERATIONS.md §6.4](../OPERATIONS.md)

**Severity:** Routine (before each exam window) · **Applies:** from step 2.1

## 1. What it means

Traffic to ExamPrep and CBT rises sharply. The full checklist is in OPERATIONS.md §6.4.

## 2. Check

1. Freeze windows in release-management.md §5 are in the calendar.

## 3. Fix

1. Run the load test for the expected peak.
2. Add app servers ahead of time.
3. Confirm on-call cover for every exam day.

## 4. Confirm it is fixed

- Load test passed at 2× the expected peak.

## 5. Escalate and record

CTO signs off. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
