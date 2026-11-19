# ADR-011: One learning-events table for analytics

- **Date:** 2026-11-18
- **Status:** Accepted
- **Deciders:** Client, Lead Product Developer, Tech lead

## Context

Reports, royalties, mastery and dashboards all need the same learning history.

## Decision

Every lesson, answer, module and session is an xAPI-style row in the partitioned `an_learning_events` table, keyed by a pseudonymous learner ID; a columnar store only when volume requires it.

## Consequences

Good: one source for parent reports, tutor royalties and analytics; pseudonymous by default. Bad: heavy queries run on the replica. In use since step 1.5.
