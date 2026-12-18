# ADR-007: Client-side code execution by default

- **Date:** 2026-11-18
- **Status:** Proposed
- **Deciders:** Client, Lead Product Developer, Tech lead

## Context

TechKids learners run code on low-end phones with poor connectivity; server execution is costly and risky.

## Decision

Run Blockly, Scratch, Pyodide (Python) and HTML/JS in sandboxed iframes in the browser; grade on the server by re-running in a gVisor/Firecracker runner only for submissions and advanced tracks.

## Consequences

Good: works offline, cheap. Bad: client results can't be trusted for grading, so graded runs are re-executed server-side (step 3.2).
