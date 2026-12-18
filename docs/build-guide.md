# IQSkool — Build Guide

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current
> Purpose: coding conventions and how to add every kind of thing. Read before your first PR. Related: [a0_dev.md](./a0_dev.md) · [ARCHITECTURE.md §7](./ARCHITECTURE.md) · [tdd-guide.md](./tdd-guide.md) · `scaffold.py`

## 1. Stack and rules

PHP 8.3 + MariaDB 11.8, server-rendered pages, **no framework**. Composer only for small vetted libraries (PHPMailer, a WebSocket library, test tools).

**Standing rules (every change):**
1. `declare(strict_types=1);` in every PHP file.
2. **SQL only in `includes/`**, with `?` placeholders. Tenant tables only through `tenant_select()` / `tenant_update()`; object access through `can()` (`includes/authz_functions.php`). CI enforces the SQL rules (`scripts/check-architecture.php`).
3. Escape every output with `e()`. No inline JS or CSS (strict CSP).
4. Every form has a CSRF token; handlers are POST-only and redirect (post/redirect/get).
5. Tests with every change: unit test per function, feature test per page/handler/endpoint.
6. Never edit an applied migration; add the next number.
7. Update the docs the change touches **in the same commit**; regenerate generated docs.
8. Keep code simple enough for a junior developer to read.

## 2. Folder map

| Folder | Holds |
|---|---|
| `public/` | Pages (one file per URL), `handlers/`, `api/`, `webhooks/`, `assets/`, `errors/` |
| `includes/` | `<subject>_functions.php` — all logic and SQL |
| `templates/` | Layouts, `partials/`, `emails/`, `menus.php` |
| `config/` | Settings read from environment variables |
| `database/` | `migrations/`, `migrations_ai/`, `seeds/reference/`, `seeds/demo/`, generated SQL |
| `lang/` | Translation files per locale |
| `services/` | Realtime server, workers, code runner, Supervisor config |
| `ai-gateway/` | Self-hosted AI gateway, prompts, serving configs, evals |
| `scripts/` | CLI scripts (migrate, seed, checks, cron jobs) |
| `tests/` | `Unit/`, `Feature/Pages/`, `Feature/Api/`, `E2E/`, `fixtures/` |
| `content/` | Curriculum and course content (data) |
| `infra/` | Docker, Terraform, Ansible, monitoring, load tests |

## 3. Naming

Files `kebab-case.php` for pages/handlers, `snake_case_functions.php` for includes; functions `snake_case` prefixed by feature (`studymate_next_item()`); tables `<prefix>_<plural>`; CSS classes `kebab-case`, BEM-ish (`card__title`); translation keys `area.section.key`.

## 4. How to add…

| Thing | Steps |
|---|---|
| **A page** | Add it to `scaffold.py` → run → fill the page: `require bootstrap`, `require_role()`, call functions, render template → feature test → add to `workflows.md` sitemap |
| **A handler** | `public/handlers/<name>.php`: `require_post()`, CSRF, `can()`, `validate()`, call function inside `db_tx()`, `emit_event()`, `audit()` if sensitive, flash + redirect |
| **A function file** | `includes/<subject>_functions.php`; functions take plain arrays/scalars and return arrays; unit tests in `tests/Unit/` |
| **A migration** | Next number in `database/migrations/`; run `php scripts/db-migrate.php`; commit the regenerated `schema.sql`, `install.sql`, `upgrade.sql` |
| **An API endpoint** | `public/api/v1/<group>/<name>.php` using `api_auth()`, `api_rate_limit()`, `api_idempotency()`, `api_validate()`, `api_json()`; document in `openapi.yaml`; feature test validates against it |
| **A module** | Table prefix + migrations, `includes/<module>_functions.php`, pages under `public/learn|teach|…`, handlers, API, events, feature switch, docs (this file §6, user guide, workflows, QA rows) |
| **A cron job** | `scripts/<job>.php`, schedule in `infra/ansible` cron role, row in [deployment.md](./deployment.md) |
| **A feature switch** | Row in `database/seeds/reference/feature_switches.sql`; check with `feature_on('code')`; dependencies and early access in `/admin/features` |
| **A translation** | Key in `lang/en/<area>.php`, then other locales through the translation workflow ([localisation.md](./localisation.md)) |
| **An AI feature** | Prompt template in `ai-gateway/prompts/`, eval set, entitlement limit, consent scope; call via `ai_functions.php` only |

## 5. Local development

Every way to run IQSkool on your machine (Docker, Nginx + PHP-FPM, XAMPP/Apache, the PHP built-in server, Composer), with demo accounts and checks: [local-setup.md](./local-setup.md). Before a PR: `composer check`.

## 6. Backend notes per module

Filled in as each module is built (one short section each: main functions, events emitted/consumed, jobs, gotchas).

| Module | Notes |
|---|---|
| Platform (phase 0) | Tenant helpers, outbox, feature switches, price book — see [billing.md](./billing.md) |
| StudyMate | BKT update in `studymate_update_mastery()`; next item by lowest mastery among unlocked skills |
| TechKids | Hidden tests never leave the server; graded runs re-executed server-side |
| ExamPrep | CBT deadline is server time; autosave idempotent per (session, item) |
| MindGames | Realtime server is authoritative; ratings updated from `game.finished` |
| Olympiad | Frozen leaderboard in the final minutes; integrity flags never auto-ban |
| EdNet | AI never writes appraisal ratings; credentials signed with the KMS key |
