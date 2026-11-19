# IQSkool runbook — Add a GPU server

> Owner: ML engineer · Last reviewed: 2026-11-19 · Status: Current
> Purpose: add AI capacity. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Routine · **Applies:** from step 2.3

## 1. What it means

GPU servers sit on an isolated subnet with no internet egress (ADR-003).

## 2. Check

1. Budget approved (D-05)?
2. Model weights and licence in the register (`ai-gateway/serving/licence-register.md`).

## 3. Fix

1. Create the server with Terraform on the GPU subnet; apply the Ansible GPU role (drivers, vLLM).
2. Copy the weights from internal storage (no downloads from the internet).
3. Run the eval sets; add the server to the gateway router.

## 4. Confirm it is fixed

- Evals pass; TTFT within the SLO.

## 5. Escalate and record

CTO. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
