# IQSkool runbook — Realtime overload

> Owner: Game lead · Last reviewed: 2026-11-19 · Status: Current
> Purpose: live games and contests lag. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Sev-2 · **Applies:** from step 2.2

## 1. What it means

The realtime server is near its connection or CPU limit.

## 2. Check

1. Connections and CPU on the realtime server.
2. Is a contest running (Olympiad calendar)?

## 3. Fix

1. Add a realtime server.
2. Pause casual matchmaking; keep contests running.
3. During a contest, extend the contest time if players were affected (game master decides).

## 4. Confirm it is fixed

- Move latency under 150 ms p95.

## 5. Escalate and record

Game master if a contest was affected. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
