# IQSkool — CI/CD Guide

> Owner: DevOps/SRE · Last reviewed: 2026-11-18 · Status: Current
> Purpose: branches, pull requests, checks and automatic deployment. Related: [OPERATIONS.md P2](./OPERATIONS.md) · `infra/github/ci.yml.template` · [release-management.md](./release-management.md)

## 1. Branches and pull requests

Trunk-based: short-lived branches from `main`; one reviewer (two for auth, money, children's data, deletion, security); PR template with "tests added", "docs updated", "migration safe", "safeguarding checklist" boxes; squash merge.

## 2. CI checks (all required)

| Check | Tool |
|---|---|
| Syntax | `php -l` on every PHP file |
| Static analysis | PHPStan level 8 |
| Style | PHP-CS-Fixer (dry run) |
| Architecture | `scripts/check-architecture.php` (SQL only in `includes/`, prefixes, tenant helper) |
| Migrations | `scripts/db-migrate.php --check` (applied files unchanged) |
| Tests | PHPUnit unit + feature on MariaDB 11.8 and Redis services |
| Dependencies | `composer audit`, Dependabot |
| Secrets | gitleaks |
| API contract | Redocly lint + oasdiff on `docs/openapi.yaml` |
| Docs drift | `scripts/docs-drift.php` and `python3 scaffold.py --check` |
| E2E and performance | Playwright (`--trace off`), Lighthouse CI, page weight |

## 3. Enabling the workflow

The workflow lives in `infra/github/ci.yml.template` until the first tests exist; then copy it to `.github/workflows/ci.yml` (step 0.2).

## 4. Deployment

`main` → automatic staging deploy (Ansible: upload release, migrate, switch symlink, smoke tests). Production: weekly release train via a manually approved workflow; hotfixes any day outside freeze windows.

## 5. Tagging

Semantic versions (`v1.4.0`); tag on every production release; changelog entry required.
