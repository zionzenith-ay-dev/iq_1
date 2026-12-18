# IQSkool runbook — Code-runner abuse

> Owner: Tech lead · Last reviewed: 2026-11-19 · Status: Current
> Purpose: learner code is misusing the sandbox. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Sev-2 · **Applies:** from step 3.2

## 1. What it means

Sandbox anomalies: network attempts, CPU abuse, crypto-mining, escape attempts.

## 2. Check

1. Which accounts and submissions?
2. Did anything leave the sandbox? (Network logs on the runner subnet.)

## 3. Fix

1. Block the accounts; keep the evidence.
2. Tighten limits (CPU, memory, time).
3. Escape suspected → take the runner servers out of service and treat as [data-breach](./data-breach.md).

## 4. Confirm it is fixed

- No anomalies for 24 hours.

## 5. Escalate and record

Security owner for any escape attempt. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
