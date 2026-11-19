# IQSkool runbook — AI saturation

> Owner: ML engineer · Last reviewed: 2026-11-19 · Status: Current
> Purpose: AI help is slow or failing. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md) · [ai-integration.md §6](../ai-integration.md)

**Severity:** Sev-2 (TTFT p95 above 3 s, or queue above 200) · **Applies:** from step 2.3

## 1. What it means

The self-hosted GPU servers are full. Learners still get pre-authored hints; AI answers wait or are refused with `503 ai.capacity_unavailable`.

## 2. Check

1. GPU utilisation and queue length (DCGM, gateway metrics).
2. A new prompt or feature sending more tokens?

## 3. Fix

1. Add a GPU server ([add-gpu-server](./add-gpu-server.md)).
2. Route hints to the Fast LLM; lower per-plan quotas for a day.
3. **Never** route to an external AI API (ADR-003).

## 4. Confirm it is fixed

- TTFT p95 under 1.5 s.

## 5. Escalate and record

CTO if capacity must be bought. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
