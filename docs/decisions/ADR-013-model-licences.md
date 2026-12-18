# ADR-013: Model licence register

- **Date:** 2026-11-18
- **Status:** Proposed
- **Deciders:** Client, Lead Product Developer, Tech lead

## Context

Some open-weight models forbid commercial use or carry other restrictions.

## Decision

Only commercially licensed open weights run in production; every model is listed in the licence register with its licence, version and evaluation; non-commercial models are for research only.

## Consequences

Good: no licence surprises. Bad: a smaller choice of models (step 2.3, ADR-003).
