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
