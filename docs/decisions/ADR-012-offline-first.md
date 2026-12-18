# ADR-012: Offline-first content packs and response sync

- **Date:** 2026-11-18
- **Status:** Proposed
- **Deciders:** Client, Lead Product Developer, Tech lead

## Context

Many learners have intermittent data and shared phones.

## Decision

Signed content packs for the next 7 days of the roadmap cached by the PWA; answers queued in IndexedDB and synced append-only with client IDs for de-duplication.

## Consequences

Good: learning continues offline. Bad: conflict rules and pack signing to build (step 1.6).
