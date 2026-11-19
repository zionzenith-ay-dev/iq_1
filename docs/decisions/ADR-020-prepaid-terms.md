# ADR-020: Everything is prepaid for a term, no auto-renewal

- **Date:** 2026-11-18
- **Status:** Accepted
- **Deciders:** Client, Lead Product Developer, Tech lead

## Context

Many families pay by bank transfer or USSD, which can't be charged automatically; schools budget per term.

## Decision

Plans, courses, Resource Hub items and tutoring are bought for 3, 6 or 12 months (tutoring 3 or 6), paid upfront; 6 months −10%, 12 months −20%; buying again extends the end date; access stops at the end date and progress is kept.

## Consequences

Good: works with every Nigerian payment method; no failed-renewal churn. Bad: renewal reminders matter (step 0.9). See billing.md.
