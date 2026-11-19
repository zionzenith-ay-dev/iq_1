# IQSkool runbook — Webhook backlog

> Owner: Finance lead · Last reviewed: 2026-11-19 · Status: Current
> Purpose: payments are arriving but access is not being granted. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Sev-2 (more than 100 unprocessed) · **Applies:** now (any environment) (the table and confirmation are built)

## 1. What it means

Paystack webhooks are stored in `bil_provider_events` and then confirmed. Unprocessed rows mean parents paid and are waiting.

## 2. Check

1. `SELECT provider, COUNT(*), MIN(received_at) FROM bil_provider_events WHERE processed_at IS NULL GROUP BY provider`.
2. Errors around `billing_confirm` in today's log.
3. Can the server reach `api.paystack.co`? (`curl -sI https://api.paystack.co`.)

## 3. Fix

1. Fix the cause (key, network, a bug) first.
2. Each stored event is safe to process again — `billing_confirm()` verifies with Paystack and grants once, under a row lock.
3. For a parent waiting now: open `/checkout/return?reference=<ref>` signed in as them, or ask finance to confirm the reference.

## 4. Confirm it is fixed

- Unprocessed count back to 0.
- No invoice is paid twice (`billing.paid` once per reference).

## 5. Escalate and record

Tech lead if the count still rises after 30 minutes. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
