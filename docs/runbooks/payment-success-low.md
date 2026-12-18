# IQSkool runbook — Payment success low

> Owner: Finance lead + Tech lead · Last reviewed: 2026-11-19 · Status: Current
> Purpose: checkouts are failing. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md) · [billing.md §1c](../billing.md)

**Severity:** Sev-1 (below 80% for 15 minutes) · **Applies:** production, once its monitoring is live (step L.1)

## 1. What it means

Fewer than 80% of started checkouts are confirmed. Parents may be paying but not getting access, or not able to pay.

## 2. Check

1. Paystack status page — is there an outage for a method (card, transfer, USSD)?
2. Recent `billing.amount_mismatch` or `billing.checkout_started` without `billing.paid` in `aud_audit_log`.
3. Webhook events waiting: `SELECT COUNT(*) FROM bil_provider_events WHERE processed_at IS NULL` ([webhook-backlog](./webhook-backlog.md)).
4. Is `PAYSTACK_SECRET` the live key, and the webhook URL `<APP_URL>/webhooks/paystack` registered?

## 3. Fix

1. Provider outage → show the site banner telling parents to try transfer or USSD, or later; nothing else to do.
2. Our side → fix and redeploy; then confirm stuck payments one by one (step 3 of [webhook-backlog](./webhook-backlog.md)).
3. Once Flutterwave ships (step 2.5): switch the default gateway.

## 4. Confirm it is fixed

- Success above 90% for 30 minutes.
- Every payment Paystack shows as successful has a paid invoice and entitlement.

## 5. Escalate and record

Finance lead and tech lead together. Tell support so they can answer parents. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
