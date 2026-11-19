# IQSkool runbook — Block an abusive IP range

> Owner: SRE · Last reviewed: 2026-11-19 · Status: Current
> Purpose: stop abusive traffic at the edge. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Routine · **Applies:** production, once its monitoring is live (step L.1)

## 1. What it means

Credential stuffing, scraping or attacks from a range of addresses.

## 2. Check

1. Confirm from logs: many failed sign-ins or requests from the range (client IPs are stored hashed in the app; use Cloudflare logs for raw addresses).

## 3. Fix

1. Add a Cloudflare WAF rule (challenge first, block if it continues), with an expiry date and a note.
2. Check schools are not behind the range (shared school IPs).

## 4. Confirm it is fixed

- The traffic stops; no school reports being blocked.

## 5. Escalate and record

Tech lead for blocks longer than 7 days. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
