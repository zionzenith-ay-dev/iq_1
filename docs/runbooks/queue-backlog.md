# IQSkool runbook — Queue backlog

> Owner: SRE · Last reviewed: 2026-11-19 · Status: Current
> Purpose: emails, SMS and reports are delayed. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Sev-2 (more than 5,000 jobs or older than 10 minutes) · **Applies:** from step 1.4

## 1. What it means

Background workers are behind. Today email and SMS are sent during the request; the queue applies once the outbox relay and notification workers ship (step 1.4).

## 2. Check

1. `supervisorctl status` — every worker RUNNING?
2. Oldest job age in `sys_outbox`.
3. One job failing over and over (the same `msg` in the log)?

## 3. Fix

1. Restart stopped workers: `supervisorctl restart iqskool:*`.
2. Move a poison job to `sys_jobs_failed` and open a ticket.
3. Add a worker process if CPU allows.

## 4. Confirm it is fixed

- Oldest job under 1 minute.

## 5. Escalate and record

SRE lead after 1 hour. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
