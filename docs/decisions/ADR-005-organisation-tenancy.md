# ADR-005: Organisation-based multi-tenancy

- **Date:** 2026-11-18
- **Status:** Accepted
- **Deciders:** Client, Lead Product Developer, Tech lead

## Context

Households, schools, clubs and tutor networks each own data; MariaDB has no row-level security.

## Decision

`org_id` on every tenant table; `tenant_select()` / `tenant_update()` add the principal's organisations and return no rows when there are none; object access goes through `can()` (role → relationship → entitlement → consent).

## Consequences

Good: one clear rule for isolation. Bad: every query must use the helpers or explicit learner/user keys — checked in review, by the architecture check (WHERE on every UPDATE/DELETE) and by leakage tests. Accepted 2026-11-19 when `can()` shipped.
