# IQSkool — Architecture and Live-Development Guide (for the dev team)

> **Who this is for:** every developer, tester and tech lead who changes IQSkool. It explains **what the front end and back end are built with, why, where each part lives, and how to change the SaaS safely while it is live** (from launch on 1 January 2027 onward). The deep reference is [ARCHITECTURE.md](./ARCHITECTURE.md); this guide is the working summary and the team's rulebook. Added for PL-067.

## Contents

1. [The short answer: a modular monolith, not microservices](#1-the-short-answer-a-modular-monolith-not-microservices)
2. [The map: every part and where it lives](#2-the-map-every-part-and-where-it-lives)
3. [Front end](#3-front-end)
4. [Back end](#4-back-end)
5. [Module boundaries and how to add a module](#5-module-boundaries-and-how-to-add-a-module)
6. [Data and migrations](#6-data-and-migrations)
7. [Working on the live SaaS](#7-working-on-the-live-saas)
8. [Quality gates (run before every push)](#8-quality-gates-run-before-every-push)
9. [Team management: ownership, branches, reviews, docs](#9-team-management-ownership-branches-reviews-docs)
10. [Upgrade path: staying fast, competitive and easy to use](#10-upgrade-path-staying-fast-competitive-and-easy-to-use)
11. [When to split out a service, and how](#11-when-to-split-out-a-service-and-how)
12. [Where to read more](#12-where-to-read-more)

---

## 1. The short answer: a modular monolith, not microservices

IQSkool is **one PHP 8.3 application with strictly separated feature modules** (a *modular monolith*), backed by **one MariaDB database** in which each module owns its own table prefix. Pages are **rendered on the server**; the browser gets small **vanilla JavaScript modules** that add behaviour on top (progressive enhancement). There is **no front-end framework** (no React/Vue) and **no back-end framework** (no Laravel/Symfony).

A few workloads that behave differently run as **separate long-running processes** next to the app — these are the only "services":

| Separate process | Why it is separate | Folder |
|---|---|---|
| Queue workers and cron jobs | Slow or scheduled work (emails, grading, reports, payouts, renewals) must not slow a page | `services/workers/`, `scripts/cron.php` |
| Realtime server (WebSocket) | Live games and contests hold open connections | `services/realtime/` |
| Code runner | Learner code is untrusted and runs in a sandbox with no network | `services/code-runner/` |
| Self-hosted AI gateway | GPU models, strict isolation; no learner data leaves IQSkool's servers | `ai-gateway/` |

**Why not microservices now?** A small team ships faster with one codebase, one deploy, one database and one test run. Microservices add network calls, distributed failures, separate deploys and data copying — costs that pay off only at a scale and team size IQSkool does not have yet. The modules are already separated (own functions file, own tables, own copy, own tests), so any one of them can be lifted out later without a rewrite (§11).

| Decision | Choice | Main reason |
|---|---|---|
| App shape | Modular monolith | Speed of change for a small team; one deploy |
| Back end | Plain PHP 8.3, `declare(strict_types=1)`, PDO | Cheap, widely hosted in Nigeria, junior-readable |
| Front end | Server-rendered HTML + CSS design system + vanilla JS ES modules | Fast first paint on 3G and low-end Android phones |
| Database | MariaDB 11.8 (MySQL 8.4 also tested) | One engine for data, search and AI retrieval |
| Cache/queues | Redis 7 (sessions, cache, queues, rate limits) | Simple, fast, well known |
| Payments | Paystack first, behind a provider adapter | Entitlements never depend on one provider |
| AI | Self-hosted open-weight models only | Child data stays on IQSkool infrastructure |

---

## 2. The map: every part and where it lives

```mermaid
flowchart LR
  B[Browser / PWA / Android TWA] --> CF[CDN + WAF]
  CF --> NG[Nginx + PHP-FPM]
  NG --> P[public/*.php pages]
  NG --> H[public/handlers/*.php POST only]
  NG --> A[public/api/v1 JSON API]
  NG --> W[public/webhooks Paystack etc.]
  P & H & A & W --> I[includes/*_functions.php all logic and SQL]
  P --> T[templates/ layouts and partials]
  T --> L[lang/en/*.php copy]
  I --> DB[(MariaDB)]
  I --> R[(Redis)]
  I --> AI[ai-gateway self-hosted]
  WK[services/workers + scripts/cron.php] --> DB
  RT[services/realtime] --> R
```

| Folder | Holds | Rule of thumb |
|---|---|---|
| `public/` | One PHP file per URL; `handlers/` (form posts), `api/v1/` (JSON), `webhooks/`, `assets/` (CSS, JS, images) | No SQL here; call functions |
| `includes/` | `<module>_functions.php` — all business logic and every SQL query | The only place SQL lives |
| `templates/` | Layouts (`public`, `dashboard`, `auth`, `dev`), `partials/`, `emails/` | Escape everything with `e()` |
| `lang/en/` | Every visible word (`t()`, `t_list()`) | No hard-coded copy in pages |
| `config/` | Settings from environment variables; `dashboards.json` (sidebars), `price_book.php`, `features.php` | Secrets only in `.env`, never in git |
| `database/` | `migrations/` (forward-only), `seeds/reference/`, `seeds/demo/`, generated `schema.sql` | Never edit an applied migration |
| `content/` | Curriculum and course content as data | Changed without code |
| `services/` | Workers, realtime server, code runner, Supervisor config | Long-running processes |
| `ai-gateway/` | AI gateway, prompts, model serving configs, evals | Isolated subnet in production |
| `scripts/` | CLI tools: migrate, seed, checks, cron jobs, doc generators | Each prints usage in its header |
| `tests/` | `Unit/`, `Feature/Pages/`, `Feature/Api/`, `E2E/` (Playwright) | A test with every change |
| `infra/` | Docker, Nginx/Apache, Terraform, Ansible, monitoring, load tests | Infrastructure as code |
| `docs/` | Specs, guides, generated docs, `file-plan.tsv` | Updated in the same commit as the code |

---

## 3. Front end

**What it is:** HTML rendered by PHP on the server, styled by one design-system stylesheet, with small JavaScript modules that *enhance* pages that already work without JavaScript.

| Piece | Where | Notes |
|---|---|---|
| Page shells | `templates/layout.php`, `dashboard-layout.php`, `auth-layout.php`, `dev-layout.php` | Chosen by `public_page()`, `dashboard_page()`, `auth_page()`, `dev_page()` |
| Reusable blocks | `templates/partials/` (price cards, announcement bar, social bar, EdNet hub, forms…) | Build a partial once, reuse it everywhere |
| Sidebars | `config/dashboards.json` | One entry per role page; no hand-coded menus |
| Styles | `public/assets/css/` design tokens, light/dark themes, age bands | No inline `style=""` (strict CSP) |
| Behaviour | `public/assets/js/*.js` ES modules (`app.js`, `currency.js`, `theme.js`, `announcements.js`, `cbt.js`, `chess-board.js`…) | No inline `<script>`; hook on `data-*` attributes |
| Copy | `lang/en/*.php` | `t('module.key')`; prices through `money_html()` / `money_text()` so the currency menu converts them |
| Offline | Service worker + `offline-sync.js` | Learner practice keeps working on bad networks |

**Front-end rules**

1. The page must work with JavaScript off; JS only improves it (tabs, live search, currency switch, games).
2. No inline JS or CSS — the Content-Security-Policy blocks them. Put behaviour in a module and wire it with `data-*` attributes.
3. Every price shown to users goes through `money_html()` / `t_money()` / `money_text()`; the stored amount stays in naira.
4. Every image has alt text from `lang/`; photos are IQSkool's own or listed with credit in `config/page_photos.php` / `config/home_photos.php`.
5. Accessibility is a gate, not a nice-to-have: `npm run a11y` must pass (axe, both themes, phone and desktop widths).
6. Children never see shopping or affiliate links.

---

## 4. Back end

**Request flow:** Nginx → PHP-FPM → `public/<page>.php` → `includes/bootstrap.php` (config, session, CSP, request ID, rate limit) → role/permission check (`require_login()`, `require_role()`, `can()`) → module functions in `includes/` → template.

| Piece | Where | Notes |
|---|---|---|
| Pages | `public/**/*.php` | Read-only; call functions, render a template |
| Form handlers | `public/handlers/*.php` | POST only, CSRF checked, then redirect (post/redirect/get) |
| JSON API | `public/api/v1/*`, contract in `docs/openapi.yaml` | Versioned; never break `v1`, add `v2` instead |
| Webhooks | `public/webhooks/*` | Signature verified; idempotent (safe to receive twice) |
| Business logic | `includes/<module>_functions.php` | One file per module; SQL with `?` placeholders only |
| Permissions | `includes/authz_functions.php` (`can()`), `config/roles.php` | Check relationships (parent-of, teacher-of), not just roles |
| Feature switches | `includes/features_functions.php` (`feature_on()`), table `sys_feature_switches`, admin page `/admin/features` | Defaults in `config/features.php` when the DB is down |
| Scheduled jobs | `scripts/cron.php <job>` (lock + heartbeat), list in `config/ops.php` | A missed job raises an alert (`scripts/ops-check.php`) |
| Workers | `services/workers/` (outbox relay, notifications, grading, AI batch) | Run under Supervisor |
| Billing | `includes/billing_functions.php`, `cart_functions.php`, `payments/paystack_functions.php` (and Flutterwave, Stripe, Kuda adapters) | Line-based invoices; entitlements separate from the provider |

**Back-end rules** (enforced by `scripts/check-architecture.php` in CI): SQL only in `includes/`; `?` placeholders only; a module writes only its own tables; tenant tables through `tenant_select()` / `tenant_update()`; every output escaped; every form has CSRF; strict types in every file.

---

## 5. Module boundaries and how to add a module

Each module (StudyMate `sm_`, TechKids `tk_`, ExamPrep `ep_`, Olympiad `ol_`, MindGames `mg_`, EdNet `en_`, Resource Hub `rs_`, billing `bil_`, notifications `ntf_`, system `sys_` … see [DATABASE.md](./DATABASE.md) §3) owns:

- its **table prefix** (no other module writes these tables),
- its **functions file(s)** in `includes/`,
- its **pages** under `public/<module>/` or `public/learn/<module>/`,
- its **copy** in `lang/en/<module>.php`,
- its **tests** and its **docs**.

Modules talk to each other by **calling the other module's functions** or by **domain events** (outbox table → worker), never by writing each other's tables.

**Checklist — adding a module or a big feature**

1. Agree the table prefix and add it to DATABASE.md §3.
2. Add the next numbered migration in `database/migrations/` (never edit an old one).
3. Create `includes/<module>_functions.php` with unit tests in `tests/Unit/`.
4. Add pages and handlers; sidebar entries in `config/dashboards.json`; copy in `lang/en/`.
5. Put it behind a feature switch (`sys_feature_switches`, seeded off) until it is ready.
6. Add feature tests for each page/handler, and a smoke check for the main flow in `scripts/auth-smoke.php`.
7. Add every new file to `docs/file-plan.tsv`; update the module's docs; regenerate the generated docs.

---

## 6. Data and migrations

- **Forward-only migrations.** `php scripts/db-migrate.php` applies new files and records a SHA-256 checksum of each. CI fails if an applied file changes. To fix a mistake, add a new migration.
- **Expand → migrate → contract.** Add new columns/tables first (old code still works), move the data, switch the code, and drop the old column only in a later release. This is what makes zero-downtime deploys and instant rollback possible.
- **Big tables:** add indexes and backfills in small batches outside peak hours (after 22:00 WAT); rehearse on a production-size copy on staging.
- **Seeds:** `seeds/reference/` (needed in every environment, e.g. price book, announcements) and `seeds/demo/` (demo accounts and sample data — **never loaded in production**).
- **Docs follow the schema:** `php scripts/db-docs.php` regenerates the data dictionary; `docs-drift.php --with-db` fails when docs and database disagree.

---

## 7. Working on the live SaaS

The goal: ship small changes often, with no downtime, and be able to undo any change in seconds.

### 7.1 Environments

| Env | Data | Use |
|---|---|---|
| Local (Docker or `composer` setup) | Demo seeds | Development |
| CI | Fresh database per run | Tests and checks |
| Preview (per pull request) | Demo seeds | Review by product |
| Staging | Synthetic only — never real child data | Rehearse releases and migrations |
| Production | Real | Live |

### 7.2 Feature switches — ship code dark, switch it on later

- Wrap new or risky features in `feature_on('module.feature')`. Seed the switch **off**.
- Turn it on for **pilot schools first** (early-access organisations), then everyone, from `/admin/features` — no deploy needed.
- A broken feature is turned **off** in seconds without a rollback.
- Remove the switch and its dead branch within two releases of full rollout (switches are debt).

### 7.3 Change content and settings without a deploy

| What | Where it is managed |
|---|---|
| Announcement bar (several at once, start/end dates, expired ones kept) | `/admin/announcements` (table `ntf_announcements`) |
| Prices and plans | Price book (`bil_` tables, reference seed, `config/price_book.php` fallback) |
| Display currency rates | `CURRENCY_RATE_<CODE>` and `CURRENCY_RATES_DATE` in `.env`; check with `php scripts/currency-check.php` before launch and monthly |
| Feature switches | `/admin/features` |
| Courses, lessons, questions | `content/` and the authoring studio |
| Support email, phone, WhatsApp | `.env` (`SUPPORT_EMAIL`, `SUPPORT_PHONE`, `SUPPORT_WHATSAPP`) |

### 7.4 Deploying

Releases are built by CI and deployed by Ansible to `/srv/iqskool/releases/<version>`, with `current` as a symlink ([deployment.md](./deployment.md)):

1. CI green on the release commit (§8).
2. Migrations run once (expand-only).
3. Switch `current` on **one** server → smoke tests → switch the rest (canary).
4. Reload PHP-FPM; restart workers and the realtime server gracefully.
5. Watch errors and `/status` for 30 minutes; write the changelog and a "What's new" note.

**Rollback:** point `current` back to the previous release (seconds) or switch the feature off. Because migrations are expand-only, the previous release still works on the new schema.

**Cadence:** a weekly release train plus hotfixes; **freeze windows** around WAEC/NECO/JAMB, Olympiad days, the first two weeks of each term and 48 hours before promotions ([release-management.md](./release-management.md) §5).

### 7.5 Hotfixes

Branch from `main`, fix with a test that reproduces the bug, run the quality gates, deploy through the same pipeline (never edit files on a server), then write a short incident note if users were affected.

### 7.6 Watching the live system

- `/healthz` (load balancer), `/status` (public), `scripts/ops-check.php` (missed jobs, queue backlog, alerts).
- Structured logs with a request ID on every line; alerts link to runbooks in `docs/runbooks/` ([observability.md](./observability.md)).
- Tell users before and after: the announcement bar for planned work, the status page for incidents, the changelog for releases.

---

## 8. Quality gates (run before every push)

CI runs the same list; a red check blocks the merge.

CI (`.github/workflows/ci.yml`) runs on every pull request and every push to `main`. A push to a branch with an open pull request runs once, through the pull request; a branch without one can be run by hand from the Actions tab (*Run workflow*). One run takes about 20 Actions minutes, most of it the accessibility sweep, so batch small fixes into one push.

| Check | Command |
|---|---|
| PHP syntax | `composer lint` |
| Static analysis | `phpstan analyse --memory-limit=1G` |
| Code style | `php-cs-fixer fix --dry-run` |
| Module rules (SQL only in `includes/`, etc.) | `php scripts/check-architecture.php` |
| Unit and feature tests | `vendor/bin/phpunit` |
| End-to-end (browser) | `npx playwright test --trace off` |
| Every public page loads, no PHP source leaks | `php scripts/smoke-test.php http://localhost:8080` |
| Sign-in, billing, roles end to end | `php scripts/auth-smoke.php http://localhost:8080` (then `php scripts/db-seed.php --demo`) |
| No broken links | `php scripts/link-check.php http://localhost:8080 3000` |
| Accessibility (axe) | `npm run a11y -- http://localhost:8080` |
| Docs match code and database | `php scripts/docs-drift.php --with-db` |
| Secrets and dependencies | gitleaks (CI), `composer audit` |

---

## 9. Team management: ownership, branches, reviews, docs

- **Module owners.** Each module has one owner (and a backup) who reviews every change to its tables, functions and pages. Cross-module changes need both owners.
- **Branches.** Short-lived feature branches → pull request → `main` (always releasable). Small PRs (under ~400 changed lines) are reviewed within one working day.
- **Definition of done:** tests written, all gates green, docs updated **in the same commit**, new files in `docs/file-plan.tsv`, copy in `lang/`, behind a switch if unfinished, changelog entry.
- **Reviews check:** child safety (no stranger contact, no shopping for children), permissions (`can()`), escaping, CSRF, SQL placement, performance (no query in a loop), accessibility, honest copy (no invented numbers before launch).
- **Decisions** that change the architecture get a short record in `docs/decisions/` (context, options, choice, consequences).
- **Onboarding a developer:** [local-setup.md](./local-setup.md) → this guide → [build-guide.md](./build-guide.md) → [tdd-guide.md](./tdd-guide.md) → pick a small issue in one module. The developer hub at `/dev` shows the guides, demo sign-in, tools and service status.

---

## 10. Upgrade path: staying fast, competitive and easy to use

**Keep the platform current**

| Item | How often | How |
|---|---|---|
| PHP minor/patch, MariaDB patch | Monthly | Staging first; full gates |
| PHP major (8.3 → 8.4 …) | Within 6 months of release | Run PHPStan and tests on the new version in CI first |
| Composer and npm packages | Weekly `composer audit`; upgrade monthly | One package per PR for anything major |
| Currency rates | Monthly and before launch | `scripts/currency-check.php --strict` |
| Feature switch clean-up | Every release | Remove switches fully rolled out for two releases |

**Scale step by step — only when a measured limit is reached**

| Signal (measured, not guessed) | Next step |
|---|---|
| Pages slow because of repeated reads | Cache in Redis (price book, catalogue, entitlements) |
| Database CPU high from reads | Add a read replica; send reports and dashboards to it |
| Slow work inside requests | Move it to a queue worker |
| Static files and images heavy | Serve through the CDN with long cache headers |
| One module needs very different scaling (e.g. realtime games, AI) | Run it as its own process/service (§11) |
| More traffic overall | Add app servers behind the load balancer (the app is stateless; sessions in Redis) |

**Keep it user-friendly and competitive**

- Measure before changing: the events in [tracking-plan.md](./tracking-plan.md) show where learners and parents drop off (sign-up, cart, checkout, first lesson).
- Ship improvements behind switches to a pilot group, compare, then roll out.
- Keep performance budgets ([ARCHITECTURE.md](./ARCHITECTURE.md) §6.5): fast first paint on 3G and low-end phones is a feature.
- Keep accessibility and both themes green on every release.
- Read support tickets and the "What's new" feedback weekly; turn repeat problems into backlog items.

---

## 11. When to split out a service, and how

Split a module into its own service only when **at least two** of these are true, measured on production:

1. It needs to scale very differently from the rest (CPU/GPU, connections, memory).
2. It needs a different runtime (e.g. Python for AI, long-lived WebSocket connections).
3. Its failures or deploys keep putting the rest of the app at risk.
4. A separate team owns it full-time.

**How (the "strangler" way, no big rewrite):**

1. The module already has its own functions file and table prefix — keep it that way.
2. Put a small internal API in front of its functions (JSON over HTTP, versioned, documented in OpenAPI).
3. Change callers in other modules to use the API instead of calling the functions directly.
4. Move the module's code and tables to the new service; keep the same contract.
5. Use events (outbox) for anything that does not need an instant answer.
6. Run old and new side by side behind a feature switch; cut over; remove the old path.

The realtime server, workers, code runner and AI gateway already follow this pattern.

---

## 12. Where to read more

| Topic | Document |
|---|---|
| Full architecture (C4 diagrams, API, multi-tenancy) | [ARCHITECTURE.md](./ARCHITECTURE.md) |
| One-page system design and risks | [system-design.md](./system-design.md) |
| Coding rules, folder map, "how to add…" | [build-guide.md](./build-guide.md) |
| Database prefixes and tables | [DATABASE.md](./DATABASE.md), [data-dictionary.md](./data-dictionary.md) |
| Releases, switches, freeze windows, rollback | [release-management.md](./release-management.md) |
| Deploy steps and server layout | [deployment.md](./deployment.md), [hosting-guide.md](./hosting-guide.md) |
| Environments, backups, SLOs | [devops-guide.md](./devops-guide.md) |
| Logs, alerts, on-call | [observability.md](./observability.md), [runbooks/](./runbooks/) |
| Tests first | [tdd-guide.md](./tdd-guide.md), [qa-guide.md](./qa-guide.md) |
| Security | [security.md](./security.md), [security-qa-checklist.md](./security-qa-checklist.md) |
| Payments | [billing.md](./billing.md), [paystack-integration.md](./paystack-integration.md) |
| Self-hosted AI | [ai-integration.md](./ai-integration.md) |
| Build plan and status | [a0_dev.md](./a0_dev.md) |
