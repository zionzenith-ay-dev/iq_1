# IQSkool runbook — Safeguarding case past its response time

> Owner: DSL · Last reviewed: 2026-11-19 · Status: Current
> Purpose: a safeguarding report has not been handled in time. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md) · [safeguarding-and-child-safety.md](../safeguarding-and-child-safety.md)

**Severity:** Sev-1 · **Applies:** from step 0.10

## 1. What it means

A case passed its response time: 1 hour for possible risk of harm, 4 hours for inappropriate content, 24 hours for other reports (safeguarding-and-child-safety.md §7).

## 2. Check

1. Open the case in the safeguarding queue.
2. Who is on the DSL rota now?

## 3. Fix

1. Page the DSL deputy.
2. Take the protective action first (hide content, restrict the account), then investigate.
3. Record every action in `sg_case_actions`.

## 4. Confirm it is fixed

- The case has an owner and a recorded action.

## 5. Escalate and record

Head of safeguarding and the CEO for any risk-of-harm case past 1 hour. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
