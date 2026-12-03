# IQSkool

**Learn, practise, compete and teach better — in one safe account.**

IQSkool is an EdTech SaaS for learners aged **5–18** in Nigeria, the rest of Africa and the diaspora, and for the educators who teach them. It brings together personal study paths, real tech projects, exam practice, brain games, competitions, teacher growth tools and a library of trusted learning resources.

> **Status (November 2026):** pre-launch. The public website, database foundation, local development stack, **secure sign-up and sign-in** (email verification, Google / Facebook / LinkedIn, guardian approval, staff 2FA) and **dashboards for every role** (164 pages with a premium sidebar) are built and tested, plus **child PIN/picture sign-in**, **shareable study, MindGames and Olympiad reports**, **EdNet appraisal** and **all 20 EdNet courses with signed certificates**, **billing with Paystack**, the **tutor marketplace**, and the **learner and tutor dashboard core** (all 38 StudyMate subjects with at least 24 topics each — 916 topics — and all 23 TechKids courses). The other tools are built step by step; until then each page shows its purpose and planned features. Launch in Nigeria is planned for **19 April 2027**. What customers can use today (content and page counts): [docs/functionality-summary.md](docs/functionality-summary.md). What is done and what is next, step by step: [docs/a0_dev.md §2b](docs/a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026).

## Modules

| Module | What it does | Public page | Status |
|---|---|---|---|
| **StudyMate** | Personal practice for Elementary, Middle School, High School and A-Level | `/studymate` | Public page live · learning in step 1.2 · all 38 subjects have 24+ topics with lessons |
| **TechKids** | 23 project-based courses: Scratch, Python, web and app design, Java, graphics, media, data analysis, networking, project management, digital marketing, business development, business intelligence, IoT and robotics, AI engineering, cloud, cybersecurity, sysadmin, Web3 and more | `/techkids`, `/techkids/courses` | Catalogue live · labs in step 1.3 |
| **ExamPrep** | CBT simulator and mocks: Common Entrance, BECE, WAEC, NECO, JAMB UTME, Post-UTME, IGCSE, A-Level, SAT | `/examprep` | Public pages live · mocks in step 2.1 |
| **MindGames** | Chess, Q-Maths Quest, Q-Code Quest, an original word-tile game, Q-Lang | `/mindgames` | Public page live · games in steps 2.2 and 3.3 |
| **Olympiad** | Daily challenges to national finals, ratings, verifiable certificates | `/olympiad` | Public page live · contests in step 3.1 |
| **EdNet** | Educator appraisal, short courses, certification, resources, Ed-Connect, productivity tools | `/ednet` | Public page live · tools in steps 2.4 and 3.4 |
| **Resource Hub** | eBooks, eWorkbooks, software and ed-tools — IQSkool's own and partner (affiliate) picks | `/resource-hub` | Catalogue live · library and affiliates in step 2.7 |

## Pricing (NGN)

| Plan | Price |
|---|---|
| Pro / Elite / Genius (per learner) | ₦4,500 / ₦6,500 / ₦9,000 per month |
| Family (2 children) · Family Plus (3–5 children) | ₦7,500 · ₦12,500 per month |
| Teacher Pro | ₦5,000 per month |
| School | ₦3,500 per learner per year |

Everything is bought for **3, 6 or 12 months** (3 months = 3 × monthly; 6 months −10%, 12 months −20%), paid upfront through Paystack, no automatic renewal. EdNet courses are booked one at a time; Resource Hub eBooks and software are one-off purchases; live tutoring with top-appraised tutors runs 3 or 6 months. Prices live in the database price book (`database/seeds/reference/price_book.sql`), never in code.

## Technology

PHP 8.3 + MariaDB 11.8, server-rendered pages, **no framework** · Redis · Nginx + PHP-FPM · installable PWA · **self-hosted AI only** (no third-party AI APIs). Why: [ADR-001](docs/decisions/ADR-001-php-mariadb.md), [ADR-003](docs/decisions/ADR-003-self-hosted-ai.md).

## Quick start (Docker)

