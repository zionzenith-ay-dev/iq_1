# IQSkool — System Design

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current
> Purpose: requirements and design decisions in one place. Related: [ARCHITECTURE.md](./ARCHITECTURE.md) (detail) · [DATABASE.md](./DATABASE.md) · [API.md](./API.md) · [security.md](./security.md)

## 1. Functional requirements (summary)

The full list with acceptance criteria is in [CLIENT_REQUIREMENTS.md §8](./CLIENT_REQUIREMENTS.md). Groups:

| Group | Requirements |
|---|---|
| Accounts | Guardian sign-up (email/phone OTP), up to 6 children, PIN/picture login for under-13s, school rosters, 2FA for staff, export/delete |
| StudyMate | Four levels, diagnostic, roadmap, lessons, adaptive practice, SRS, labs, AI study buddy (13+) |
| TechKids | 18 courses, labs (Blockly, Scratch, Pyodide, HTML/JS sandbox, server runner), projects, portfolio |
| ExamPrep | Item bank, CBT simulator, mocks, gap analysis, predicted score, class mocks |
| MindGames | Chess, Q-Maths, Q-Code, word-tile game, Q-Lang; ratings, leagues, tournaments |
| Olympiad | Challenge ladder, live contests, integrity review, ratings, certificates |
| EdNet | Appraisal, CPD, certification, resources, Ed-Connect, productivity |
| Platform | Price book, billing, entitlements, notifications, gamification, offline, admin, safeguarding |

## 2. Non-functional requirements

| Area | Target |
|---|---|
| Performance | Server p95 < 300 ms on core pages; LCP < 4 s on 3G; learner page JS ≤ 80 KB |
| Availability | 99.9% monthly; 99.95% in exam seasons |
| Scale | 1M registered learners, 50k concurrent users without redesign |
| Offline | Practice, lessons and quests usable offline; sync without duplicates |
| Security | OWASP ASVS L2 (L3 for auth, payments, consent) |
| Privacy | Data minimisation; pseudonymous analytics and AI |
| Accessibility | WCAG 2.2 AA |
| Recoverability | RPO ≤ 15 min, RTO ≤ 4 h |

## 3. Architecture

Plain PHP 8.3 modular monolith on Nginx + PHP-FPM; MariaDB 11.8 primary + replicas via MaxScale; Redis; object storage; PHP Workerman realtime server; PHP queue workers under Supervisor; isolate-based code runner; self-hosted AI platform (PHP gateway + vLLM on own GPUs). Diagram and containers: [ARCHITECTURE.md §5](./ARCHITECTURE.md).

## 4. Request lifecycle

```text
Browser → Cloudflare (TLS, WAF, cache) → load balancer → Nginx
 → PHP-FPM: public/<page>.php
 → includes/bootstrap.php: config, request ID, CSP headers, Redis session, rate limit
 → require_role() / can(): role → relationship → entitlement → consent
 → includes/<feature>_functions.php: validate, db_tx(), SQL with ?, emit_event()
 → templates/ + partials/ with e() escaping → HTML (or api_json() for /api)
```

## 5. Data model overview

One MariaDB database (`iqskool`) with a table prefix per module (`acc_`, `org_`, `prf_`, `cns_`, `cat_`, `bil_`, `cur_`, `cnt_`, `sm_`, `tk_`, `ep_`, `ol_`, `mg_`, `en_`, `gm_`, `cls_`, `ntf_`, `sg_`, `ai_`, `an_`, `aud_`, `sys_`) and a separate `iqskool_ai` database for retrieval vectors. All tables and DDL: [DATABASE.md](./DATABASE.md).

## 6. Money flows

```text
Checkout (price from cat_prices) → Paystack/Flutterwave/Stripe → webhook (signature, store raw)
 → verify with provider API → bil_payments + ledger entries (double entry) → bil_subscriptions
 → bil_entitlements → Redis cache → can() checks everywhere
Renewal → reminder (3 days) → charge → dunning (day 1, 3, 7) → 7-day grace → Free plan (progress kept)
Refund → approval → provider refund → reversing ledger entries
```

Detail: [billing.md](./billing.md).

## 7. Notifications

In-app first; email, SMS (Termii), WhatsApp Business and web push. Preferences per channel and topic, quiet hours, no direct messages to under-13s outside the app, parent copies for child notifications. Queue with retries in Redis.

## 8. Search

MariaDB FULLTEXT on catalogue, lessons, resources and help articles, filtered by band and entitlement. Dedicated search engine only if needed.

## 9. Files and media

Object storage (S3/R2): public media behind the CDN, private files (submissions, certificates, exports) via signed URLs. Uploads are virus-scanned; video transcoded to an HLS ladder including 240p/360p.

## 10. Caching

Cloudflare for public pages and assets; Redis for sessions, entitlements (10 min), rate limits, leaderboards, rendered fragments; OPcache for PHP; HTTP `ETag` on JSON.

## 11. Background jobs

Supervisor workers (outbox relay, notifications, grading, AI batch) and cron jobs (renewals, reconciliation, reports, partitions, retention). List: [a0_dev.md §12](./a0_dev.md).

## 12. Observability

Request IDs in every log line, structured JSON logs, error tracking, uptime checks from two regions, business alerts (payments, sign-ups, queues, AI cost). See [observability.md](./observability.md).

## 13. Scaling path

Add PHP app servers → add replicas → separate realtime/worker/code-runner servers → GPU servers on queue depth → move a hot module's tables to its own MariaDB cluster → regional clusters for residency. Triggers: [DATABASE.md §12](./DATABASE.md), [cost-and-capacity.md](./cost-and-capacity.md).

## 14. Risks and mitigations

| Risk | Mitigation |
|---|---|
| Child-safety incident | No free chat under 13, moderation, safeguarding SLAs, background checks |
| Exam-season overload | Load tests at 3× peak, pre-scaling, change freeze |
| AI quality or cost | Eval gate, pre-authored hints first, quotas, small-model routing |
| Payment failures | Two African providers, bank transfer and USSD, daily reconciliation |
| Tenant data leak | Tenant-scoped helpers, CI check, leakage tests |
| Small team | Plain PHP, written runbooks, generated docs, ADRs |
