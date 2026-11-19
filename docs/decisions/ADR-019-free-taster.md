# ADR-019: Free plan opens one taster per subject and course

- **Date:** 2026-11-19
- **Status:** Accepted
- **Deciders:** Client, Lead Product Developer, Tech lead

## Context

The price book said Free gives "1 subject"; families need to try every subject before paying, and content is released topic by topic.

## Decision

On Free, the first topic of every StudyMate subject (lesson and practice) and Module 1 of every TechKids course are open. Paid plans open the rest: StudyMate from Pro, a TechKids course at its tier. Enforced by `can()` in pages and handlers.

## Consequences

Good: every subject can be sampled; upgrade prompts appear where the learner is. Bad: more free content to produce. Recorded in billing.md §1a and a0_dev.md §2b.
