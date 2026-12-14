# a0_saas_dev — The SaaS Development Guide (IQSkool edition)

> Owner: Lead Product Developer + Tech lead · Last reviewed: 2026-11-19 · Status: Current (replaces `new-saas-doc-guide.md`)
> Purpose: the one guide to start, rebuild or extend this SaaS from zero — documentation, scaffold, frontend, backend, API, integrated services, quality and deployment (local, cPanel, single VPS, Docker and cloud) — in a fixed order with a gate at every stage. It describes **how** to work and **where** each thing is specified; it never restates a spec that lives in another doc (see the canonical map in Part 3). Business processes are in the companion guide [a0_saas_biz.md](./a0_saas_biz.md).

**Reading order.** Part 1 (what is fixed) → Part 2 (the workflow at a glance) → the stage you are on in Part 4. Parts 5–10 are the reference for frontend, backend, API, services, quality and environments. Part 11 is the prompt pack; Part 12 restarts the whole system from an empty machine.

---

## Contents

1. [What is fixed](#1-what-is-fixed)
2. [The workflow at a glance](#2-the-workflow-at-a-glance)
3. [The documentation system](#3-the-documentation-system)
4. [Stage-by-stage build workflow](#4-stage-by-stage-build-workflow)
5. [Frontend](#5-frontend)
6. [Backend](#6-backend)
7. [API](#7-api)
8. [Integrated services](#8-integrated-services)
9. [Quality gates and CI](#9-quality-gates-and-ci)
10. [Environments and deployment](#10-environments-and-deployment)
11. [The prompt pack](#11-the-prompt-pack)
12. [Start from zero: the restart checklist](#12-start-from-zero-the-restart-checklist)
13. [Templates](#13-templates)
14. [Applying this guide to another SaaS](#14-applying-this-guide-to-another-saas)
15. [Prompt history](#15-prompt-history)

---

## 1. What is fixed

These decisions apply to every stage. Changing one needs a new ADR in [decisions/](./decisions/).

| Area | Decision | Record |
|---|---|---|
| Language and server | **PHP 8.3**, server-rendered pages, **no framework**; Composer only for dev tools (PHPUnit) | ADR-001 |
| Database | **MariaDB 11.8** in production; the schema also runs on MariaDB 10.4+ and MySQL 8.0.19+ (ids are `CHAR(36)`), so cPanel and managed MySQL hosts work; one database, one table prefix per module | ADR-001, ADR-014 |
| Structure | Modular monolith: one file per URL in `public/`, POST-only handlers in `public/handlers/`, **all SQL in `includes/<module>_functions.php`**, copy in `lang/en/*.php` | ADR-004 |
| Tenancy and access | `org_id` on tenant tables; tenant helpers; every object check through **`can()`** (role → relationship → entitlement → consent) | ADR-005 |
| Browser | Strict CSP (`script-src 'self'; style-src 'self'`): no inline JS or CSS; works without JavaScript; SVG charts with classes | — |
| AI | **Self-hosted open-weight models only**, through the internal AI gateway; no third-party AI APIs | ADR-003, ADR-013 |
| Children | Under-13s never self-register; consent recorded; no contact by unrelated adults (SG-01–SG-14) | ADR-006, [safeguarding](./safeguarding-and-child-safety.md) |
| Money | Paystack first; everything **prepaid for 3, 6 or 12 months**, no auto-renewal; amounts only from the price book | ADR-002, ADR-017, ADR-020 |
| Free plan | One taster per subject and course (first StudyMate topic, TechKids Module 1) | ADR-019 |
| Hosting | Plain PHP runs on any host: local, cPanel, single VPS, Docker or cloud VMs behind Cloudflare | ADR-010 |

**Standing rules for every change.** Escape output with `e()` · CSRF on every form (`csrf_field()`), POST-only handlers that redirect (PRG) · `?` placeholders only · `declare(strict_types=1)` · never edit an applied migration (add the next number) · tests with the change · docs in the same commit · no secrets in git · plain English in the UI and docs.

---

## 2. The workflow at a glance

```mermaid
flowchart LR
  S0[Stage 0<br/>Brief and decisions] --> S1[Stage 1<br/>Docs and scaffold]
  S1 --> S2[Stage 2<br/>Environment and CI]
  S2 --> S3[Stage 3<br/>Core includes and database]
  S3 --> S4[Stage 4<br/>Design system and public site]
  S4 --> S5[Stage 5<br/>Sign-in, roles, dashboards]
  S5 --> S6[Stage 6<br/>Billing and entitlements]
  S6 --> S7[Stage 7<br/>Module engines and content]
  S7 --> S8[Stage 8<br/>API, integrations, AI]
  S8 --> S9[Stage 9<br/>Production readiness]
  S9 --> S10[Stage 10<br/>Launch and operate]
```

| Stage | a0_dev.md steps | Gate (all must pass to move on) |
|---|---|---|
| 0 Brief and decisions | — | Product brief and business brief agree; open decisions listed in CLIENT_REQUIREMENTS |
| 1 Docs and scaffold | 0.1 | `python3 scaffold.py --check` green; every doc has an owner; ADRs written |
| 2 Environment and CI | 0.2 | Site runs locally in at least two ways; CI green on a pull request |
| 3 Core includes and database | 0.3, 0.4 | `composer check` green; fresh database migrates twice; data dictionary generated |
| 4 Design system and public site | 0.5, 0.6 | Smoke test passes every public URL; accessibility check has no violations |
| 5 Sign-in, roles, dashboards | 0.7, 0.8, 0.10 | End-to-end journeys pass for every role; wrong role → 403 |
| 6 Billing and entitlements | 0.9 | Paid, failed, repeat and invalid-webhook journeys pass; ledger balances |
| 7 Module engines and content | 1.1–1.7, 2.x, 3.x | Each module's "Done when" in a0_dev; content validation tests pass |
| 8 API, integrations, AI | 2.3, 2.6, 3.5 | OpenAPI contract tests; AI eval gate |
| 9 Production readiness | L.1–L.3, 3.6 | [launch-checklist.md](./launch-checklist.md) 100% |
| 10 Launch and operate | L.4 | Two weeks of SLOs met; [release-management.md §8](./release-management.md) for every release |

**Where you are now** — every progress doc is listed in [progress-tracking.md](./progress-tracking.md); the headline is always [a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026) (step status) and [functionality-summary.md](./functionality-summary.md) (what is live, described or not built).

---

## 3. The documentation system

### 3.1 One canonical document per topic

A topic is written in exactly one place; every other document links to it. If two docs disagree, the canonical one wins and the other is fixed in the same change. The overlap register is [efficiency-and-qa.md §3](./efficiency-and-qa.md).

| Topic | Canonical doc | Generated? |
|---|---|---|
| Product vision, users, modules | [product-brief.md](./product-brief.md) | No |
| Client requirements, acceptance criteria, open decisions (D-xx) | [CLIENT_REQUIREMENTS.md](./CLIENT_REQUIREMENTS.md) | No |
| Build order, step status | [a0_dev.md](./a0_dev.md) (§2b) | No |
| What is live / described / not built | [functionality-summary.md](./functionality-summary.md) | **Yes** (`composer summary`) |
| Content titles and completeness per module | [content-tracker.md](./content-tracker.md) | **Yes** (`composer content`) |
| Architecture | [ARCHITECTURE.md](./ARCHITECTURE.md) · one-page view: [system-design.md](./system-design.md) | No |
| Decisions | [decisions/ADR-001–020](./decisions/) (index: ARCHITECTURE §19) | No |
| Database design and conventions | [DATABASE.md](./DATABASE.md) | No |
| Built tables and columns | [data-dictionary.md](./data-dictionary.md) | **Yes** (`php scripts/db-docs.php`) |
| Files per step and per phase | [dev-stages.md](./dev-stages.md), [file-structure.md](./file-structure.md) | **Yes** (`python3 scaffold.py`) |
| Every planned file with its real status, and the files still needed | [ideal-file-set.md](./ideal-file-set.md) (plan: `docs/file-plan.tsv`) | **Yes** (`composer files`) |
| Pages and dashboards | The page files and `config/dashboards.json` → [page-features.md](./page-features.md) (`composer pages`), [dashboards.csv](./dashboards.csv) | **Yes** (CI-checked) |
| Roles and permissions | [roles.md](./roles.md) · code: `includes/authz_functions.php` | No |
| Sign-in flows | [auth-guide.md](./auth-guide.md) | No |
| Security controls | [security.md](./security.md) | No |
| Children's safety rules (SG-01–SG-14) | [safeguarding-and-child-safety.md](./safeguarding-and-child-safety.md) | No |
| Privacy engineering | [privacy-engineering.md](./privacy-engineering.md) | No |
| Prices, terms, checkout, ledger, tutoring money | [billing.md](./billing.md) (source: `database/seeds/reference/price_book.sql`) | No |
| API | [API.md](./API.md), [openapi.yaml](./openapi.yaml), [api-guide.md](./api-guide.md) | No |
| AI | [ai-integration.md](./ai-integration.md) | No |
| Design system and age bands | [brand-and-design-system.md](./brand-and-design-system.md) | No |
| Accessibility | [accessibility.md](./accessibility.md) | No |
| Content production | [content-guide.md](./content-guide.md) | No |
| Coding conventions | [build-guide.md](./build-guide.md) | No |
| Writing tests | [tdd-guide.md](./tdd-guide.md) | No |
| What is checked before a release | [qa-guide.md](./qa-guide.md) | No |
| Running on your machine | [local-setup.md](./local-setup.md) | No |
| Production cloud deployment and cron | [deployment.md](./deployment.md) | No |
| cPanel, VPS, AWS and Azure hosting | [hosting-guide.md](./hosting-guide.md) | No |
| Infrastructure, environments, SLOs, roadmap | [devops-guide.md](./devops-guide.md) | No |
| Branches, CI, releases, release checklist | [release-management.md](./release-management.md) | No |
| Logs, alerts, runbooks | [observability.md](./observability.md), [runbooks/](./runbooks/README.md) | No |
| Go-live checklist | [launch-checklist.md](./launch-checklist.md) | No |
| Non-engineering open items | [remaining-work.md](./remaining-work.md) | No |
| Operations model | [OPERATIONS.md](./OPERATIONS.md) | No |
| Business plan and numbers | [business-plan.md](./business-plan.md) · business system: [a0_saas_biz.md](./a0_saas_biz.md) | No |
| Prompts and replies | [PROMPT_LOG.md](./PROMPT_LOG.md), [prompt-feedback.md](./prompt-feedback.md) | No |
| Release notes | [changelog.md](./changelog.md) | No |

### 3.2 Rules

1. Every doc starts with the header in Part 13.1 (owner, last reviewed, status, purpose, related).
2. **Generated docs are never edited by hand**; CI fails when the data dictionary, the functionality summary, the content tracker or the ideal file set is out of date, and `scaffold.py --check` fails when a planned file is missing.
3. Facts that live in data (prices, course lists, counts) are linked, not copied. Where a summary must quote them, `tests/Unit/DocsConsistencyTest.php` checks them against the source.
4. Every prompt is logged in PROMPT_LOG.md (interpretation, assumptions, verification, outputs) and its reply summarised in prompt-feedback.md.
5. A decision that changes Part 1 gets an ADR before the code changes.
6. **Every spec doc ends with a Build map**: one row per requirement with an ID (`AU-01`), status (✅ built · ◐ partly · ☐ planned), the build step, and the files that deliver it. `tests/Unit/DocsBuildMapTest.php` fails if a ✅ row names a missing or placeholder file, or a ◐ row names no real file; [functionality-summary.md §4](./functionality-summary.md) counts the rows per doc. When a step ships, its rows move to ✅ in the same commit — the docs never claim more than the code does.

---

## 4. Stage-by-stage build workflow

Each stage lists what to do, the commands that prove it, and the doc that holds the detail. Run the stages in order; inside a stage, follow the a0_dev.md steps in number order.

### Stage 0 — Brief and decisions

- Fill the product brief ([product-brief.md](./product-brief.md), template 13.2) and the business brief ([a0_saas_biz.md](./a0_saas_biz.md) Part 2) on the same day; they must agree on users, modules, markets and prices.
- Record client requirements and open decisions in CLIENT_REQUIREMENTS.md (D-01 …).
- Write the fixed decisions of Part 1 as ADRs (13.5).

### Stage 1 — Docs and scaffold (step 0.1)

- `scaffold.py` is the single source of the file plan: every planned file with its phase, step and purpose. It creates missing files as placeholders, never overwrites, and regenerates `dev-stages.md` and `file-structure.md`. Dashboard pages come from `config/dashboards.json`.

```bash
python3 scaffold.py
```

```bash
python3 scaffold.py --check
```

```bash
python3 scaffold.py --orphans
```

- Placeholder files carry `STATUS: PLACEHOLDER` (pages answer "not built yet", HTTP 501); dashboard pages carry `DASHBOARD PLACEHOLDER` and already render sign-in, menu and plan gate. Remove the marker only when the file is real.
- Write each canonical doc in Part 3 from its template (prompts D01–D30, Part 11).

### Stage 2 — Environment and CI (step 0.2)

- Configuration only from environment variables (`.env`, template `.env.example`; `composer env` creates one with a random `APP_KEY`). `config/*.php` reads them.
- Run the site at least two ways (Part 10.1): Docker for the full stack, plus Nginx/XAMPP/built-in server.
- CI: `.github/workflows/ci.yml` (Part 9.2). A pull request merges only when CI is green.

### Stage 3 — Core includes and database (steps 0.3, 0.4)

- Core includes: bootstrap, db, security, i18n, view, features, validate, audit, events, authz (Part 6.1) with unit tests for each.
- Migrations `database/migrations/NNN_*.sql`, applied by `php scripts/db-migrate.php` (checksums in `sys_migrations`; placeholder files are skipped and not recorded, so they can still be written). Seeds: `database/seeds/reference/` (always) and `database/seeds/demo/` (local and staging only; `users_per_role.sql` runs first).

```bash
composer migrate && composer seed-demo
```

```bash
composer check
```

```bash
php scripts/db-docs.php
```

### Stage 4 — Design system and public site (steps 0.5, 0.6)

- Tokens, components, age-band themes, dark and higher-contrast modes; the `/admin/ui` gallery shows every component in every band (Part 5).
- Public pages from the F prompts; SEO files; branded errors.

```bash
composer smoke -- http://localhost:8080
```

```bash
npm ci --ignore-scripts && npm run a11y -- http://localhost:8080
```

### Stage 5 — Sign-in, roles and dashboards (steps 0.7, 0.8, 0.10)

- Every sign-in flow in [auth-guide.md](./auth-guide.md): email + password with verification, Google/Facebook/LinkedIn, guardian approval for 13–17, child PIN/picture on trusted devices, class codes, phone codes, staff TOTP.
- Dashboards for every role from `config/dashboards.json` (`dashboard_page($path, $body)`); admin, safeguarding and support consoles (step 0.10).

```bash
composer smoke:auth -- http://localhost:8080
```

### Stage 6 — Billing and entitlements (step 0.9)

- Price book → quote → checkout → Paystack (mock locally) → verify → idempotent fulfilment → ledger → receipt → entitlements; plan gates read entitlements only ([billing.md](./billing.md)).

### Stage 7 — Module engines and content (phase 1–3 steps)

- One module at a time, each with its pages, includes, migrations, content and tests (Part 6.3). Content is data under `content/` validated by unit tests; summaries are regenerated (`composer summary`).

### Stage 8 — API, integrations and AI (steps 2.3, 2.6, 3.5)

- API surfaces and contract in Part 7; integrations in Part 8; AI behind the gateway with an evaluation gate.

### Stage 9 — Production readiness (L.1–L.3, 3.6)

- Hardening, pen test, load test, restore drill, observability, privacy review; [launch-checklist.md](./launch-checklist.md) signed.

### Stage 10 — Launch and operate (L.4)

- Weekly release train, freeze windows, rollback ([release-management.md](./release-management.md)); runbooks; the business operating rhythm in a0_saas_biz.md.

---

## 5. Frontend

| Part | Where | Rules |
|---|---|---|
| Tokens | `public/assets/css/tokens.css` | Colours, type, spacing, radius, shadows; light by default (the device's dark setting is not followed); dark mode is the visitor's choice from the theme switch (`data-theme` on `<html>`, cookie `iq_theme`, `theme.js`); higher contrast via `prefers-contrast` |
| Components | `components.css`, `templates/partials/` | Buttons, chips, badges, alerts, fields (`partials/field`), cards, tiles, stats, tables, tabs, quiz questions, topic rows, progress (`svg_progress`), charts (`svg_bar_chart`, `svg_hbar_chart`, `svg_line_chart`) |
| Layouts | `templates/header.php`, `footer.php`, `auth-layout.php`, `dashboard-layout.php`, `dashboard-sidebar.php`, `dashboard-topbar.php` | `public_page()`, `auth_page()`, `dashboard_page()` wrap every page |
| Age bands | `bands.css`, `band_class()` | `body.band-little/junior/teen/senior` on learner pages; read-aloud (`partials/band-theme`) for 5–11 |
| JavaScript | `public/assets/js/app.js`, `dashboard.js` | Progressive enhancement only (sidebar, picture pad, read-aloud, auto-submit); every page works without it |
| Copy | `lang/en/<area>.php` via `t('area.key', [...])` | No hard-coded UI text; missing keys are logged |
| Gallery | `/admin/ui` | Every component and every band; reviewed before UI changes |
| Accessibility | WCAG 2.2 AA; `scripts/a11y-check.js` (axe-core) in CI at desktop, phone and dark | Labels on every field, 4.5:1 contrast, keyboard paths, 48 px targets for ages 5–7 |

Page checklist: title and meta description · one `h1` · escaped output · CSRF on forms · empty, error and success states · 360 px with no sideways scroll · band-appropriate UI for learners.

---

## 6. Backend

### 6.1 Request lifecycle and core includes

```text
Browser → Cloudflare → Nginx/Apache → public/<page>.php
  → includes/bootstrap.php: .env, config, error handlers, request ID, CSP and security headers, session
  → require_login() / require_role() / dashboard_page()  →  can($user, 'ability', $ctx)
  → includes/<module>_functions.php: validate(), db_tx(), SQL with ?, audit(), emit_event()
  → templates + partials with e()  →  HTML      (handlers: POST → redirect with flash or form_fail())
```

| Include | Provides |
|---|---|
| `bootstrap.php` | `env()`, `load_env()`, `config()`, `request_id()`, `app_log()`; loads every library |
| `db_functions.php` | `db_one/all/exec/tx()`, `uuid7()`, `tenant_select/update()` |
| `security_functions.php` | `e()`, CSRF, `require_post()`, `rate_limit()`, `flash()`, `redirect()` |
| `i18n_functions.php` | `t()`, `t_list()`, `format_money()`, `format_date()` |
| `view_functions.php` | `view()`, `render()`, `asset()`, `icon()`, page wrappers, SVG charts, `band_class()` |
| `validate_functions.php` | Rules-array validation |
| `features_functions.php` | Feature switches with dependencies and early access |
| `audit_functions.php` / `events_functions.php` | Append-only audit log; outbox events in the same transaction |
| `authz_functions.php` | `can()`, `authorize()`, relationships, consent |
| `auth_functions.php` | Accounts, sessions, verification, consent, 2FA, phone codes |

### 6.2 Data rules

- UUIDv7 keys from PHP, `DATETIME(3)` in UTC, money as minor units + currency, `org_id` on tenant tables.
- Migrations are append-only: a new file per change; `scripts/check-architecture.php --base=origin/main` blocks edits to applied ones.
- Learning activity goes to `an_learning_events` (pseudonymous) and feeds reports, royalties and analytics (ADR-011).
- Content is data: `content/studymate/<level>/<subject>/subject.json`, `content/techkids/<slug>/course.json`, `content/ednet/cpd/<slug>/course.json`; generators in `scripts/dev/generators/content/`; validated by unit tests.

### 6.3 Module map

| Module | Includes | Main pages | Status source |
|---|---|---|---|
| Accounts, consent, children, classes | `auth_`, `profile_`, `classroom_`, `oauth_`, `authz_` | `/register`, `/login`, `/child-login`, `/class-login`, `/parent/*`, `/teach/classes` | auth-guide.md |
| Billing and catalogue | `billing_`, `catalog_`, `payments/paystack_` | `/pricing`, `/checkout`, `/account/billing`, `/parent/billing` | billing.md |
| StudyMate | `studymate_`, `curriculum_` | `/learn/studymate/*` | content-tracker §2 |
| TechKids | `techkids_` | `/learn/techkids/*`, `/techkids/*` | content-tracker §3 |
| Reports | `progress_` | `/learn/reports`, `/parent/reports`, `/report` | a0_dev step 1.5 |
| EdNet courses, appraisal, credentials | `ednet_cpd_`, `ednet_appraisal_`, `ednet_credentials_` | `/courses/*`, `/teach/appraisal`, `/school/appraisal/*`, `/verify-certificate` | a0_dev steps 2.4, 3.4 |
| Tutor marketplace and sessions | `marketplace_`, `tutoring_` | `/tutor/*`, `/parent/tutors` | billing.md §9c |
| ExamPrep, MindGames, Olympiad | `examprep_`, `mindgames_`, `olympiad_` | public pages now; engines in phases 2–3 | a0_dev §2b |

Adding a feature: migration (if needed) → functions in its include with tests → page(s) and handler(s) → copy in `lang/en` → dashboard entry in `config/dashboards.json` (then `python3 scaffold.py`) → end-to-end checks in `scripts/auth-smoke.php` → docs and `composer summary`.

---

## 7. API

| Surface | Path | Auth | Status |
|---|---|---|---|
| App API (Android wrapper, partner apps) | `/api/v1/*` | App tokens (adults only), scopes | Step 2.6 |
| Partner API | `/api/partner/v1/*` | OAuth2 client credentials | Step 3.5 |
| Staff API | `/admin/api/v1/*` | Staff session + 2FA | Step 2.6 |
| Webhooks in | `/webhooks/paystack` (live), others planned | Provider signatures | Step 0.9 (Paystack) |
| Webhooks out | Signed events to partners | HMAC signatures | Step 2.6 |

Contract: [openapi.yaml](./openapi.yaml) (OpenAPI 3.1), problem+json errors, cursor pagination, idempotency keys on writes, rate limits per plan ([API.md](./API.md)). Every endpoint is a thin file in `public/api/...` calling the same includes as the pages; no SQL in endpoints.

---

## 8. Integrated services

Each service has a local stand-in so the whole product runs offline on a laptop.

| Service | Used for | Settings | Local stand-in | Status |
|---|---|---|---|---|
| Paystack | Checkout, verification, webhooks (later Transfers for payouts) | `PAYSTACK_SECRET`, `PAYSTACK_PUBLIC`, `PAYSTACK_MOCK` | `/dev/paystack` mock gateway | Built (test keys before live) |
| SMTP email | Verification, consent, receipts, lockouts | `MAIL_DRIVER`, `MAIL_HOST…` | `MAIL_DRIVER=log` → `storage/mail/` (`composer mail:last`); Docker: Mailpit | Built |
| Termii SMS | Phone verification and sign-in codes | `SMS_DRIVER`, `TERMII_API_KEY`, `TERMII_SENDER_ID` | `SMS_DRIVER=log` → `storage/sms/` (`composer sms:last`) | Built |
| Google, Facebook, LinkedIn | Social sign-in | `*_CLIENT_ID`, `*_CLIENT_SECRET` | Dev provider (`AUTH_DEVMOCK=1`) | Built; apps to register |
| Redis | Sessions, rate limits, caches | `REDIS_URL` | Files/session fallback | Optional locally |
| Self-hosted AI gateway | Tutor, hints, drafting | `AI_GATEWAY_URL` | Feature off | Step 2.3 |
| Object storage + CDN | Uploads, media, certificates | `config/storage.php` | `storage/uploads/` | Step 2.x |
| Cloudflare | TLS, WAF, cache | DNS | — | Production |
| WhatsApp Business | Parent reports and codes | — | — | Step 1.4 |
| Flutterwave, Stripe | Mobile money, diaspora | — | — | Steps 2.5, 3.5 |

Before turning a service on in production: keys in the secret manager (never in git), the go-live steps in its canonical doc (billing.md for Paystack, auth-guide.md for OAuth and SMS), one live test transaction or message, and an alert for failures.

---

## 9. Quality gates and CI

### 9.1 Test layers

| Layer | Command | Covers |
|---|---|---|
| Lint | `composer lint` | `php -l` on every PHP file |
| Module rules | `composer arch` (`-- --base=origin/main` in CI) | SQL only in `includes/`, prefixes, placeholders, WHERE on UPDATE/DELETE, applied migrations unchanged |
| Unit | `composer test` | Every include, content validation, docs consistency |
| Smoke | `composer smoke` | Every public URL, sign-in redirects, hidden files never served |
| Journeys | `composer smoke:auth` | Sign-up, consent, child and class sign-in, phone codes, checkout, courses, tutoring, StudyMate, TechKids |
| Accessibility | `npm run a11y` | axe-core WCAG 2.2 AA on key pages at desktop, phone and dark |
| Generated docs | `composer docs:check` (`scripts/docs-drift.php --with-db`: scaffold, ideal file set, page features, data dictionary, functionality summary, content tracker) | Docs match the database and the code |
| Browser journeys | `npm run e2e` (Playwright, `tests/E2E`) | Sign-up to payment, learning, games and teaching journeys work in a real browser on desktop and phone |
| Static analysis and style | `composer analyse`, `composer cs` (PHPStan, PHP-CS-Fixer; report-only in CI for now) | No type errors or style drift |

`composer check` runs lint, module rules, the scaffold check and unit tests. Journeys need a running site with demo data.

### 9.2 CI pipeline (`.github/workflows/ci.yml`)

1. **Checks job:** lint → architecture check against the PR base → scaffold check → `composer audit`.
2. **Tests job:** MariaDB 11.8 service → migrate twice → data-dictionary check → seed demo → functionality-summary and content-tracker checks → PHPUnit → built-in server → smoke → journeys → accessibility.

Planned stages (added when their tools are adopted): PHPStan, code style, secret scanning, OpenAPI diff, Playwright journeys, Lighthouse — listed in [release-management.md §0](./release-management.md).

### 9.3 Definition of done (every change)

- [ ] Works on the server-rendered path without JavaScript; 360 px without sideways scroll
- [ ] Access checked with `require_role()` / `can()`; denied cases tested
- [ ] All SQL in includes with placeholders; migration added (never edited)
- [ ] Copy in `lang/en`; escaped output; CSRF on forms
- [ ] Unit tests and journey checks added; `composer check` green; CI green
- [ ] Docs updated in the same commit; generated docs regenerated; changelog entry
- [ ] Safeguarding checklist passed for learner features (safeguarding doc §10)

---

## 10. Environments and deployment

### 10.1 Local (any machine) — detail in [local-setup.md](./local-setup.md)

| Option | Use when | Start |
|---|---|---|
| A Docker (Nginx, PHP-FPM, MariaDB, Redis, Mailpit) | Closest to production | `make up migrate seed-demo` |
| B1 Nginx + PHP-FPM | Linux/macOS without Docker | `infra/nginx/iqskool-local.conf` |
| B2 XAMPP / Apache | Windows or existing XAMPP; MariaDB 11.8 installed separately | `public/.htaccess` + `infra/apache/iqskool-local.conf` |
| B3 PHP built-in server | Quick look, CI | `php -S localhost:8080 -t public scripts/dev-router.php` |
| C Composer | One command per task on top of B | `composer setup && composer serve` |

All options use the same `.env`, the same migrations and seeds, and the same checks (`composer smoke`, `composer smoke:auth`).

### 10.2 cPanel, VPS, AWS and Azure hosting — detail in [hosting-guide.md](./hosting-guide.md)

| Option | Runs | Not for |
|---|---|---|
| cPanel shared hosting | Marketing site, demos, lessons and test checkout | Realtime games, workers, code runner, AI |
| cPanel/WHM on a VPS (EasyApache PHP 8.3, MariaDB 10.11 or MySQL 8.0, Redis, Supervisor) | The whole website plus workers | Realtime and AI until built |
| Single VPS (Ubuntu 24.04, Nginx, PHP-FPM, MariaDB or MySQL, Redis, Supervisor; Ansible) | The whole platform except GPUs, for pilots or a Nigerian data centre | Large scale |
| AWS (ALB, EC2, RDS MySQL/MariaDB, ElastiCache, EFS, SES) or Azure (Application Gateway, VM Scale Set, Azure Database for MySQL, Azure Managed Redis, Azure Files) | Production at any size, with managed database, cache and backups | — |

### 10.3 Docker and cloud production — detail in [deployment.md](./deployment.md) and [devops-guide.md](./devops-guide.md)

| Layer | Production |
|---|---|
| Edge | Cloudflare (TLS, WAF, cache) |
| App | 2+ Nginx + PHP-FPM servers; releases in `releases/<version>` with a `current` symlink |
| Data | MariaDB primary + replica via MaxScale; Redis; object storage + CDN |
| Workers | Supervisor (outbox relay, notifications, grading), cron jobs (deployment.md §7) |
| Later | Realtime server, code runner, GPU servers on an isolated subnet |
| IaC | Terraform (`infra/terraform/`), Ansible (`infra/ansible/`), Docker images (`infra/docker/`) |

Release: CI build → upload release → `php scripts/db-migrate.php` (expand-only) → switch `current` on one server → smoke → switch the rest → reload PHP-FPM. Rollback: point `current` back. Checklist: release-management.md §8.

---

## 11. The prompt pack

Copy a prompt, append the standing rules (11.1), and run it with the product brief attached. Each prompt's output is a file or a set of files, and its **Done when** is the stage gate it serves. IDs are stable: PROMPT_LOG.md and a0_dev.md refer to them.

### 11.1 Standing rules (append to every prompt)

```text
Follow docs/a0_saas_dev.md Part 1 (fixed decisions) and the standing rules. Read the canonical doc for the topic
(Part 3.1) before writing; link to it instead of restating it. Plain PHP 8.3 + MariaDB 11.8, no framework; SQL only in
includes/ with ? placeholders; can() for access; strict CSP (no inline JS or CSS); copy in lang/en; escape with e();
CSRF on every form; never edit an applied migration. Add tests and run composer check; update the docs this change
touches and regenerate generated docs; log the prompt in docs/PROMPT_LOG.md. No secrets, no third-party AI APIs,
children's safety rules SG-01–SG-14 apply.
```

### 11.2 Track D — documentation (D01–D30)

| ID | Produces | Done when |
|---|---|---|
| D01 | `README.md`: what it is, quick start, demo logins, doc map | Every doc linked; quick start works on a clean machine |
| D02 | `product-brief.md` | Agrees with the business brief |
| D03 | `scaffold.py` file plan → `file-structure.md`, `dev-stages.md` | `scaffold.py --check` green |
| D04 | `system-design.md` (one-page overview) | Links every canonical doc |
| D05 | `ARCHITECTURE.md` + ADRs | ADR index matches `decisions/` |
| D06 | `roles.md` | Matches `config/dashboards.json` and `can()` |
| D07 | `value-pathways.md` | Each plan's additions stated |
| D08 | `brand-and-design-system.md` | Gallery `/admin/ui` matches |
| D09 | `content-guide.md` | Content files validate |
| D10 | `safeguarding-and-child-safety.md` (rule IDs) | DSL sign-off |
| D11 | `build-guide.md` | A new developer ships a page from it |
| D12 | `DATABASE.md` + generated `data-dictionary.md` | `db-docs.php --check` green |
| D13 | `auth-guide.md` | Every flow has a journey check |
| D14 | `workflows.md` | Every journey ends somewhere real |
| D15 | `page-features.md` (generated) | Regenerated from the page files by `scripts/docs-pages.php`; CI checks it |
| D16 | `dashboards.csv`, `dashboards-backend.csv` | Generated from `dashboards.json` |
| D17 | `API.md` | Matches `openapi.yaml` |
| D18 | `api-guide.md` | Quick start runs against staging |
| D19 | `ai-integration.md` | Eval gate defined |
| D20 | `tdd-guide.md`, `qa-guide.md` | Test layers match Part 9 |
| D21 | `accessibility.md`, `security.md` | a11y check and review checklist in use |
| D22 | `deployment.md`, `hosting-guide.md` | A release and a restore rehearsed |
| D23 | `devops-guide.md`, `release-management.md` | CI and release checklist in use |
| D24 | `user-guide.md` | Every built feature marked ✅ |
| D25 | `launch-checklist.md`, `remaining-work.md` | Owners on every line |
| D26 | `business-plan.md` | Finance owns the numbers |
| D27 | `ceo-roadmap.md` | Board reviewed |
| D28 | `saas-review.md` (review and rating) | Updated at each phase gate |
| D29 | `PROMPT_LOG.md`, `prompt-feedback.md` | Every prompt logged |
| D30 | `decisions/ADR-000-template.md`, `changelog.md` | Changelog entry per release |

### 11.3 Track F — frontend (F01–F25)

| ID | Produces |
|---|---|
| F01 | Layouts and design system: tokens, components, bands, dark and contrast, `/admin/ui` |
| F02 | Home page `/` |
| F03–F08 | One landing page per module: `/studymate`, `/techkids`, `/examprep`, `/mindgames`, `/olympiad`, `/ednet` (plus `/resource-hub`) |
| F09 | Pricing `/pricing` from the price book |
| F10 | How it works `/how-it-works` |
| F11 | Audience pages `/parents`, `/schools`, `/teachers` |
| F12 | About and careers |
| F13 | Contact and sales forms |
| F14 | Help centre `/help`, `/help/article` |
| F15 | Blog `/blog`, `/blog/post` |
| F16 | Events `/olympiad`, `/olympiad/event` |
| F17 | Leaderboards `/leaderboard` (display names only) |
| F18 | Certificate verification `/verify-certificate` |
| F19 | Legal pages `/legal/*` |
| F20 | Sign-in pages: register, login (email, phone code), verify, reset, consent, child and class sign-in, 2FA |
| F21 | Search `/search` |
| F22 | Status and changelog |
| F23 | Error pages 404, 403, 419, 500, 503 |
| F24 | SEO: sitemap, robots, structured data, share images |
| F25 | Frontend quality pass: smoke, accessibility, 360 px, performance budget |

### 11.4 Track B — backend (B01–B20)

| ID | Produces |
|---|---|
| B01 | Auth handlers, sessions, lockout, verification, consent, 2FA, phone codes |
| B02 | Dashboard shell from `config/dashboards.json` |
| B03 | Account pages `/account/*` |
| B04 | Learner dashboard `/learn` (bands, plan, continue, subjects, courses, sessions) |
| B05 | Parent dashboard `/parent/*` (children, devices, reports, billing, tutors) |
| B06 | Teacher dashboard `/teach/*` (classes, appraisal, courses) |
| B07 | School dashboard `/school/*` |
| B08 | Other roles: tutor, judge, sponsor, author, game and exam managers, finance |
| B09 | Module workspace pages, once per module (StudyMate, TechKids, ExamPrep, MindGames, Olympiad, EdNet) |
| B10 | Admin console `/admin/*` |
| B11 | Growth, partners and management views |
| B12 | Support desk `/support/*` |
| B13 | Notifications: email, SMS, WhatsApp, in-app |
| B14 | Checkout and payments (prepaid terms, Paystack, ledger, entitlements) |
| B15 | Safeguarding queue `/safeguarding/*` |
| B16 | Reports and analytics |
| B17 | Feature switches and demo pipeline |
| B18 | Background jobs and cron (deployment.md §7) |
| B19 | Seeds and demo data (one account per role, demo classes, content progress) |
| B20 | Backend quality pass: journeys for every role, architecture check, generated docs |

### 11.5 Track A — API (A01–A10)

| ID | Produces |
|---|---|
| A01 | API foundation `/api/v1/`: tokens, scopes, problem+json, rate limits, idempotency |
| A02 | Auth API for apps (adults; learner sign-in on trusted devices) |
| A03 | Me and account endpoints |
| A04 | Catalogue endpoints per module |
| A05 | Progress and results endpoints |
| A06 | Events and competitions endpoints |
| A07 | Organisation endpoints (classes, seats, rosters) |
| A08 | Webhooks out |
| A09 | Developer portal `/developers` |
| A10 | API quality pass: contract tests against `openapi.yaml` |

### 11.6 Phase prompts (P0–P20)

| ID | Purpose | Canonical doc |
|---|---|---|
| P0 | Bootstrap the doc system and scaffold | this guide, Part 3–4 |
| P1 | System design and data model | ARCHITECTURE, DATABASE |
| P2 | Public site and design system | brand-and-design-system |
| P3 | Auth, roles and dashboards | auth-guide, roles |
| P4 | Module engines (one per module) | ARCHITECTURE §8, content-guide |
| P5 | Payments, plans and billing | billing |
| P6 | API, webhooks and developer docs | API, api-guide |
| P7 | AI integration | ai-integration |
| P8 | Admin, progressive release and support | roles, OPERATIONS |
| P9 | Quality, accessibility and security | qa-guide, accessibility, security |
| P10 | DevOps and deployment | devops-guide, deployment, hosting-guide |
| P11 | Documentation refresh (regenerate, resolve overlaps) | efficiency-and-qa §3 |
| P12 | Launch readiness | launch-checklist |
| P13 | Business documents | a0_saas_biz |
| P14 | Continuous improvement (repeat each phase) | saas-review |
| P15 | Release management and environments | release-management |
| P16 | Observability, SLOs and incidents | observability |
| P17 | Privacy engineering and the data lifecycle | privacy-engineering |
| P18 | Billing engineering and revenue data | billing |
| P19 | Analytics instrumentation and experiments | tracking-plan |
| P20 | Scale, performance, localisation, mobile and cost | cost-and-capacity, localisation |

---

## 12. Start from zero: the restart checklist

Use this to bring the whole system up on a new machine, a new team member's laptop or a fresh server.

1. **Clone** the repository; install PHP 8.3 (pdo_mysql, mbstring, sodium, curl, openssl, intl), MariaDB 11.8, Composer 2, Node 20+ (for the accessibility check) — or only Docker for Option A.
2. **Configure:** `composer env` (creates `.env` with a random `APP_KEY`), then set `DB_*` and `APP_URL`.
3. **Database:** create the database and user (local-setup.md step 1), then:

```bash
composer migrate && composer seed-demo
```

4. **Run** the site with one option from 10.1 and open `APP_URL`.
5. **Prove it:**

```bash
composer check
```

```bash
composer smoke -- http://localhost:8080 && composer smoke:auth -- http://localhost:8080
```

6. **Regenerate generated docs** after any schema, page or content change:

```bash
composer docs:generated
```

7. **Sign in** with the demo accounts (README, password `IQSkool-Demo-2026`): learner, parent, teacher, tutor, school, staff; class codes `DEM-P4B` / `DEM-J2G`.
8. **Read** a0_dev.md §2b for the next step and functionality-summary.md for the current state, then follow Part 4.
9. **Deploy** a staging copy with hosting-guide.md (single VPS) or deployment.md (cloud) before any customer data exists.

---

## 13. Templates

### 13.1 Doc header

```markdown
# IQSkool — {{Title}}

> Owner: {{role}} · Last reviewed: {{YYYY-MM-DD}} · Status: {{Current | Draft | Superseded}}
> Purpose: {{one sentence}}. Related: {{links to the canonical docs this one depends on}}
```

### 13.2 Product brief

| Field | Answer |
|---|---|
| Name, one-line promise | |
| Users and roles | |
| Modules and what each delivers | |
| Markets, currencies, languages | |
| Plans and prices (source: price book) | |
| Ages and safety constraints | |
| Success metrics (activation, retention, learning impact, revenue) | |
| Fixed technology decisions (Part 1) | |
| Open decisions (D-xx) | |

### 13.3 Module spec

Purpose · users and plans · pages (URL, role, plan) · data (tables, prefix) · events · content source · safety rules (SG IDs) · Done when · journeys to test.

### 13.4 Page spec (header of every page file)

```php
/**
 * IQSkool — {{what the page does}} (/{{url}}?{{params}}). Roles: {{roles}} · Step {{x.y}}
 * Spec: {{canonical doc §}}
 */
```

### 13.5 ADR

`decisions/ADR-000-template.md`: context · decision · options considered · consequences · follow-up.

### 13.6 Release notes entry

`changelog.md` under **Unreleased**: Added / Changed / Fixed, one plain-English line per change, written for customers.

---

## 14. Applying this guide to another SaaS

1. Copy the repository skeleton (`scaffold.py`, `includes/` core files, `templates/`, `public/assets/`, `scripts/`, `infra/`, `.github/`, `docs/` templates).
2. Replace the product brief, `config/dashboards.json` (roles and pages), `config/bands.php` (or remove age bands), the price book seed and `lang/en/*`.
3. Rewrite Part 1 decisions as your own ADRs; keep the standing rules.
4. Keep the doc set of Part 3 (drop the EdTech-only docs: safeguarding, content production, age bands, if they don't apply).
5. Run Part 12, then Part 4 stage by stage.

---

## 15. Prompt history

The prompts that produced and reshaped this guide, kept word for word.

```text
now in a more professional way can you - write the saas complete dev prompt and doc guide for any new saas
for example IQskool SaaS - an edtech with techkids, studymate, examprep and mindgames (chess, scrabble ... ) ,
Q-Olympiad and edNet (educator growth and productivity platform ) as "new saas doc guide"
* to follow the complete doc file structure for this project to handle any new saas doc ( so as to be able used
  subsequently used to develop all frontend file and then backend file and then manage all API and Any other part
  of the saas. )
* ensure you add this prompt to the write doc file also
* add any other ideal part to the doc to ensure premium  professional saas dev
```

```text
Now update the new_saas_dev_guide and new_saas_business_guide doc (rename them into a0_saas_dev, a0_saas_biz) and
then ensure they integrate all modifications in this saas so that the guide wil be a reliable guide to be used to
start this saas anytime there is need for it - for docs, scafold, frontend, backend, api and all functionalities or
integrated services and business process.
- ensure the files are professional enough for premium saas with clear workflow. Avoid all overlaps and any
  ambiguity and foluc on the existing tech stack and deployment for local- cpanel vps-docker and even cloud options.
```

Full history with interpretations: [PROMPT_LOG.md](./PROMPT_LOG.md) (PL-001 onwards).
