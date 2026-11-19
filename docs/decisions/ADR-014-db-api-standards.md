# ADR-014: Database and API standards

- **Date:** 2026-11-18
- **Status:** Accepted
- **Deciders:** Client, Lead Product Developer, Tech lead

## Context

Many modules and contributors must produce consistent tables and endpoints.

## Decision

As defined in DATABASE.md and API.md: one table prefix per module, UUIDv7 keys, UTC DATETIME(3), money in minor units, tenant helpers; REST with OpenAPI 3.1 and problem+json errors.

## Consequences

Good: predictable schema and API. Bad: conventions must be checked — the architecture check enforces prefixes and placeholders.
