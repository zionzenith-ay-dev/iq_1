# ADR-004: Modular monolith in plain PHP

- **Date:** 2026-11-18
- **Status:** Accepted
- **Deciders:** Client, Lead Product Developer, Tech lead

## Context

Six product modules (StudyMate, TechKids, ExamPrep, MindGames, Olympiad, EdNet) must share accounts, billing and safety, and a small team has to run them.

## Decision

One codebase and one database. Each module owns a table prefix and its `includes/<module>_functions.php`; modules talk through function calls and the `sys_outbox` events table. Separate processes only where they must run long: realtime server, queue workers, code runner and the AI gateway.

## Consequences

Good: one deploy, simple transactions across modules, cheap hosting. Bad: module boundaries depend on discipline — enforced by `scripts/check-architecture.php` (SQL only in `includes/`, registered prefixes) in CI. Neutral: a module can be split out later along its prefix.
