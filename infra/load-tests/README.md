# Load tests

> Owner: DevOps/SRE + QA · Status: Current · Results go to [../../docs/cost-and-capacity.md §3](../../docs/cost-and-capacity.md)

| Scenario | Target | When |
|---|---|---|
| Sign-in + learner home | 3× expected peak | Before GA and each term start |
| StudyMate practice answers | 3× peak, p95 < 300 ms | Before GA |
| CBT mock autosave | 1,000 → 10,000 candidates, p95 < 250 ms | Before each exam season |
| Chess realtime | 500 → 5,000 concurrent games | Phase 2 |
| Olympiad live contest | 10,000 contestants with frozen leaderboard | Before each contest |
| Checkout + webhooks | 200 payments/min, zero lost webhooks | Before GA and promotions |
| AI gateway | Peak homework hour, TTFT p95 < 1.5 s | Phase 2 |

Run against staging with production-like data volume; never against production.

## Tools

| Tool | What it covers | Command |
|---|---|---|
| `scripts/load-test.php` | Baseline with no extra tools: weighted public pages, sign-in page, `/healthz`; prints throughput and p50/p95/p99 | `php scripts/load-test.php http://localhost:8080 --concurrency=20 --seconds=30` |
| `k6/signin-and-home.js` | 300 browsing visitors and 60 signing in at once; signed-in homes must not be cached | `k6 run -e BASE_URL=https://staging.iqskool.com infra/load-tests/k6/signin-and-home.js` |
| `k6/checkout-webhooks.js` | 200 signed Paystack webhooks a minute for 5 minutes | `k6 run -e BASE_URL=… -e PAYSTACK_SECRET=… infra/load-tests/k6/checkout-webhooks.js` |

Before a staging run: set `BOT_MIN_SECONDS=0`, leave the Turnstile keys empty, and allow the load generator's address past the edge rate limits; put all three back afterwards. The script refuses production URLs.

## Baseline (local, 2026-12-03)

Apache 2.4 + PHP 8.3 + MariaDB 11.8 on one development container (no Redis, no OPcache tuning), 20 visitors at once for 30 seconds: see the latest run in [../../docs/cost-and-capacity.md §3](../../docs/cost-and-capacity.md). A development container is not a sizing guide; staging runs with k6 set the real numbers before launch.
