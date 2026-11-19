# IQSkool — Release Management

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current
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