You need Git, Docker with Compose v2, and `make`. Full guide, the no-Docker option (B), the **Composer option (C)** and a manual test plan: **[docs/local-setup.md](docs/local-setup.md)**.

```bash
git clone https://github.com/zionzenith-ay-dev/iq_1.git iqskool
```

```bash
cd iqskool && cp .env.example .env
```

```bash
make up
```

```bash
make migrate
```

```bash
make seed-demo
```

Open **http://localhost:8080**, then check every public page automatically:

```bash
make smoke
```

Expected: `All checks passed (74 URLs).` Emails the site sends (verification, reset, guardian approval) appear in Mailpit at **http://localhost:8025**. Other commands: `make help`.

## Quick start (Composer, no Docker)

With PHP 8.3, MariaDB 11.8 and Composer 2 (create the `iqskool` database and user first — see local-setup §3):

```bash
composer install
```

```bash
composer setup
```

```bash
composer serve
```

Then `composer smoke`, `composer smoke:auth` and `composer test` in another terminal. All scripts: `composer list` or local-setup §3a.

## Demo logins

After `make seed-demo` / `composer seed-demo`, every role has an account with password **`IQSkool-Demo-2026`**: `learner@`, `parent@`, `teacher@` (also a parent), `tutor@`, `school@`, `club@`, `judge@`, `sponsor@`, `author@`, and staff `admin@`, `gamemgr@`, `exammgr@`, `safeguarding@`, `support@`, `finance@` — all `…@demo.iqskool.com`. Staff accounts need a 6-digit code: `composer totp -- admin@demo.iqskool.com`. **Faster:** open `/dev/login` (local and staging only, never production) to sign in as any demo account or child in one click, and use the two **Paystack demo families** (`paydemo1@`, `paydemo2@`) to try a payment: test checkout locally, or Paystack test mode with an `sk_test_` key. Every account, the one-click role buttons and the demo walkthroughs: **[docs/demo-accounts.md](docs/demo-accounts.md)**.

## Project structure

```text
public/        Pages (one file per URL), handlers/ (POST only), api/, webhooks/, assets/, errors/
includes/      <subject>_functions.php — all logic and SQL
templates/     Layouts and partials
lang/          Translations (en first; pcm, yo, ig, ha, fr, sw later)
config/        Settings read from environment variables
database/      migrations/ (numbered SQL), seeds/ (reference, demo), generated schema/install/upgrade SQL
config/dashboards.json  Every role's sidebar and dashboard pages (single source for PHP and scaffold.py)
scripts/       db-migrate.php, db-seed.php, smoke-test.php, auth-smoke.php, create-user.php, dev-router.php, dev/ (local helpers)
services/      Realtime server, workers, code runner (later steps)
ai-gateway/    Self-hosted AI gateway, prompts, serving configs, evals (step 2.3)
content/       Curriculum, course, exam and Resource Hub outlines
infra/         Docker, Nginx, Terraform, Ansible, monitoring, load tests
tests/         Unit, Feature, E2E (placeholders being filled step by step)
docs/          Everything below
legacy/        The original landing page and navbar (reference only)
scaffold.py    Single source of truth for the file tree (`python3 scaffold.py --check`)
```

## Documentation

| Start here | |
|---|---|
| [a0_dev.md](docs/a0_dev.md) | Dev timeline: every step, page, migration and check |
| [local-setup.md](docs/local-setup.md) | Run and test IQSkool locally |
| [demo-accounts.md](docs/demo-accounts.md) | Demo sign-in: role buttons, every demo account and child, demo payments, walkthroughs |
| [etutor-payouts.md](docs/etutor-payouts.md) | eTutoring add-on prices, educator shares by tier and origin, the bonus, KYC, with worked examples |
| [paystack-integration.md](docs/paystack-integration.md) | Paystack end to end: payments, webhooks, refunds, disputes, transfers, tutoring escrow and payout options (Kuda) |
| [build-guide.md](docs/build-guide.md) | Conventions and how to add pages, handlers, migrations, modules |
| [CLIENT_REQUIREMENTS.md](docs/CLIENT_REQUIREMENTS.md) | Requirements, KPIs, pricing, risks, open decisions |
| [bipnov-vs-iqskool.md](docs/bipnov-vs-iqskool.md) | Bipnov vs IQSkool: stack, 3-year cost and revenue, value and impact, complementary features |
| [efficiency-and-qa.md](docs/efficiency-and-qa.md) | Duplicates and overlaps to merge or rework; QA checks before every push |

