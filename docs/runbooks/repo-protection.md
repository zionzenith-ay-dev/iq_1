# IQSkool runbook — Repository protection (GitHub settings)

> Owner: Tech lead · Last reviewed: 2026-12-03 · Status: Current
> Purpose: the GitHub settings that protect `main` and the secrets in the code. They need a repository admin, so they are applied by hand and checked each quarter. Related: [README](./README.md) · [security-qa-checklist.md SQ-V01–V05, SQ-C17, SQ-C19](../security-qa-checklist.md) · [release-management.md](../release-management.md)

**Severity:** Routine · **Applies:** the IQSkool repository

## 1. What it means

`main` only changes through a reviewed pull request whose checks pass, and secrets never land in the code. What the code already does:

| Control | Where |
|---|---|
| CI on every push and pull request: lint, architecture rules (including forbidden functions), file plan, `composer audit`, PHPUnit, smoke, sign-in journeys, Playwright, accessibility | `.github/workflows/ci.yml` |
| Static analysis (PHPStan) and code style are **blocking** | job `static` |
| Secret scan of the whole history with gitleaks | job `secrets` · `.gitleaks.toml` |
| Dependabot updates for Composer, npm, GitHub Actions and the PHP image, weekly and grouped | `.github/dependabot.yml` |
| Workflow token is read-only | `permissions: contents: read` |

## 2. Check

In the repository, Settings → Branches (or Rules) shows a rule for `main`, and Settings → Code security shows secret scanning and push protection on. If either is missing, apply §3.

## 3. Fix: turn on these settings (Settings → …)

1. **Branches → Branch protection rule (or Rules → Rulesets) for `main`:**
   - Require a pull request before merging, with 1 approval; dismiss stale approvals when new commits are pushed; require review from code owners once `CODEOWNERS` exists.
   - Require status checks to pass, and require branches to be up to date. Required checks: **Static analysis and code style**, **Secret scan**, **Lint and module rules**, **PHPUnit, smoke and end-to-end**.
   - Require conversation resolution; require linear history; do not allow bypassing (include administrators).
   - Block force pushes and deletions.
2. **Code security and analysis:** turn on Dependency graph, Dependabot alerts, Dependabot security updates, **Secret scanning** and **Push protection** (blocks a push that contains a known secret pattern before it lands).
3. **Actions → General:** allow only actions from GitHub and verified creators plus `shivammathur/setup-php`; workflow permissions *Read repository contents*; do not let Actions create or approve pull requests.
4. **Collaborators and teams:** named people only, *Write* for developers, *Admin* for at most two; MFA required for everyone ([production-access.md](./production-access.md)).

## 4. Confirm it is fixed (and each quarter)

1. Open a test pull request with a failing test: merging must be blocked.
2. Try to push a test string shaped like a key on a scratch branch: push protection must stop it.
3. Confirm Dependabot opened its weekly pull requests and none has waited more than two weeks.

## 5. Escalate and record

Tech lead. Record any temporary bypass (who, why, when undone) in the incident log.
