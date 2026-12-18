# IQSkool runbook — Suspected data breach

> Owner: DPO + CEO · Last reviewed: 2026-11-19 · Status: Current
> Purpose: personal data may have been exposed. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md) · [security.md §5](../security.md)

**Severity:** Sev-1 · **Applies:** now (any environment)

## 1. What it means

Any sign that personal data (above all children's) was accessed, changed or lost without authority.

## 2. Check

1. What data, whose, how many people, since when?
2. Is it still happening?

## 3. Fix

1. **Contain:** revoke the leaked keys or sessions ([rotate-secrets](./rotate-secrets.md)), block the path, switch the feature off.
2. **Preserve evidence:** copy logs and the database audit trail before anything rotates.
3. **Inform the DPO now.** The DPO decides on notice to the NDPC within 72 hours and to affected guardians and schools.
4. Recover; then a post-mortem within 5 business days.

## 4. Confirm it is fixed

- The path is closed and keys rotated.
- The DPO has recorded the decision on notification.

## 5. Escalate and record

DPO and CEO at once; legal counsel as the DPO decides. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
