# IQSkool — System Design (one-page overview)

> Owner: Tech lead · Last reviewed: 2026-11-19 · Status: Current
> Purpose: the system on one page: targets, how a request flows, and where each topic is specified. The detail lives in one place per topic (links below); this page doesn't repeat it. Reworked 19 Nov 2026 (efficiency-and-qa.md D-01).

## 1. Non-functional targets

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

## 2. How a request flows

```text
Browser → Cloudflare (TLS, WAF, cache) → load balancer → Nginx
 → PHP-FPM: public/<page>.php
 → includes/bootstrap.php: config, request ID, CSP headers, Redis session, rate limit
 → require_role() / can(): role → relationship → entitlement → consent
 → includes/<feature>_functions.php: validate, db_tx(), SQL with ?, emit_event()
 → templates/ + partials/ with e() escaping → HTML (or api_json() for /api)
```

## 3. Where each topic is specified

| Topic | Canonical document |
|---|---|
| Functional requirements and acceptance criteria | [CLIENT_REQUIREMENTS.md §8](./CLIENT_REQUIREMENTS.md) |
| Components, modules, AI, offline, scaling path | [ARCHITECTURE.md](./ARCHITECTURE.md) (§5 containers, §7 backend, §8 modules, §11 AI, §13 Africa-first, §14 infrastructure) |
| Decisions and their reasons | [decisions/](./decisions/) (ADR-001–020, index in ARCHITECTURE.md §19) |
| Tables, prefixes, partitions, scaling triggers | [DATABASE.md](./DATABASE.md) |
| Endpoints, errors, rate limits, webhooks | [API.md](./API.md) · [openapi.yaml](./openapi.yaml) · [api-guide.md](./api-guide.md) |
| Who may do what (`can()`) | [roles.md](./roles.md) · `includes/authz_functions.php` |
| Sign-in flows | [auth-guide.md](./auth-guide.md) · controls: [security.md](./security.md) |
| Money: prepaid terms, Paystack, ledger, entitlements | [billing.md](./billing.md) |
| Children's safety and privacy | [safeguarding-and-child-safety.md](./safeguarding-and-child-safety.md) · [privacy-engineering.md](./privacy-engineering.md) |
| Notifications, search, files, caching | [ARCHITECTURE.md §9](./ARCHITECTURE.md) |
| Background jobs and cron | [deployment.md §7](./deployment.md) |
| Logs, alerts, SLOs | [observability.md](./observability.md) · [devops-guide.md §5](./devops-guide.md) |
| Build order and status | [a0_dev.md](./a0_dev.md) (§2b) |

## 4. Top risks

| Risk | Mitigation |
|---|---|
| Child-safety incident | No free chat under 13, moderation, safeguarding SLAs, background checks |
| Exam-season overload | Load tests at 3× peak, pre-scaling, change freeze |
| AI quality or cost | Eval gate, pre-authored hints first, quotas, small-model routing |
| Payment failures | Two African providers, bank transfer and USSD, daily reconciliation |
| Tenant data leak | Tenant-scoped helpers, CI check, leakage tests |
| Small team | Plain PHP, written runbooks, generated docs, ADRs |
