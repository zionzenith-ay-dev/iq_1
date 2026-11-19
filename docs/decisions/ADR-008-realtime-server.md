# ADR-008: Server-authoritative realtime games in PHP

- **Date:** 2026-11-18
- **Status:** Proposed
- **Deciders:** Client, Lead Product Developer, Tech lead

## Context

Chess, Q-Maths duels and live Olympiad contests need low-latency moves that can't be faked by the client.

## Decision

A long-running PHP (Workerman) WebSocket server validates every move, keeps clocks and reconnects; Glicko-2 ratings per game and age band.

## Consequences

Good: one language across the stack; cheating is hard. Bad: a separate process to scale and monitor (step 2.2).
