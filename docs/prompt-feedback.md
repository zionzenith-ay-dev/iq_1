# IQSkool — Prompt Feedback (final replies)

> Owner: Lead Product Developer · Last reviewed: 2026-11-18 · Status: Current
> Purpose: the final reply summary for every prompt, numbered to match [PROMPT_LOG.md](./PROMPT_LOG.md). The doc guide's reply-log hook will append future entries automatically.

| # | Prompt (short) | Final reply summary | Commit |
|---|---|---|---|
| PL-001 | Write the full SaaS architecture | Reviewed the PHP landing page (no backend, price conflict, ages 8–18, Bootstrap mix); wrote ARCHITECTURE.md (frontend, backend, six-module design, safety, infra, roadmap, ADRs); flagged the Scrabble trademark | `92c5bbd` |
| PL-002 | Self-hosted AI only; DB and API architecture | Replaced external AI with a self-hosted platform (vLLM on own GPUs, licence register, guardrails, eval gate); wrote DATABASE.md and API.md | `ccd2598` |
| PL-003 | Client request doc, ops stages, pipelines, prompt log | Wrote CLIENT_REQUIREMENTS.md (BRD + PRD), OPERATIONS.md (11 stages, ops functions, pipelines, runbooks) and PROMPT_LOG.md (project prompts + AI prompt registry) | `59f01fb` |
| PL-004 | PR, rename to IQSkool, add EdNet | Updated PR #1; renamed IQBoom → IQSkool everywhere (kept the live mailbox); added EdNet with six pillars across all docs | `7cfed80` |
| PL-005 | "Write yes if you understand the new SaaS doc guide" | Yes; summarised the guide and listed six conflicts with existing docs for decision | — |
| PL-006 | Apply fixed decisions; write a0_dev.md | Rewrote docs for PHP 8.3 + MariaDB, no framework; names, ages 5–18, new price book; landing page prices; wrote the 52-week dev timeline with page inventory | `8e9506f` |
| PL-007 | Write and run scaffold.py | Wrote `scaffold.py` (single source of truth) and generated 1,276 placeholder files; added the TechKids course list and StudyMate levels (Elementary → A-Level) | `78a9dcd` |
| PL-008 | Ensure all doc files have the ideal content | Filled every placeholder doc in `docs/` (product, build, quality, ops, business, decisions) and the other docs across the repo, consistent with the fixed decisions | `9845e79` |
| PL-009 | README, legacy move, Resource Hub, local setup, migrations, public pages, more TechKids courses | Built the public website, database foundation (62 tables, seeds) and Docker stack, all tested end to end; added the Resource Hub module and six TechKids courses; wrote the README and local-setup guide; fixed an Nginx config that exposed PHP source | `3c18405` |
| PL-010 | Secure login/register with email verification and Google/Facebook/LinkedIn; dashboards with premium sidebar for every role; efficiency and QA doc; Composer option | Built sign-up/sign-in (verification, guardian approval for 13–17, reset, lockout, staff TOTP 2FA, three social providers + local Dev provider), 14 role dashboards with 164 inner placeholder pages from `config/dashboards.json`, demo accounts per role, `auth-smoke.php` (all checks pass), `docs/efficiency-and-qa.md`, and Composer scripts (Option C) | `7a0de22` |
| PL-011 | Child PIN/picture login; real social sign-in; shareable study, MindGames and Olympiad reports; EdNet appraisal; core courses for educators, parents, school admins, children's homes, special needs and management | Built child sign-in on trusted devices, verified social sign-in with linking, three reports with expiring share links, the full appraisal cycle, and 17 courses with signed certificates; end-to-end smoke (98 checks), PHPUnit and browser checks pass | This change |