| Product | Architecture and build | Quality and ops | Business |
|---|---|---|---|
| [product-brief](docs/product-brief.md) | [ARCHITECTURE](docs/ARCHITECTURE.md) | [qa-guide](docs/qa-guide.md) | [business-plan](docs/business-plan.md) |
| [roles](docs/roles.md) | [system-design](docs/system-design.md) | [tdd-guide](docs/tdd-guide.md) | [ceo-roadmap](docs/ceo-roadmap.md) |
| [value-pathways](docs/value-pathways.md) | [DATABASE](docs/DATABASE.md) | [security](docs/security.md) | [saas-review](docs/saas-review.md) (review and rating) |
| [brand-and-design-system](docs/brand-and-design-system.md) | [API](docs/API.md) · [openapi.yaml](docs/openapi.yaml) | [privacy-engineering](docs/privacy-engineering.md) | |
| [content-guide](docs/content-guide.md) | [api-guide](docs/api-guide.md) | [accessibility](docs/accessibility.md) | [business/](docs/business/README.md) |
| [safeguarding-and-child-safety](docs/safeguarding-and-child-safety.md) | [auth-guide](docs/auth-guide.md) | [OPERATIONS](docs/OPERATIONS.md) | [a0_saas_biz](docs/a0_saas_biz.md) (business guide) |
| [resource-hub](docs/resource-hub.md) | [ai-integration](docs/ai-integration.md) | [deployment](docs/deployment.md) · [devops-guide](docs/devops-guide.md) | |
| [user-guide](docs/user-guide.md) | [billing](docs/billing.md) · [integrations](docs/integrations.md) | [release-management](docs/release-management.md) (branches, CI, releases) | |
| [workflows](docs/workflows.md) · [page-features](docs/page-features.md) | [localisation](docs/localisation.md) · [tracking-plan](docs/tracking-plan.md) | [observability](docs/observability.md) · [runbooks](docs/runbooks/README.md) | |
| [launch-checklist](docs/launch-checklist.md) | [events](docs/events/README.md) · [decisions](docs/decisions/) | [cost-and-capacity](docs/cost-and-capacity.md) | |
| [progress tracking](docs/progress-tracking.md) · [build status](docs/a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026) · [ideal file set](docs/ideal-file-set.md) · [remaining-work](docs/remaining-work.md) (non-engineering) · [changelog](docs/changelog.md) | [file-structure](docs/file-structure.md) · [dev-stages](docs/dev-stages.md) | [hosting-guide](docs/hosting-guide.md) (VPS and cPanel) · [local-setup](docs/local-setup.md) | [a0_saas_dev](docs/a0_saas_dev.md) (development guide) |

Prompt history: [PROMPT_LOG.md](docs/PROMPT_LOG.md) · [prompt-feedback.md](docs/prompt-feedback.md).

## Working rules

1. SQL only in `includes/`, with `?` placeholders; tenant tables through the tenant helpers.
2. Escape all output with `e()`; CSRF on every form; handlers are POST-only; no inline JS/CSS.
3. Never edit an applied migration — add the next number.
4. User-facing text goes in `lang/`, prices in the price book.
5. Children first: follow [safeguarding-and-child-safety.md](docs/safeguarding-and-child-safety.md) for anything a learner can see.
6. Update the docs a change touches in the same commit; run `make smoke` (or `composer check`) and `python3 scaffold.py --check` before pushing.
7. One source per fact (prices, dashboards, courses, steps) — see [efficiency-and-qa.md](docs/efficiency-and-qa.md).

## Licence

Proprietary — © IQSkool. All rights reserved.
