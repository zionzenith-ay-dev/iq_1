# IQSkool — Release Management

> Owner: Tech lead · Last reviewed: 2026-11-19 · Status: Current
> Purpose: branches and pull requests, CI checks, versioning, release train, freezes and rollback (CI/CD guide merged in 19 Nov 2026). Related: [OPERATIONS.md P2](./OPERATIONS.md) · [deployment.md](./deployment.md) · [qa-guide.md §8](./qa-guide.md) · [changelog.md](./changelog.md)

## 0. Branches, pull requests and CI

**Branches.** Trunk-based: short-lived branches from `main`; one reviewer (two for auth, money, children's data, deletion and security); PR template boxes for "tests added", "docs updated", "migration safe" and "safeguarding checklist"; squash merge.

**CI** runs on every pull request and push ([`.github/workflows/ci.yml`](../.github/workflows/ci.yml)). Every live check must pass before merge.

| Check | Tool | Status |
|---|---|---|
| Syntax | `php -l` on every PHP file (`composer lint`) | Live |
| Module rules | `scripts/check-architecture.php`: SQL only in `includes/`, registered table prefixes, `?` placeholders, WHERE on every UPDATE/DELETE | Live |
| Migrations | The same script with `--base=origin/<base>`: applied migrations unchanged; a fresh database migrates twice (idempotent) | Live |
| File plan | `python3 scaffold.py --check` | Live |
| Dependencies | `composer audit` | Live |
| Tests | PHPUnit (unit + content validation) on MariaDB 11.8 with demo seeds | Live |
| Journeys | `scripts/smoke-test.php` and `scripts/auth-smoke.php` against the built-in server | Live |
| Static analysis and style | PHPStan level 8, PHP-CS-Fixer | Planned |
| Secrets and SAST | gitleaks, Semgrep | Planned |
| API contract | Redocly lint + oasdiff on `docs/openapi.yaml` | Planned (step 2.6) |
| Docs drift | `scripts/docs-drift.php` | Planned |
| Browser and performance | Playwright (`--trace off`), Lighthouse CI, page weight | Planned |

Run the same checks locally with `composer check` (lint, architecture, scaffold, PHPUnit) and `composer smoke` / `composer smoke:auth` with the site running.

**Deployment.** `main` → automatic staging deploy (Ansible: upload release, migrate, switch symlink, smoke tests); production through the weekly release train below. Steps: [deployment.md §3](./deployment.md).

**Tagging.** Semantic versions (`v1.4.0`); tag every production release; a changelog entry is required.

## 1. Versioning and cadence

Semantic versioning. **Weekly release train** (Tuesdays 10:00 WAT) plus hotfixes. Android TWA wrapper released only when the shell changes.

## 2. Release flow

Feature branches → `main` (always releasable) → staging (auto) → regression pack → release notes → approval (tech lead + product) → production (one server, then all) → monitor 30 min → announce.

## 3. Feature switches

Unfinished work ships behind switches (`sys_feature_switches`) with dependencies and early access for pilot schools. Switches are removed within two releases of full rollout.

## 4. Database changes

Expand → migrate data → contract (one release later). Never edit an applied migration (CI blocks it).

## 5. Freeze windows

| Window | Frozen |
|---|---|
| JAMB UTME window and 2 weeks before | ExamPrep, CBT, identity |
| WAEC / NECO exam periods | ExamPrep |
| Olympiad contest days | Olympiad, realtime, identity |
| First 2 weeks of each school term | Onboarding, rosters, billing |
| 48 h before promotions | Billing, checkout |

## 6. Rollback

Switch `current` to the previous release (seconds); feature switch off for a single feature; rollback rehearsed on staging every quarter.

## 7. Communication

Changelog entry ([changelog.md](./changelog.md)), in-app "What's new" for users affected, email to schools for changes that affect them, status page for incidents.

## 8. Release checklist (every production release)

- [ ] Regression pack passed on staging
- [ ] Migrations rehearsed on a production-size copy
- [ ] Feature switches set as agreed
- [ ] Changelog and in-app notes written
- [ ] No release in a freeze window ([release-management.md](./release-management.md))
- [ ] Rollback plan confirmed
- [ ] CI green on the release commit ([§0](#0-branches-pull-requests-and-ci))

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-19-nov-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| RM-01 | CI checks: lint, module rules, file plan, dependency audit | ✅ | 0.2 | `.github/workflows/ci.yml` · `scripts/check-architecture.php` |
| RM-02 | Applied migrations can't change (compared with the PR base) | ✅ | 0.3 | `scripts/check-architecture.php` |
| RM-03 | Generated docs must be current | ✅ | 0.2 | `scripts/db-docs.php` · `scripts/functionality-summary.php` · `scripts/content-tracker.php` · `scripts/ideal-file-set.php` |
| RM-04 | Tests, journeys and accessibility on every pull request | ✅ | 0.5 | `scripts/smoke-test.php` · `scripts/auth-smoke.php` · `scripts/a11y-check.js` |
| RM-05 | Docs build maps tell the truth | ✅ | 0.2 | `tests/Unit/DocsBuildMapTest.php` · `includes/docs_functions.php` |
| RM-06 | Feature switches with `feature_on()` | ✅ | 0.3 | `includes/features_functions.php` · `database/seeds/reference/feature_switches.sql` |
| RM-07 | Public changelog page | ✅ | 0.6 | `public/changelog.php` · `docs/changelog.md` |
| RM-08 | Pull request template with the review boxes | ☐ | L.1 | `.github/pull_request_template.md` |
| RM-09 | PHPStan level 8, code style, gitleaks and Semgrep in CI | ☐ | L.1 | `.github/workflows/ci.yml` |
| RM-10 | Docs drift check | ☐ | L.1 | `scripts/docs-drift.php` |
| RM-11 | Automatic staging deploy from `main`; weekly production train | ☐ | L.1 | `infra/ansible/` |
| RM-12 | Feature switch admin page (global and early access per organisation) | ✅ | 0.10 | `public/admin/features.php` · `public/handlers/admin-feature-toggle.php` |
| RM-13 | Tagged semantic-version releases | ☐ | L.4 | `docs/changelog.md` |
