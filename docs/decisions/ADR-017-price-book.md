# ADR-017: Price book amounts

- **Date:** 2026-11-18
- **Status:** Accepted
- **Deciders:** Client, Lead Product Developer, Tech lead

## Context

Plans must be affordable for Nigerian families and schools and consistent everywhere.

## Decision

Pro ₦4,500, Elite ₦6,500, Genius ₦9,000 per learner per month; Family (2 children) ₦7,500, Family Plus (3–5) ₦12,500, Teacher Pro ₦5,000 per month; School ₦3,500 per learner per year. `database/seeds/reference/price_book.sql` is the only source; docs link to billing.md.

## Consequences

Good: one source of truth. Bad: non-NGN prices still open (D-02).
