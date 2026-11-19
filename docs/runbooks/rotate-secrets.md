# IQSkool runbook — Rotate secrets

> Owner: Tech lead · Last reviewed: 2026-11-19 · Status: Current
> Purpose: replace keys and passwords safely. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Routine (yearly and on staff changes) · Sev-1 after a leak · **Applies:** now (any environment)

## 1. What it means

Secrets live only in `.env` / the secret manager (security.md §3).

## 2. Check

1. List what to rotate: database users, `PAYSTACK_SECRET`, OAuth client secrets, `TERMII_API_KEY`, SMTP, `APP_KEY`.

## 3. Fix

1. Create the new secret at the provider; put it in the secret manager; deploy; then revoke the old one.
2. **`APP_KEY` is special:** it derives the keys for encrypted fields (phone numbers, TOTP secrets) and phone lookup hashes. Rotating it needs a re-encryption script that reads with the old key and writes with the new one — never just change it.
3. After an OAuth secret change, run `php scripts/oauth-check.php --online`.

## 4. Confirm it is fixed

- Sign-in, checkout (test mode), SMS and email all work.
- The old secret is revoked at the provider.

## 5. Escalate and record

Security owner signs off. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
