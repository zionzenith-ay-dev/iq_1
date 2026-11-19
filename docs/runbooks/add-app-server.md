# IQSkool runbook — Add an app server

> Owner: SRE · Last reviewed: 2026-11-19 · Status: Current
> Purpose: add capacity for web traffic. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Routine · **Applies:** production, once its monitoring is live (step L.1)

## 1. What it means

App servers are identical: Nginx + PHP-FPM serving `current/public`.

## 2. Check

1. Is the bottleneck really the app tier (not the database)?

## 3. Fix

1. Create the server with Terraform; apply the Ansible app role.
2. Deploy the current release; link `shared/.env`.
3. Run the smoke test against the server directly, then add it to the load balancer.

## 4. Confirm it is fixed

- The new server takes traffic with no errors for 30 minutes.

## 5. Escalate and record

Tech lead for more than two new servers. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
