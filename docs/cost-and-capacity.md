# IQSkool — Cost and Capacity

> Owner: DevOps/SRE + Finance · Last reviewed: 2026-11-18 · Status: Current (estimates to be replaced by measured values)
> Purpose: cost per active user, capacity limits and load-test results. Related: [ARCHITECTURE.md §11.6](./ARCHITECTURE.md) · [observability.md](./observability.md)

## 1. Cost per active learner (monthly)

| Component | Driver | How we measure | Target |
|---|---|---|---|
| Hosting (app, DB, Redis, storage, CDN) | Requests, storage | Cloud bill ÷ monthly active learners | Measured after launch |
| Self-hosted AI (GPUs) | AI requests, tokens | GPU hours ÷ AI-active learners (`ai_usage`) | Within budget D-05 |
| Messaging (SMS, WhatsApp, email) | Reports, OTPs | Provider invoices ÷ active households | Prefer WhatsApp/email over SMS |
| Payments | % of revenue | Provider fees | Bank transfer and annual plans to lower fees |
| Video delivery | Minutes watched | CDN bill | 240p default in Lite mode |

Alert when any component's cost per learner rises 20% month on month.

## 2. Capacity limits (to confirm by load tests)

| Component | Starting capacity | Scale trigger |
|---|---|---|
| App servers (2 × 4 vCPU) | ~1,500 requests/s cached, ~300/s dynamic | CPU > 60% at peak |
| MariaDB primary | Writes for ~50k concurrent learners | Replica lag, write latency |
| Realtime server | ~5,000 concurrent connections | CPU > 60% or > 4,000 rooms |
| GPU servers | 2 small + 2 large at phase 2 start | Queue depth, TTFT p95 > 1.5 s |
| Code runner | Per-tier concurrency quotas | Queue age > 30 s |

## 3. Load-test plan

Top journeys at **3× expected peak** before launch and each exam season: sign-in, practice answer, CBT autosave (1,000 → 10,000 candidates), chess (500 concurrent games), checkout. Record results here (date, version, peak handled, bottleneck, fix).

| Date | Version | Journey | Peak handled | Bottleneck | Fix |
|---|---|---|---|---|---|
| 2026-12-03 | branch `claude/pensive-mayer-a0ncva` | Public pages, sign-in page and `/healthz` mix (`php scripts/load-test.php`, 20 at once, 30 s) on one development container: Apache 2.4, PHP 8.3, MariaDB 11.8, no Redis | 1,314 requests/s, p50 13 ms, p95 28 ms, p99 37 ms, 0 errors | None reached at this load (CPU of the shared container) | Baseline only: staging k6 runs (`infra/load-tests/k6/`) set the launch numbers |

## 4. Performance budgets

Server p95 < 300 ms on core pages; Core Web Vitals green on mid-range phones; core page weight < 300 KB in Lite mode.
