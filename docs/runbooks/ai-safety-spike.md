# IQSkool runbook — AI safety spike

> Owner: ML engineer + DSL · Last reviewed: 2026-11-19 · Status: Current
> Purpose: the safety classifier is flagging far more outputs than usual. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Sev-1 (3× baseline) · **Applies:** from step 2.3

## 1. What it means

Possible unsafe AI output reaching learners.

## 2. Check

1. Which prompt version or model changed recently?
2. Sample the flagged transcripts in the safety queue (staff with the `ml` or `safeguarding` role only).

## 3. Fix

1. Roll back the prompt or model deployment.
2. If unsure, switch the AI feature off for the affected bands.
3. The DSL reviews any disclosure within 1 hour (SG-11, SG-13).

## 4. Confirm it is fixed

- Flags back to baseline for 24 hours.

## 5. Escalate and record

DSL at once; DPO if personal data was exposed. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
