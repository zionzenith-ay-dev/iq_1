# ADR-001: PHP 8.3 + MariaDB, server-rendered pages, no framework

- **Date:** 2026-11-18
- **Status:** Accepted
- **Deciders:** Client (founder), Lead Product Developer, Tech lead

## Context

The existing site is PHP. The team and hosting market in Nigeria know PHP well. Users are on low-end Android phones and slow networks. An earlier draft proposed a TypeScript stack (Next.js, NestJS, PostgreSQL), which would need more specialised skills and heavier infrastructure.

## Decision

Build IQSkool in **plain PHP 8.3** with **MariaDB 11.8**: server-rendered pages (one file per URL), POST-only handlers, all SQL in `includes/<subject>_functions.php`, no framework. Composer only for small vetted libraries.

## Options considered

| Option | Pros | Cons |
|---|---|---|
| Plain PHP + MariaDB (chosen) | Fast pages on 3G, cheap hosting (VPS/cPanel/cloud), easy hiring, simple ops, client preference | We build our own helpers; discipline needed (enforced by CI checks) |
| Laravel/Symfony | Batteries included | Framework lock-in, heavier, client prefers no framework |
| TypeScript stack (Next.js, NestJS, PostgreSQL) | Rich client apps, shared types | More skills and infrastructure; heavier pages |

## Consequences

Good: light pages, low cost, portable to any host including a Nigerian data centre. Bad: realtime needs a long-running PHP server (Workerman); no row-level security in MariaDB, so tenant isolation is enforced by helpers, CI checks and tests. Neutral: vLLM (Python) remains as the GPU serving runtime behind the PHP AI gateway.

## Follow-up

Architecture, database, API and operations docs rewritten (done 2026-11-18); `scaffold.py` encodes the structure.
