# IQSkool — Prompt Log

> Owner: Lead Product Developer · Last reviewed: 2026-11-19 · Status: Current
> Purpose: every project prompt (Part A), the product's own self-hosted AI prompt templates (Part B) and the logging rules (Part C). Related: [prompt-feedback.md](./prompt-feedback.md) · [ai-integration.md](./ai-integration.md)

> **Purpose:** a complete, auditable record of every prompt used in this SaaS project.
> - **Part A: Project prompt log.** The prompts the client gave the AI assistant to produce the project's documents, and what each produced.
> - **Part B: Product prompt registry.** The prompt templates the SaaS itself uses with its **self-hosted** AI models (ARCHITECTURE.md §11).
> - **Part C: Logging rules and templates.** How to add new entries.
>
> **Version:** 1.0 · **Date:** 2026-11-17

---

## Part A — Project prompt log

### A.1 Summary

| ID | Date | Requested by | Prompt (short) | Outputs | Commit |
|---|---|---|---|---|---|
| PL-001 | 2026-11-17 | Client / product owner | Write the full SaaS architecture (5 core modules, ages 5–18, frontend + backend) | `docs/ARCHITECTURE.md` | `92c5bbd` |
| PL-002 | 2026-11-17 | Client / product owner | Self-hosted AI only; add ideal DB and SaaS API architecture | `docs/ARCHITECTURE.md` (§11 rewritten), `docs/DATABASE.md`, `docs/API.md` | `ccd2598` |
| PL-003 | 2026-11-17 | Client / product owner | Client request document + full ops stages and pipeline guide + prompt log | `docs/CLIENT_REQUIREMENTS.md`, `docs/OPERATIONS.md`, `docs/PROMPT_LOG.md` | `59f01fb` |
| PL-004 | 2026-11-17 | Client / product owner | Create a PR for all docs; rename IQBoom → IQSkool everywhere; add EdNet as a core module | PR #1 updated; all `docs/*.md`, `index_ok2.php` | `7cfed80` |
| PL-005 | 2026-11-18 | Client / product owner | Confirm understanding of `docs/new-saas-doc-guide.md` | Answer only (no files); listed conflicts with existing docs | — |
| PL-006 | 2026-11-18 | Client / product owner | Apply fixed decisions (PHP + MariaDB, self-hosted AI, names, ages 5–18, new pricing) to all files; write the dev timeline `a0_dev.md` | All `docs/*.md`, `index_ok2.php`, new `docs/a0_dev.md` | `8e9506f` |
| PL-007 | 2026-11-18 | Client / product owner | Write and run `scaffold.py` (placeholders only); TechKids course list; StudyMate levels Elementary → A-Level | `scaffold.py` + 1,276 placeholder files, 4 generated docs | `78a9dcd` |
| PL-008 | 2026-11-18 | Client / product owner | Ensure all doc files have the ideal content | Every placeholder doc filled: 48 in `docs/`, 81 content outlines, 16 infra/AI-gateway/legacy/sandbox docs | `docs: fill …` series (ending `9845e79`) |
| PL-009 | 2026-11-18 | Client / product owner | README, legacy move, Resource Hub module, local setup and testing, initial migrations and DB files, public pages, more TechKids courses | Foundation code, 62 migrations, seeds, public website, Docker stack, docs | Commits after `9845e79` (see git log) |

### A.2 Entries

#### PL-001 — Full SaaS architecture

| Field | Value |
|---|---|
| **Date** | 2026-11-17 |
| **Tool** | AI coding assistant (Claude Code) working in the `iq_1` repository |
| **Branch** | `claude/pensive-mayer-a0ncva` |

**Prompt (verbatim):**

> can you review this project to write the full saas architectuer for this saas
> where Techkids, Studymate, Examprep, Olympiad, Mindgames(chess and Scrabble and Q-Code Quest, Q-maths Quest and Q-lang) are the core modules for smartkids - ensure you add the frontend and backend architecture for this complete innovative saas for Nigerian, African and Diaspora Students from Age 5 to 18.

**Interpretation and assumptions**
- "Review this project" = review the existing repo (`index_ok2.php`, `nav.php`) before designing.
- Product name taken from the existing site: **IQBoom** (renamed to **IQSkool** in PL-004); "SmartKids" used as the product line name.
- Age range 5–18 overrides the site's FAQ (8–18), so a 5–7 age band was added.
- Architecture written as a Markdown document in the repo, so it's versioned with the code.

**Key outputs and decisions**
- Review findings: no backend; NGN vs USD price conflict; Bootstrap 4/5 mix; hard-coded stats; missing linked pages.
- Modular monolith (NestJS) + Next.js web + Expo mobile; four age bands; per-module designs; Africa-first engineering; 4-phase roadmap; 12 ADRs.
- Flagged: "Scrabble" is a trademark → original word-tile game unless licensed.

**Output:** `docs/ARCHITECTURE.md` · **Commit:** `92c5bbd`

---

#### PL-002 — Self-hosted AI, database and API architecture

**Prompt (verbatim):**

> now can you ensure the architecture only accomodates self-hosted AI not AI API and also add the ideal db and saas API architecture in clear format

**Interpretation and assumptions**
- "Self-hosted AI not AI API" = no third-party hosted AI APIs anywhere; open-weight models on IQSkool-controlled GPUs, with network controls that enforce it.
- "Ideal DB and SaaS API architecture in clear format" = separate, detailed documents with tables, diagrams and DDL/endpoint catalogues.

**Key outputs and decisions**
- AI platform: AI gateway + vLLM on Kubernetes GPU pools, no internet egress, model licence register, guardrails, eval gate, GPU capacity model, degradation to pre-authored hints.
- Excluded non-commercial models (e.g. CC-BY-NC speech/translation models) from production.
- DATABASE.md: schema-per-module PostgreSQL, RLS, UUIDv7, DDL per module, partitioning, Redis, ClickHouse, pgvector, retention and erasure.
- API.md: 7 API surfaces, request pipeline, auth flows, 4-check authorization, conventions, error catalogue, rate limits by plan, full endpoint catalogue, realtime protocol, internal AI API, webhooks, worked examples.

**Outputs:** `docs/ARCHITECTURE.md` (updated), `docs/DATABASE.md`, `docs/API.md` · **Commit:** `ccd2598`

---

#### PL-003 — Client request document, ops stages, pipeline guide and prompt log

**Prompt (verbatim):**

> now write the ideal clients request doc for this saas - assuming you are the client's core business consultant and lead product developer.  ensure you also add the ops and saas full ops stages and complete pipeline guide.
>
> Then add a prompt log doc also for all the prompts used in this saas project

**Interpretation and assumptions**
- "Clients request doc" = a combined Business + Product Requirements Document written from the consultant / lead product developer point of view, ready for client sign-off.
- "Ops and SaaS full ops stages and complete pipeline guide" = a full SaaS lifecycle (stages with gates), operational functions, and every pipeline (product, code, mobile, DB, content, AI, data, customer, sales, billing, support, incident, safeguarding, events), plus runbooks. Placed in its own document (`OPERATIONS.md`) and summarised in the requirements doc.
- "Prompt log for all the prompts used in this SaaS project" = both the project prompts (Part A) **and** the product's AI prompt templates (Part B).
- KPI targets, regional prices and budgets are proposals for client confirmation, not facts.

**Outputs:** `docs/CLIENT_REQUIREMENTS.md`, `docs/OPERATIONS.md`, `docs/PROMPT_LOG.md` · **Commit:** `59f01fb`

---

#### PL-004 — Pull request, rename to IQSkool, and EdNet module

**Prompt (verbatim):**

> now create a pull request for all the docs
>
> then correct the saas name from IQBoom to IQSkool in all reference and places in the saas and pages
>
> then along with the techkids, studymate, examprep, mindgames and olympiad - can you also add the  edNet (educator appraisal, short courses, certification, resource, ed-connect, growth and productivity platform )

**Interpretation and assumptions**
- A pull request already existed for the branch (zionzenith-ay-dev/iq_1#1), so it was updated (title and description) rather than duplicated. All later commits on the branch are part of it.
- "All references and places in the SaaS and pages" = every document and the existing pages: brand text, domains (`iqskool.com`), identifiers (`IQSKOOL_COURSES`), bucket/header/event prefixes (`iqs-`, `IQS-`, `iqs.`), and brand-derived names (AI helper "Boomie" → "Skooly", "WordBoom" → "WordSkool"). Verbatim client prompts were left unchanged. Logo images can't be edited as text and need a new design (client decision D-12). The live contact mailbox `iqboom@bipnnov.com` was deliberately kept until an IQSkool mailbox exists (D-13).
- EdNet becomes the **sixth core module**, for adult educators, with six pillars: Educator Appraisal, Short Courses (CPD), Certification, Resources, Ed-Connect (network, mentoring, jobs, tutor marketplace) and Growth & Productivity. The earlier tutor-marketplace-only EdNet was folded into Ed-Connect.
- AI in EdNet drafts and summarises but **never scores educators**.

**Key outputs and decisions**
- ARCHITECTURE.md §8.6 EdNet design, sub-modules, events, AI uses, roadmap (EdNet v1 in phase 2, v2 in phase 3, marketplaces in phase 4), ADR-015 and ADR-016.
- DATABASE.md §4.5 ER diagram and §5.15 `ednet` DDL; API.md §8.10 EdNet endpoints and quotas.
- CLIENT_REQUIREMENTS.md: BR-13/14, FR-EN-01 to 14, personas, KPIs, pricing, CR-15/16, risks R-13/14, decisions D-10 to D-12.
- OPERATIONS.md: Educator Programmes Ops function; pipelines P15–P17.
- Prompt templates B.15–B.17 below.

**Outputs:** all `docs/*.md`, `index_ok2.php` · **Commit:** `7cfed80`

---

#### PL-005 — Understanding check for the New SaaS Doc Guide

**Prompt (verbatim):**

> now write yes if you understand the "new saas doc guide" file in the repo

**Interpretation and outputs**
- The client had uploaded `docs/new-saas-doc-guide.md` and `docs/new-saas-business-guide.md` (commit `fe0daeb`). The assistant read the doc guide in full, answered "Yes" with a summary, and listed six conflicts with the existing docs (technology, AI, names, ages, pricing, doc file names) for the client to decide.
- No files changed.

---

#### PL-006 — Apply the client's fixed decisions and write the dev timeline

**Prompt (verbatim):**

> Use the following in all the files
>
> Technology	PHP 8.3 + MariaDB, server-rendered pages, no framework
> AI - Self-hosted models only, as you asked earlier
> Name and mudule names - "IQSkool", "Olympiad", "EdNet"
> Ages	5–18
> Pricing (Stud) - Pro ₦4,500, Elite ₦6,500, Genius ₦9,000 (from the current site)
> Pricing (bulk) - Family of 2 ₦7,500, Family Plus (3-5) ₦12,500, Teacher Pro ₦5,000, School ₦3,500 per learner per year
>
> then write a clear sequence of steps to write handle this saas - for all pages and everything needed in it in a dev timeline file "a0_dev.md"

**Interpretation and assumptions**
- "All the files" = every document in `docs/` (including both new-saas guides) and the landing page. Verbatim prompts quoted inside the guides and this log were left unchanged.
- **Technology:** the TypeScript design (Next.js, NestJS, Expo, PostgreSQL, ClickHouse, NATS, Kubernetes) was replaced by plain PHP 8.3 + MariaDB 11.8: server-rendered pages, `includes/*_functions.php`, PWA + Android Trusted Web Activity instead of a native app, a PHP WebSocket server (Workerman) for games, an outbox table instead of a message broker, MariaDB FULLTEXT and the native `VECTOR` type instead of a search engine and pgvector, tenant-scoped query helpers instead of row-level security, and Nginx + PHP-FPM on VMs (Terraform + Ansible) instead of ECS/EKS. vLLM (Python) remains only as the GPU model-serving runtime behind the PHP AI gateway.
- **AI:** the doc guide's "Claude through a provider adapter" was replaced with self-hosted open-weight models through the internal gateway.
- **Names and ages:** "IQskool", "Q-Olympiad" and "edNet" became IQSkool, Olympiad and EdNet; all age ranges became 5–18 with the four bands.
- **Pricing:** individual plans are per learner per month; 6-month (−10%) and 12-month (−20%) tenure discounts from the current site still apply to monthly plans; TechKids course tiers are included in the matching plan; "Family of 2" means a household with 2 children. Derived figures in the business guide (market size, ARPA) were recalculated. Olympiad entry fees and non-NGN prices were not specified and stay as they were (open decisions).
- The live contact mailbox on the landing page was kept (decision D-13).

**Key outputs**
- `docs/a0_dev.md`: fixed decisions; 52-week timeline from 23 Nov 2026 (GA Monday 19 April 2027); every step with pages, backend, prompts and Done-when checks; complete page inventory; API build order; migration order; background jobs; definition of done.
- ARCHITECTURE.md §5–7, 9.4, 10, 11.3, 14, 17, 18 and ADRs rewritten for PHP + MariaDB; ADR-017 records the price book.
- DATABASE.md rewritten as MariaDB DDL with table prefixes; API.md, OPERATIONS.md, CLIENT_REQUIREMENTS.md updated; both guides updated; landing page prices (Elite ₦6,500, Genius ₦9,000), bulk plans row and FAQ ages 5–18.

**Outputs:** all `docs/*.md`, `index_ok2.php`, `docs/a0_dev.md` · **Commit:** `8e9506f`

---

#### PL-007 — Scaffold the whole SaaS with placeholders

**Prompt (verbatim):**

> now write the scafold.py to generate the complete files needed in this saas with all the needed placeholders not the actual content then run the scaffold. Note that the
>
> Techkids courses are - Python, scratch, wed design, App Design, Java, Graphics Design, Media Production, Data Science, AI engr., Cloud Computing, Cybersec, SysAdm, web3, game dev and so on and then the studymate is for elementary, mid school, high school and a-level - as well as exam prep

**Interpretation and assumptions**
- `scaffold.py` is the single source of truth for the file tree (as the New SaaS Doc Guide requires). Every file gets a header (purpose, URL, roles, phase, step, spec) and `{{PLACEHOLDER}}` markers. No real implementation code is written. Existing files are never overwritten; `docs/file-structure.md`, `docs/dev-stages.md`, `docs/dashboards.csv` and `docs/dashboards-backend.csv` are regenerated on every run.
- Placeholder PHP is valid PHP: pages return HTTP 501 "not built yet", tests are marked incomplete, config and language files return empty arrays.
- "and so on" for TechKids: the client's 14 courses plus four from the current site (Computer Literacy and Microsoft Office, Digital Marketing, Mobile App Development, Robotics). Tiers and ages are proposals.
- StudyMate levels: Elementary (Nursery 3 – Primary 6, ages 5–11), Middle School (JSS 1–3), High School (SSS 1–3), A-Level, each with its own subjects; ExamPrep exams are linked to levels (Common Entrance, BECE, WAEC, NECO, JAMB UTME, Post-UTME, IGCSE, A-Level, SAT).
- A GitHub Actions workflow is generated as `infra/github/ci.yml.template`, not in `.github/workflows/`, so an empty workflow doesn't fail on every push.

**Key outputs**
- `scaffold.py` with `--dry-run`, `--check`, `--list` and `--phase`; run once: 1,276 files (186 pages, 68 handlers, 153 API endpoints, 5 webhooks, 56 include files, 165 migrations, 19 seeds, 256 test files, 81 content folders, 63 docs, 56 language files and more). All 858 PHP files pass `php -l`.
- ARCHITECTURE.md §8.1 (StudyMate levels) and §8.2 (TechKids catalogue), CLIENT_REQUIREMENTS.md FR-TK-01 and a0_dev.md step 0.1 updated.

**Outputs:** `scaffold.py`, generated tree, `docs/*.md` updates · **Commit:** `78a9dcd`

---

#### PL-008 — Fill every doc with ideal content

**Prompt (verbatim):**

> Now can you ensure all doc files have the ideal content for the saas

**Interpretation and assumptions**
- "All doc files" = every Markdown/YAML doc the scaffold created as a placeholder: the 48 docs in `docs/` (from the New SaaS Doc Guide Part 1.2) plus `docs/openapi.yaml`, the 81 content outlines in `content/`, and the infra, AI-gateway, code-runner and legacy READMEs. Existing core docs (ARCHITECTURE, DATABASE, API, CLIENT_REQUIREMENTS, OPERATIONS, a0_dev, guides) were kept and cross-checked.
- Everything follows the fixed decisions: PHP 8.3 + MariaDB, no framework; self-hosted AI only; IQSkool / Olympiad / EdNet; ages 5–18; the NGN price book.
- Content files are **outlines** (outcomes, modules, topics, blueprints); actual lessons and items come from the content team. Exam formats carry a "verify with the exam body" note because they change.
- Business-plan figures are labelled planning assumptions (base MRR ₦14.0m at month 12) for the client to confirm; they supersede the business guide's older worked example once confirmed.
- `workflows.md` sitemap and `page-features.md` were generated from `scaffold.py` page data (186 pages).

**Key outputs**
- Product: product brief, system design, roles, value pathways, brand and design system, content guide, safeguarding.
- Build: build guide, auth guide, workflows + sitemap, page features, API guide, AI integration, events, localisation, integrations, billing, tracking plan, OpenAPI 3.1 contract.
- Quality: TDD guide, QA guide, accessibility, security, privacy engineering.
- Ops: deployment, cPanel and VPS guides, DevOps guide and roadmap, CI/CD, release management, observability, runbooks, cost and capacity, launch checklist, remaining work, changelog, user guide.
- Business and decisions: business plan, CEO roadmap, SaaS review, project rating, business index, prompt feedback, ADR-000 to ADR-003.
- Content outlines for 18 TechKids courses, 4 StudyMate levels with 36 subjects, 9 exams, 5 MindGames titles, Olympiad, 6 EdNet CPD courses, resource library and skill graph.
- All relative links checked (0 broken); `scaffold.py --check` still 1276/1276.

**Outputs:** docs across the repo · **Commit:** `9845e79`

---

#### PL-009 — README, legacy move, Resource Hub, local setup, migrations, public pages, more TechKids courses

**Prompt (verbatim):**

> write the README and move the legacy pages to legacy/
> then add the resource module ( ebooks, software and other edTools - own and affiliate) into the saas. Then ensure you include the local setup of this saas on local machine with the clear steps to test the saas
>
> Then go ahead to write the initial migrate and DB files as well as the frontend public pages
>
> Also ensure that the techkid courses include Data analysis, networking, project mgt, digital marketing, business dev, business intelligence and IoT&robotics

**Interpretation and assumptions**
- "Resource module" = a new **Resource Hub** (eBooks, eWorkbooks, software, ed-tools, kits), separate from EdNet's teaching-resources library. Own items are included in plan tiers or sold one-off; affiliate items carry a disclosure and their links are shown **only to signed-in adults**, never to children. Public catalogue now; library, reader, purchases and affiliate tracking in new step 2.7.
- "Initial migrate and DB files" = the migrate and seed scripts, all phase-0 tables, plus the tables the public site reads (levels/subjects, TechKids courses, exams, Resource Hub) — 62 migrations — and the reference seeds. Remaining migrations stay placeholders (skipped, not recorded) until their steps.
- "Frontend public pages" = every step-0.6 public page, server-rendered with templates, design-system CSS and copy in `lang/`; pre-launch calls to action point to the pilot/waitlist because sign-up isn't built yet. Legal pages are marked as drafts pending legal review.
- TechKids: Digital Marketing already existed; added Data Analysis, Computer Networking, Project Management, Business Development, Business Intelligence; Robotics became IoT and Robotics (23 courses). Tiers and ages remain proposals.

**Verification**
- Migrations and seeds applied on MariaDB 11.8 (idempotent re-runs, `--check` clean); price book checked to the naira.
- `make up / migrate / seed-demo / smoke / fresh` on the Docker stack and the no-Docker PHP built-in server path; 70 public URLs pass; pages rendered in Chromium at desktop and phone sizes with no console errors.
- Bugs found and fixed during testing: an Nginx `try_files` pattern that served PHP source (also corrected in the docs; the smoke test now fails if source is exposed); a template-variable collision that renamed every form field; sessions started after output for returning visitors; pricing copy lookups for dotted plan codes; desktop navigation hidden inside `<details>`.
- In the sandbox, image builds couldn't reach Debian's mirror or PECL, so a test image with the same PHP version and settings was used; the committed Dockerfile builds normally on an open network.

**Outputs:** see the commit messages after `9845e79`

---

#### PL-010 — Secure sign-in with email verification and social login; dashboards for every role; efficiency and QA doc; Composer setup

**Prompt (verbatim):**

> Now ensure the login and register pages are functional in a secured format with reg email verification or Gmail, Facebook, LinkedIn to register or login then add the ideal dashboard with premium sidebar nav for all users from admin, stud, tutor, gameMgr, examMgr, author, parent-or-sch-club, and any other users. Ensure you add all the inner user pages with placeholders for every user activity and functionality. Then add an efficiency and QA doc to the doc with all possible duplicate files or close functionalities that require merging them or reworking them both in docs and or main files. Then add option C : for composer to be local setup file in the doc

**Interpretation and assumptions**
- "Functional in a secured format": real accounts in MariaDB with Argon2id, CSRF, rate limits, lockout, single-use hashed email tokens, no account enumeration, session regeneration, audit log, and TOTP two-step verification for staff. "Gmail" = Google sign-in (OIDC + PKCE); Facebook and LinkedIn added the same way; a provider shows only when its keys are configured, and a local-only Dev provider lets the flow be tested without keys.
- Child safety rules from the safeguarding doc still apply: students can self-register from 13; under 18 needs guardian approval by email; under-13s are added by a parent or school. Staff can't use social sign-in.
- "All users": learner, parent, teacher, tutor, school-or-club (one dashboard; the organisation type differs), judge, sponsor, author, game manager, exam manager, admin, plus safeguarding, support and finance staff (split out of admin). "Inner pages with placeholders": every page a role needs, each checking sign-in and role and showing its purpose, planned features and build step. One JSON file drives sidebars, access and page generation.
- Efficiency doc: list duplicates in docs and code with an action and priority, and apply the quick wins now (admin split, merged pages, data-driven tests, generators moved into the repo).
- "Option C: composer": Composer scripts for setup, serve, migrate, seed, tests and helpers, documented next to Docker (A) and plain PHP (B). Composer only adds PHPUnit for development; the app stays framework-free.

**Verification**
- Migrations 171–178 applied on MariaDB 11.8 (PHP built-in server and the Docker stack with Nginx + Mailpit); demo seeds for every role loaded.
- `scripts/auth-smoke.php` passed every check (52): parent sign-up → email link → sign-in → dashboard → 403s → sign-out; student 13–17 → guardian approval → sign-in; under-13 refused; reset; 15 demo accounts incl. staff 2FA; role switcher; Dev social sign-up and return; forged OAuth state rejected.
- `scripts/smoke-test.php` passed (74 URLs + all dashboard pages redirect visitors to sign-in); PHPUnit via `composer test`; `scaffold.py --check` and `--orphans` clean; dashboards checked in Chromium at desktop and phone sizes.

**Outputs:** see the commit messages after `3c18405`

---

#### PL-011 — Child PIN/picture login, real social sign-in, shareable reports, EdNet appraisal and core courses

**Prompt (verbatim):**

> now build the child PIN and picture login (step 0.7b)
>
> As well as the real social sign-in, sharable study report, mind game report and Olympiad report. Ednet appraisal for educators and the core ed-mgt and ed-productivity courses for educators, parents, school admin, special homes and special kids care courses and effective mgt.

**Interpretation and assumptions**
- Child login follows the safeguarding design: parents add children (that records consent), choose a PIN or 4-picture password, and trust family devices; children sign in only on trusted devices. Class-code login waits for classes (step 1.7).
- "Real social sign-in" = production-grade: verify Google/LinkedIn ID tokens against their published keys, Facebook `appsecret_proof`, one exact redirect URI, account linking, and a go-live check script. Real keys still have to be created by the client (Meta app review included).
- Reports read the tables the modules will write (learning events, games, Olympiad results); until those modules ship, demo seeds supply 90 days of activity. Sharing = read-only, expiring, revocable links created by a parent (or an adult learner), first name only.
- "Special homes" = children's homes, orphanages and residential care; "special kids care" = special educational needs and disabilities (SEN). "Effective mgt" = a general management course for heads of department, administrators and home managers. Courses were written as practical, self-paced CPD with a short check per lesson and a signed certificate; three earlier planned courses stay "coming soon".
- Appraisal follows ARCHITECTURE §8.6: humans give every rating (no AI scoring); school cycles plus a private self-appraisal for independent teachers and tutors.

**Verification**
- Migrations 094, 106–108, 123–127, 132–137, 148–153 and 179–181 applied on MariaDB 11.8; reference and demo seeds loaded.
- `scripts/auth-smoke.php`: all 98 checks pass (adds child PIN/picture sign-in and lockout, account linking, courses and certificates, report sharing and revocation, appraisal end to end, self-appraisal).
- PHPUnit (including ID-token verification and course-content tests), `smoke-test.php`, `scaffold.py --check/--orphans`, and Chromium screenshots at desktop and phone sizes with no console errors.
- Live check: Google's discovery document and keys matched `config/auth.php`; LinkedIn's could not be reached from the sandbox network.

**Outputs:** see the commit messages after `7a0de22`

---

#### PL-012 — Billing and Paystack checkout, plan-gated modules, paid courses and resources, tutor marketplace

**Prompt (verbatim):**

> now build billing and Paystack checkout (step 0.9) then ensure the subscription plans are effective for ( study mate, exam prep, mind games, Olympiad) then the courses are solo booking, and ebooks or software are 1-off payment for any student. Courses and all activities have time limit 3 months 6 months or annual.
>
> Then the top 3%, 10% and 20% appraised tutor that have completed required courses can launch own subjects in study mate to earn royalties or match with direct students for live tutoring for any exam with 3 to 6 months tenure.

**Interpretation and assumptions**
- "Time limit 3, 6 or annual" = every purchase buys a fixed term, paid upfront, no auto-renewal. Kept the fixed discounts (6 months −10%, 12 months −20%) and priced 3 months at 3 × monthly with no discount.
- "Effective for StudyMate, ExamPrep, MindGames, Olympiad" = plans now gate learner pages by tier (Free limited, Pro full, Elite adds Olympiad qualifiers and tutor subjects, Genius adds finals and a tutoring discount).
- "Solo booking" courses = each EdNet course is bought on its own for 3/6/12 months. Course prices are provisional (D-16).
- "1-off payment for any student" = a guardian (or an 18-year-old) can buy an own eBook/software item for any child, for a term, without needing a plan.
- "Top 3%, 10% and 20%" = three tiers (Platinum, Gold, Silver) by appraisal rank, all eligible; tier sets the royalty share, platform fee and capacity. Required courses: Safeguarding Essentials, Assessment for Learning, Lesson Planning that Works. Self-appraisals don't count; tutors are appraised by a school or the IQSkool tutor network.
- Royalties = usage-weighted share of each learner's monthly plan revenue. Percentages are proposals (D-17).

**Verification**
- Migrations 160–162 and 182–184 applied on MariaDB 11.8; price book and demo seeds loaded.
- `scripts/auth-smoke.php`: all 124 checks pass on repeated runs (adds plan gates, failed and successful mock payments, no double grant, ledger balance, receipts, Resource Hub purchase, invalid webhook, course booking, tutor eligibility, subject review, matching, booking → payouts, royalties).
- PHPUnit (term pricing, webhook signatures, tier thresholds), `smoke-test.php`, `scaffold.py --check/--orphans`, Chromium screenshots of checkout, family plans, find-a-tutor and tutor home.
- Real Paystack calls were not made (no keys in this environment); the adapter follows Paystack's documented initialise/verify/webhook API and is covered by the mock path.

**Outputs:** see the commit messages after `5ae4c7f`

---

#### PL-086 — Larger Yoruba, Hausa and Igbo word lists, header bands for ExamPrep, eTutoring and MindGames, lesson colour boxes and media, ExamPrep Overview, samples, performance and term choice

**Prompt (verbatim):**

> Extend the Yoruba, Hausa and Igbo word lists
>
> now ensure the ExamPrep, etutoring and Mindgames pages also be classic and attractive as well 
>
> In the dashboard, make the main link dropdown icons slightly different colour 
>
> Add colour boxes and unique sectioning to the Studymate Weekly sesson pages ( to make the lessson interesting and i nteractive ) then add media files to the lesson page for essential file support when needed in some lessons (not to distract when no media file exist ). Then s=do the same for the lesson page in Techkids as well.
>
> ExamPrep in dashboard
> 	A. Add another link to the ExamPrep - "Overview" for Key concepts, all formula, subtopics, practicals, all keypoints and everything needed in the selected exam & specific subject. 
> 	B.Add sample Questions to each exam 
>
> Ensure you add sample questions for some of the exams in the ExamPrep. Then add student performance as well as best  and average performance on the platform as well as last real exam performance metrics 
>
> Then add a new card in the Exam Prep for 1st or 2nd or 3rd term for non terminal classes. 
>
> Now add the eTutorig overview header as well to the ideal pages and all needed sub pages

**Interpretation:**
- "Classic and attractive" = the same header band TechKids got in PL-085 (title, the learner's numbers, tabs), in each module's colours, on every page of ExamPrep, eTutoring (learner, parent and educator pages) and MindGames; plus tidier cards.
- "Main link dropdown icons" = icons of sidebar links that open a sub-menu get their own colour (soft sky blue; pink when open or active).
- "Weekly session pages" = the StudyMate lesson page (each diary week opens a lesson); TechKids = the module view of a course.
- Media "when needed" = a lesson lists files in an optional `media` field; only local files that exist (or https PDFs and links) are shown, and the section is left out when there are none.
- "Overview" = a new ExamPrep page per exam and subject. Formulas and practicals are curated for the main WAEC/NECO and BECE subjects; other subjects use the "rules" found in the lesson key points.
- Sample questions = IQSkool's own practice items in the exam's style, labelled as not past papers.
- Performance = the learner's own mocks; IQSkool-wide best and average only as anonymous totals once 5 sittings exist; last real exam only where a published figure has a source we can link (WAEC and NECO 2025).
- Term card = the end-of-term mock can be taken for the 1st, 2nd or 3rd term (non-exam classes only, as before).

**What was built:**
- Word lists: Yoruba 259 (was 126), Hausa 291 (was 126), Igbo 219 (was 101) everyday words, still beta packs for native review.
- Sidebar: coloured icons and chevrons on main links with a sub-menu.
- Lessons: a lesson map with "Got it" ticks and a progress count (`lesson-player.js`), coloured boxes for the big idea, each part, the worked example (answer behind "Try it yourself first"), key points and finish; the same on TechKids modules (with "Try this code" and a code-lab challenge box). `lesson_media()` and `partials/lesson-media.php` show pictures, video, audio, PDFs and links; content validators report media that would be dropped; two example SVGs.
- ExamPrep: `partials/ep-head.php` (Exams · Overview · Mocks · Term exams) on the hub, Overview, Mocks and Report pages; `/learn/examprep/overview` (exam and subject pickers, performance cards, accordions for key concepts, formulas and rules, topics and subtopics, practicals, key points, tips; sample questions with hidden answers); `content/examprep/overview/*.json` and `content/examprep/real-results.json`; `ep_overview()`, `ep_samples()`, `ep_my_stats()`, `ep_platform_stats()`, `ep_real_results()`; the term card picks 1st, 2nd or 3rd term (`ep_term_mock($profile, $term)`); the public exam page shows two sample questions for three core subjects and the last cited result; fixed the exam card's "About this exam" link (`?slug=`).
- eTutoring: `partials/etutor-head.php` with educators, classes, lessons this month and upcoming (learner, parent) or students, open classes, lessons and delivered (educator), on /learn/etutoring, tutor subjects, /parent/etutoring and the three /teach/etutor pages (`etutor_head_stats()`).
- MindGames: `partials/mg-head.php` (chess rating, puzzles, Sqrabble wins, Olympiad streak; tabs All games · Chess · Sqrabble · IQ Ninja · Leagues · Weekly Challenge) on the hub, Chess, Sqrabble, IQ Ninja, Leagues, Weekly Challenge and Lab pages; repeated titles removed.

**Verification:**
- PHPUnit 1091 tests OK (new Learn_ModulePagesTest).
- php -l, php-cs-fixer, phpstan, architecture check, smoke test (89 URLs), link check (263 URLs), Playwright (17), auth-smoke all pass; scripts/a11y-check.js also covers the Overview page, the WAEC exam page and the two lessons with media; its one finding (lesson code blocks that scroll on phones were not keyboard-reachable) is fixed and re-checked.
- Screenshots at 1280 of the Overview, hub, term card (with a temporarily younger demo learner), mocks, public exam page, eTutoring (learner, parent, educator) and MindGames pages.

**Outputs:** see the commit messages after the PL-086 reply

---

#### PL-085 — Sqrabble language packs, Q-fit media centre and stale files, TechKids redesign, shareable portfolio, Activity page

**Prompt (verbatim):**

> Build Qcrabble multi-language word packs now as Sqrabble
>
> Then ensure the media section shows in the Qfit page as well as a link to the inner photo page
>
> now make the techkids page, the portfolio and any sub-page more attractive for smartkids with very effective space manegement and premium layout , 
> 	- also make the portfolio sharable (readonly) to share portfolio project stories and competence 
> 	- also make the Course overview and the "what you will learn" collapsible like accordion
>
> make the "marketing.qfit.features_title" section in the Q-fit a media center for pictures, facebook and youtuve 
>
> now change the Qcrabble to Sqrabble for the Unique multilangage word-board game 
>
> Add activity link to the Techkids Dropdown for the Activity Page

(With a screenshot of the live Q-fit page showing a raw "marketing.qfit.features_title" heading after the tracks.)

**Interpretation:** the raw key on the live site could not come from the current code (the key is gone); it comes from the old `public/q-fit-academy.php`, still on the server after the page moved to `public/q-fit-academy/index.php`, and the old file won over the folder. So: make a folder's index.php win, list files that releases removed, and give hosts a script to delete leftovers. Then turn the media card into a full-width media centre (photos, Facebook, YouTube) with a link to /q-fit-academy/media. Rename Qcrabble to Sqrabble and build real language packs (English, French, Yoruba, Hausa, Igbo, Pidgin). Redesign the learner TechKids pages for space and a premium look; add a read-only portfolio link (guardian or adult learner only, like shared reports); make the course overview and outcomes accordions; add an Activity page under TechKids.

**What was built:**
- Stale files: `.htaccess`, both nginx configs and the dev router try `path/index.php` before `path.php`; `config/removed_files.php` lists 26 removed paths; `php scripts/stale-files.php [--delete]` lists or deletes leftovers; hosting guide §2.7 step 5.
- Q-fit: a full-width "Media centre" section (#media) after the tracks — photo stage with thumbnails, Facebook and YouTube centres — with "More photos and videos" linking to /q-fit-academy/media; the events hub is its own section (#events).
- Sqrabble: renamed everywhere; `content/mindgames/words/sqrabble-packs.json` with six packs (letters, values, 100-tile bags; letters with marks such as ẹ, ọ, ṣ, ɓ, ɗ, ƙ, ị, ụ, ṅ are single tiles; tone marks and French accents are ignored); starter word lists for fr, yo, ha, ig, pcm (beta, for native-speaker review); `includes/games/sqrabble_functions.php`; the duel takes a language (migration 258 adds `mg_wordduel_games.lang`), the computer plays in that language, and buttons type the special letters (sqrabble.js).
- TechKids: one header band on every learner TechKids page (title, numbers, tabs Courses · Code lab · Project board · Portfolio · Activity); the hub has "Keep going" progress cards and a dense photo course grid; the learner course page has a compact hero with chips, progress and buy, then Course overview (open), What you will learn, Projects and Price as accordions, then the modules; the public course page has a compact hero, the same accordions (plus Modules) and a sticky price card.
- Portfolio: cards with each item's story, milestones and skills, a skills summary and counts; a read-only link (`/portfolio?t=`, migration 259 `tk_portfolio_shares`: hashed token, 7/30/90 days, view count, one live link, turn off) made by a guardian on /parent/child or an adult learner on their portfolio page (`/handlers/portfolio-share`); children see "ask your parent". The public page shows first name only, no forms, noindex, no referrer.
- Activity: /learn/techkids/activity, a timeline by day (courses, modules with scores, projects and milestones, code-lab pages, portfolio items, certificates), listed under TechKids in the learner sidebar.

**Verification:**
- PHPUnit 1078 tests OK (new StaleFilesTest, PortfolioPageTest, Techkids_LearnerPagesTest; Sqrabble pack tests in WordduelFunctionsTest; QFitAcademyPageTest updated).
- Browser: Sqrabble duels in Yoruba, Hausa and French with the letter buttons; parent creates a 7-day link, the public page opens (200, noindex) and a revoke turns it into a 404; screenshots of every TechKids page at 1280.
- php -l, php-cs-fixer, phpstan, architecture check, smoke test (89 URLs), link check (263 URLs), Playwright (17), auth-smoke (new: activity lists the finished project; a child cannot make a public link) all pass; scripts/a11y-check.js now also covers /learn/techkids/activity.

**Outputs:** see the commit messages after the PL-085 reply

---

#### PL-084 — Super in the compare table, learner My progress dropdown, Qcrabble, Q-fit media, curriculum sidebar, add-ons checklist, footer

**Prompt (verbatim):**

> Add Super to the pricing compare table
>
> in learner dashboard, put Assignment, rewards, my growth plan, my report on a dropdown. Then ensure each parent dropdown can toggle open/close when clicked
>
> Change the IQ-Word in learner sidebar to Qcrabble (a new unique board game just like the scrabble Go - but with upgrades and multi language support )
>
> Ensure that Q-fit Page media "marketing.qfit.features_title" section is very classic and interactive for  	- - top 6 pictures gallery  & the faceboon akd youtube media center 
>
> remove this from the curriculum page 
> 	( What your child learns, term by term
> 	Pick a class and a subject to see every topic in the order it is taught. MindGames have their own levels.)
>
> ensure the Price Add-on modal can list the courses or resources or other add-on in the simplest format with checkbox to add them to cart immidiately
>
> Ensure the "Family & school plan" button is on the extreme right just as the social media sidebar is on the extreme left 
>
> Ensure the curriculum has CLass and Subject and game types in the side bar to enable easier navigation across the curriculum - then number the topics not just bullet
>
> remove from footer 
> 	- EdNet for educators
> 	- IQSkool for schools
> 	- Pricing

**Interpretation:** nine changes. "marketing.qfit.features_title" no longer exists as a key; it was read as the Q-fit media card (top photos, Facebook, YouTube) on /q-fit-academy. "My growth plan" and "My report" are the learner's growth and reports pages. Qcrabble is a rename of IQ-Word (our own word board game); its multi-language word packs are not built yet, so the copy says more language packs are coming.

**What was built:**
- /pricing-v2: a Super column (gold) in the compare table and a new first row "StudyMate class categories" (Your class for Free to Genius; All, Elementary 1 to A-Level for Super). The table scrolls by keyboard on phones.
- /pricing-v2 add-ons modal: a plain checklist in groups (TechKids courses, EdNet courses for 3 months, Resource Hub items, and a "More add-ons" group linking Get a Tutor, eTutor and Special-learner support). Each tick goes straight into the cart (addons.js → /handlers/cart action=addons, JSON) and an untick takes it out; the cart badge and a status line update. Without JavaScript, "Update cart" posts the same form. Children see "ask a parent". New `cart_addon_lists()` and `cart_sync_addons()`.
- The Family & school plan button is a tab fixed to the extreme right edge (≥768px), opening as a drawer; Escape closes it.
- Learner sidebar: a new "My progress" parent (/learn/progress, a hub of 4 tiles with open assignments and level/XP) holding Assignments, Rewards, My growth plan and My reports. Every parent item in every dashboard sidebar now has a chevron button that opens and closes its sub-list (aria-expanded); it starts open on the current section.
- IQ-Word is renamed Qcrabble everywhere (sidebar, play pages, pricing, curriculum, MindGames copy, tests).
- Q-fit media card: a gallery with a large stage, the 6 top photos as numbered thumbnails (a click swaps the stage with a fade, the stage opens the lightbox, "3 / 6" counter); Facebook and YouTube are media centres with a banner, topic chips, albums or videos, and a follow button.
- /curriculum: the title and lead ("What your child learns, term by term…") are gone; a sticky left sidebar has Class, Subject and Game types groups (collapsible); topics are numbered through the year (ol with a start number and a number badge), and MindGames level topics are numbered too.
- Footer: removed EdNet for educators, IQSkool for schools and Pricing.

**Verification:**
- PHPUnit 1063 tests OK (new CartFunctionsTest add-ons test; OrgFunctionsTest now picks a household with an active member, since smoke runs leave ones without; PricingV2PageTest, CurriculumPageTest, QFitAcademyPageTest, InvitePageTest and DashboardFunctionsTest updated).
- Browser: ticking an add-on gives "Cart updated: 1 in your cart." and badge 1; unticking gives 0. Sidebar toggle opens and closes on /learn and on /learn/rewards. Q-fit thumbnail and lightbox flow at 1280 and 390.
- composer lint, php-cs-fixer, phpstan, architecture check, smoke test (89 URLs), link check (263 URLs), Playwright (17), auth-smoke (all pass); scripts/a11y-check.js (now also covers /pricing-v2, /curriculum by class and by game, and /learn/progress) found two dark-mode contrast problems (topic numbers, the Q-fit stage tag), both fixed and rechecked with axe in light and dark at desktop and phone.

**Outputs:** see the commit messages after the PL-084 reply

---

#### PL-083 — Super plan checkout (annual only, every StudyMate class category)

**Prompt (verbatim):**

> Build Super checkout

(Answer to the question after PL-082: "Should the Super plan be buyable in the cart ($250/year, all class categories)?")

**Interpretation:** make the reserved Super plan a real product that goes through the same cart → checkout → Paystack → fulfilment path as the other plans. Super is for one student, annual only, at $250 (₦349,250 at the 1,397 ₦/$ rate in config/currency.php), with everything in Genius plus every StudyMate class category (Elementary 1 to A-Level) open at once. The `cat_products.tier` CHECK allows free/pro/elite/genius only, so Super is tier `genius` with the feature flag `studymate.all_levels`; no migration was needed.

**What was built:**
- Price book: `plan.super` (tier genius, Genius modules and features + `studymate.all_levels`) with a single 12-month NG price; the built-in fallback price book has the same row (`'annual'`).
- Billing: `plan.super` in `billing_plan_codes()`; `BILLING_ANNUAL_PLANS` and `billing_plan_terms()` (12 only for Super); fulfilment stores `all_levels` on the entitlement; `learner_plan()` returns `all_levels` (true when any running plan has it).
- StudyMate: `sm_level_open()` opens every class category when the plan has `all_levels` (`sm_all_levels_open()`).
- Cart and checkout: Super in `CART_PLANS`; the cart prices it for 12 months and labels the term; checkout offers 12 months alone (any other term asked for becomes 12; the server also refuses other terms because no price exists).
- /pricing-v2: the Super band shows the price book amount and a "Choose Super" form that adds it to the cart (children see "ask a parent"); /parent/billing lists Super with its 12-month price; /pricing (v1 reference) is unchanged.

**Verification:**
- PHPUnit 1060 tests OK (new tests/Unit/SuperPlanTest.php: annual-only price, cart at 12 months, all categories open with a Super entitlement); PricingV2PageTest checks the Super form and amount; PriceBookFallbackTest checks the fallback row.
- Browser: parent → /pricing-v2 → Choose Super → /cart ("Super plan, 12 months ₦349,250") → /checkout shows 12 months only and Pay ₦349,250. Tolu's StudyMate showed 3 locked categories without Super and 0 locked with a Super entitlement (test row removed afterwards).
- composer lint, php-cs-fixer, phpstan, architecture check, smoke test (89 URLs), link check (263 URLs), Playwright (17), auth-smoke (all pass), axe on /pricing-v2, /parent/billing and the Super checkout.

**Outputs:** see the commit messages after the PL-083 reply

---

#### PL-082 — Curriculum filter colours and Share, footer links, invite links, pricing (Elite recommended, Genius special, Super plan, add-ons modal), MindGames Lab

**Prompt (verbatim):**

> In the public Curriculum page, put a nice background colour in the  subject filter bar and another unique one in the class  filter bar too
>
> Make Q-fit Academy the last link in the Product footer section
>
> Change the Blog link in the footer to "Study Forum " then add Specialist link to the Services Section 
>
>
> Now add the share  button to the curriculum pages as well as dashboard invite link (with checkbox to priority = Studymate, mindgame, techkids, Resource, Ednet) 
>
> Collapse the Family & School Plan sidebar until it's needed
>
> add colour background to the "At a glance" side button in the dashboard to make ot obviuous 
>
> Add mindgame Lab to Elite and Genius, the remove the IQleague  from pro plan (only weekly challenge can be in pro as well as others
>
> In pricing page - for the "Add-ons, when you want them" sections, 
> Add a single modal with side accordion for the list of available option
>
> Subscription Plan section footnote  (use special background and design for this section )
> Super plan ( for a student )- This is a researved plan for all categories in studymate (from elem 1 to A'Level ) - for the student to learn freely in-between the plans( annual subscription only at  $250 ) 
>
> Elite Plan is the "Recommended" while Genius plan is "Special"

**Interpretation and assumptions**
- **/curriculum filters:** the class bar has a StudyMate-blue background and the subject bar a TechKids-green one (mixed from the theme colours, so dark mode follows).
- **Footer:** Q-fit Academy is the last Products link; Blog is replaced by Study Forum (the forum is in My Studybox, so the link asks visitors to sign in); Services gains Specialists (/ednet#specialists). The /blog page itself stays.
- **Share button** (templates/partials/share.php) on /curriculum: WhatsApp, X, Facebook, LinkedIn, email and Copy link, plus the phone's share sheet where there is one. It shares the exact class/subject or game being viewed. Works without JavaScript.
- **Invite link** (/account/invite, adults only, in the account menu): tick StudyMate, MindGames, TechKids, Resource Hub and/or EdNet, make the link, copy or share it. The link opens /invite (noindex) with those products first as "Suggested for you". It carries only the product list — no name or account, nothing tracked — so there are no referral rewards.
- **Family & school builder** on /pricing-v2 starts closed on every screen; its button is coloured so it is easy to find.
- **"At a glance"** (dashboard right sidebar) button has an indigo-violet background, open or closed.
- **Plans:** Elite is Recommended, Genius is Special. MindGames Lab is in Elite and Genius; IQ League tables move to Elite and Genius; Pro keeps every game and the Weekly Cup challenge.
  - MindGames Lab (/play/lab) is a real page: the Chess (7 professional + 5 extreme), word-board and IQ Ninja curricula level by level, each with a Practise link. Below Elite it explains the plan.
  - /play/leagues shows the league tables only on Elite and Genius (others are pointed to the Weekly Cup); the 5–7 own-progress view is unchanged.
- **Add-ons:** one "Browse all add-ons" modal with an accordion list (one open at a time): price from, a line about each, and a Details link.
- **Super plan:** a footnote band under the plans with its own dark, gold-edged design: one student, every StudyMate class category from Elementary 1 to A-Level, $250 a year, annual only. It is shown as reserved (Ask about Super → contact), not sold in the cart, because the price book and access rules do not have a cross-category plan yet.

**Verification:** new unit (Invite) and page (Invite) tests; updated curriculum and pricing-v2 tests; auth-smoke checks for the invite page (parent and child) and MindGames Lab (Free locked, Elite open); browser runs with axe of /pricing-v2 (with the add-ons modal open), /curriculum, /invite, /account/invite, /play/lab and /play/leagues; full check suite.

**Outputs:** see the commit messages after the PL-081 reply.

---

#### PL-081 — Curriculum page and manager, MindGames curricula, Studybox box, MindGames sidebar, ExamPrep Set date, levels and end-of-term mock

**Prompt (verbatim):**

> Keep the v1 pricing page for reference purpose - in developer dashboard.
>
> now add the  curriculum page ( link in footer after Q-fit Academy  in products )for the public page as well as the admin dashboard to handle the curriculum for all subjects (all topics per subject for each selected class ). then  write the Mindgame Curriculum also (chess 7 professional levels + 5 extreme curriculum for extraordinary players ) then the "scrabble" curriculum (assume the licence is now available ) then do the same for the IQ Ninja also.  leave out the Olympiad (weekly or anuual as this is tournament by strict rules and officiating guide across all games )
>
> Add a box icon (with count) in learner top bar - dropdown for planner, My Diary, capacity building, study forum, roadmap
>
> learner sidebar - add mindgame, chess, IQ-word, IQNinja, Olympiad (weekly league & annual olympiad)
>
> ExamPrep - add the "Set Date" button next to  "About this exam" to set Mock date for students next attempt ( allow only 1 attempt per month ) then add dificulty level ( std, adv, genius, super-kid ) where the questions for each level will be different in the db . Also add just 1 card for the "end of term"  Mock Exam card (for student not in terminal classes - student class will determin the exam to take internally.

**Interpretation and assumptions**
- **Pricing v1 for reference:** /pricing stays reachable (noindex) and is listed with /pricing-v2 under "Reference pages" on the developer dashboard. General site links and the sitemap now point to /pricing-v2; deep links into /pricing sections (courses, resources, specialists) are kept.
- **/curriculum** (footer, Products, after Q-fit Academy): a StudyMate tab with class pills (Primary 1–2, 3–4, 5–6, Junior Secondary, Senior Secondary, A-Level) and subject pills, showing every topic of the subject in three term columns with weeks; and a MindGames tab. Junior/Senior/A-Level topics are listed for the whole stage (the content has no per-year split yet).
- **/admin/curriculum** (Catalogue): per class, switch subjects on/off and, per topic, move it to another term or hide it (new `cur_topic_settings`, migration 257). The public page, diary and lessons follow these settings. MindGames curricula are listed read-only (they are content files).
- **MindGames curricula** in `content/mindgames/curriculum/`: Chess P1–P7 (professional, with rating bands) plus E1–E5 (extreme, for exceptional players); the licensed word-board game S1–S6 (the trademark name appears only in the language file, with a trademark line, as the licence is assumed); IQ Ninja belts N1–N7 across Q-Maths, Q-Code, word tiles and Word Grid. The Olympiad has no curriculum; the page says it runs under its own rules and officiating guide.
- **Studybox box** in the learner top bar: a box icon with a count (today's planner items + open targets) and a dropdown to Planner, My Diary, Capacity Builder, Study Forum and Roadmap, each with its own count.
- **Learner sidebar (MindGames):** MindGames, Chess, IQ-Word, IQ Ninja (with its games), Olympiad (with Weekly league and the Weekly Cup under it).
- **ExamPrep:**
  - **Set date** sits next to "About this exam" (and on the mocks page and the end-of-term card). The date must be on or after the date the next attempt opens and within a year (`ep_mock_plans`).
  - **One attempt a month:** a learner can start one self-chosen mock per calendar month (an unfinished one can be resumed; mocks set by a school are exempt). The page shows when the next attempt opens.
  - **Levels Standard, Advanced, Genius and Super-kid** draw different questions: Standard uses StudyMate practice; Advanced, Genius and Super-kid come from the new `ep_items` bank (Advanced imported from the topic quizzes; Genius and Super-kid written for Mathematics at Elementary, Junior and Senior Secondary). A level with fewer than 10 questions for the exam is shown as "Coming soon".
  - **One End-of-term mock card** for learners not in a terminal class (not Primary 6, JSS 3, SS 3 or A-Level year 2). The class (from age and category) and the school term (Sep–Dec, Jan–Apr, May–Aug) choose the exam internally: 5 questions per live subject from that term's topics.

**Verification:** new unit tests (Curriculum, ExamprepLevels) and the /curriculum page test; updated sidebar and pricing-link tests; auth-smoke checks for the monthly limit, Set date and a Genius mock; browser runs of /curriculum, /admin/curriculum, the Studybox box and the ExamPrep pages with axe; full check suite.

**Outputs:** see the commit messages after the PL-080 reply.

---

#### PL-080 — Live pricing-v2 with family/school builder, payment-ready group subscriptions, dashboard right sidebar, premium StudyMate, My Studybox, Final Round

**Prompt (verbatim):**

> activate and use  the price v2 page - Remove the std plan ( split it's offer into free and pro ).  then in a collapsible  right sidebar -  add the bulk plan for family/school to effectively handle each student in the bulk plan with Subscription and any add on. Then ensure the DB can handle the subscriptions effectively in readiness for payment with paystack or flutterwave or directly to USD account with grey or cleva 
>
> Add collapsible resonsive right sidebar to the dashboard - disbale when not needed in specific dashboards via admin Layout manager page
>
> in the studymate page ensure it is desinged in a premium format that is engaging and attractive for each category of student. show the name, age, class of student in the right sidebar with the plan and quick study metrics and trackers. then change the subjects to pills to ensure space management with progress at basic, adv and mastery level in %.
>
> change the Roadmap page to "My Studybox " with very attractive and interactive engine for student engagement
> 	- planner Tool + schedule, reminder, and tracker(for study progress in formal and informal levels as well as cognitive and associateive and any mode ideal for each category of student )
> 	- My Diary ( Objective,  challenge, special study momemts and Target )
> 	- Capacity Builder ( Skill, talent, hobby and Project )
> 	- Study Forum 
>
> In practice page - add the serious "Final Round" with just 2 attempts ( complete topics for a term ) to test coverage and mastery of the topics 
>
> then move  the tutor subject in the studymate to eTutor in the sidebar

**Interpretation and assumptions**
- **Pricing v2 is live** (indexed, linked from the nav and footer as Pricing) and reads the price book. /pricing stays as the full list (courses, resources, specialists).
  - Standard is removed. Its outline-and-curriculum part is in Free; its study activities are in Pro.
  - Plans are priced per class category (`cat_prices.level_code`; NULL = Elementary/list price). Monthly: Pro ₦4,500 / ₦5,000 / ₦6,000 / ₦7,000; Elite ₦6,500 / ₦7,000 / ₦8,000 / ₦9,500; Genius ₦9,000 / ₦9,500 / ₦11,000 / ₦13,000 (Elementary / Junior / Senior / A-Level). 6 months −10%, 12 months −20%.
  - Each Choose button adds the plan for that class category to the cart, and checkout charges each learner at their own category.
- **Family & school builder** in a collapsible right sidebar on /pricing-v2: one row per student (name, class category, plan, optional TechKids / Resource Hub add-ons), a term, and the group discount (family 2+ −10%, 3+ −15%; school 6+ −20%, 50+ −25%; plans only, add-ons at list price). The group is saved and reviewed on /group-plan, where the buyer links each row to a child profile and pays.
- **Payment readiness:** new tables `bil_group_plans`, `bil_group_plan_members` (one row per student with list and discounted price), `bil_group_plan_addons`, `bil_group_discounts` and `bil_transfer_accounts`; `bil_subscriptions.group_plan_id` (migration 256).
  - Paystack and Flutterwave go through the normal checkout (provider chosen per payment; a provider that is not switched on is not offered).
  - USD by Grey or Cleva: an invoice in USD at the site's display rate (rounded up to whole dollars) with the transfer account details. Finance confirms the transfer on /finance/invoices, which activates the group and creates one subscription per child, linked to the group.
  - Transfer accounts are entered by finance on /finance/transfer-accounts (never committed or seeded); a USD method is shown only when an active account exists. Schools can also ask for a quote.
- **Dashboard right sidebar ("At a glance")**: collapsible on every dashboard (closed by default under 1280 px; the choice is remembered). Pages can add their own panels; otherwise it shows the person's card and quick links. Admins switch it off per dashboard on /admin/layout (on by default).
- **StudyMate** gets a premium hero per class category; subjects are pills with Basic (lessons read), Advanced (practised) and Mastery (mastered) as %. The right sidebar shows the learner's name, age, class (e.g. SS 1, from age), category, plan and expiry, quick metrics (streak, minutes this week, topics mastered, accuracy), a Basic/Advanced/Mastery tracker and Studybox counts.
- **My Studybox** (/learn/studybox, Pro) replaces "My roadmap" in the menu; the roadmap is its last tab.
  - Planner: a week of study sessions with study modes suited to the category (Elementary: learn, play, create, explore, read; others: formal, informal, cognitive, associative, exam practice, research), reminders, and a planned-vs-done tracker by mode.
  - My Diary: objectives, challenges, special study moments and targets (targets/objectives can be marked achieved).
  - Capacity Builder: skills, talents, hobbies and projects with progress and the next step.
  - Study Forum: questions and answers within the learner's category, first names only. Every post is checked by a moderator first (safeguarding moderation queue); links, emails and phone numbers are refused; 10 posts a day.
  - Reminders show on the page and the learner card; they are not sent by email or push yet.
- **Final Round** in Practice (/learn/studymate/final-round): per subject and term of the subject diary, two questions from every topic of the term (from the topic quiz), no hints, two attempts (attempt 2 has different questions), 70% to pass. It opens once every lesson of the term has been read (Elementary uses the learner's class group). Results show by topic.
- **Tutor subjects** moved from StudyMate to the eTutoring menu.

**Verification:** new unit tests (GroupPlan, Studybox, FinalRound, Layout) and the rewritten pricing-v2 page test; auth-smoke checks for My Studybox and the Final Round; browser runs of the family builder, Studybox (all tabs, add/done/diary/capacity/forum) and two Final Round attempts at 1440 and 390 px with axe; full check suite.

**Outputs:** see the commit messages after the PL-079 reply.

---

#### PL-079 — One-line pricing filters, Free onboarding plan (enforced), nav un-bolded, static /pricing-v2 proposal

**Prompt (verbatim):**

> [image of pricing controls] can you put all these filter in pricing in one line 
> 3 months  6 months (−10%) 12 months (−20%)    - Class category  - Student’s age 
>  then - remove the following text 
> "Every plan covers StudyMate (all subjects, ExamPrep mocks) and MindGames (games, leagues and the Olympiad). "       and also      "TechKids, the Resource Hub and EdNet (EdTech) are not in the subscription. Add any of them on top of a plan, or on their own."
>
> Then add the free plan to the proce page as a special onboarding plan -
>  limited  studymate (curriculum and subject outline only - no activity ) , 
> limited  mindgame ( play 5 games oer week in any 2 games out of (chess, iq-word, iq-ninja or iq-league )
>
> remove the bold format in the  studymate and mindgame nav
>
> Now keep the pricing page intact - but write a new static pricing-v2  page - no db for this yet ( to add standard plan before pro, plan and also include new pricing structure for elem, jr, sr, A'level ) according to ideal pricing for the various plan. ensure it is also premium and easy to use without confusing the users - also include all other features in a more simplified format.

**Interpretation and assumptions**
- One line: on screens 1000 px and wider the tenure toggle, class category and student's age sit in one pill row (labels kept for screen readers). On phones they wrap.
- The two banner sentences are removed (the copy is empty and the page leaves out empty paragraphs).
- Free is a special onboarding plan, shown as its own card under the paid plans (₦0, Start free → /start). It is enforced in code, so the card is honest:
  - StudyMate on Free = curriculum, diary and subject outlines only. `sm_can_open()` now needs Pro, so lessons, practice, quizzes and the placement test are closed on Free. The subject page explains this.
  - MindGames on Free = 5 plays a week (Monday to Sunday, UTC) in at most 2 of Chess, IQ-Word, IQ Ninja and IQ League. New table `mg_free_plays` (migration 255). `mg_free_use()` counts a play when a game starts: a chess game or puzzle, an IQ-Word game, a Q-Maths round, a Q-Code level, a word-tiles day or a Word Grid game (IQ Ninja), or the Weekly Cup sprint (IQ League). Replaying the same round counts once.
  - So Free learners can choose among those games, the Pro-only gates on IQ-Word, Q-Code, word tiles, Word Grid, Leagues and the Weekly Cup were removed. The allowance replaces them, and Pro and above have no limit. A banner on the MindGames pages shows the games left this week.
- Nav: StudyMate and MindGames are no longer bold (their class and hint stay).
- /pricing is unchanged apart from the above. `/pricing-v2` is a new static proposal: it reads no database, is noindex, is not in the nav and is labelled "Proposed pricing, not live yet".
  - Plans: Free, Standard (new, before Pro), Pro (recommended), Elite and Genius.
  - Proposed monthly prices for Elementary / Junior Secondary / Senior Secondary / A-Level:

    | Plan | Elementary | Junior | Senior | A-Level |
    |---|---|---|---|---|
    | Standard | ₦2,500 | ₦3,000 | ₦3,500 | ₦4,000 |
    | Pro | ₦4,000 | ₦4,500 | ₦5,500 | ₦6,500 |
    | Elite | ₦6,000 | ₦6,500 | ₦7,500 | ₦9,000 |
    | Genius | ₦8,500 | ₦9,000 | ₦10,500 | ₦12,500 |

    Pro for Elementary matches today's Pro (₦4,000 for 3 months). Older classes cost more because there is more content and exam preparation.
  - Terms: 6 months −10%, 12 months −20%.
  - The class category and term pickers are CSS-only radios, so they work without JavaScript.
  - A 9-row comparison table, and the add-ons with today's "from" prices.

**Verification**
- PHPUnit: new `PricingV2PageTest` and `MindgamesFreeAllowanceTest`; the StudyMate and authz tests were updated for outline-only Free.
- `auth-smoke.php`: Free sees outlines only; activities are checked under a temporary test Pro plan; new MindGames allowance checks.
- Also run: `smoke-test.php`, `link-check.php`, Playwright E2E, lint, PHP-CS-Fixer, PHPStan, architecture check, docs drift.
- axe on /pricing, /pricing-v2 and a Free learner's /play, /play/ninja, IQ-Word and subject page.
- Screenshots of /pricing and /pricing-v2 on desktop and phone.

**Outputs:** see the commit messages after the PL-078 reply

---

#### PL-078 — Stuck 419/500 in developer mode, styling problems, family heading removed, go-live polish

**Prompt (verbatim):**

> Demo error - 419 or 500 and so on is showing in developer mode preventing logout oe login page until composer is restarted
>
> the css or styling in so may pages like pricing, even mindgames is not coming out in the expected way. then remove "For families, teachers and schools" text from the ricing page 
>
> then ensiure the pages are premium and ready to go live

**Interpretation and assumptions**
- The 419/500 could not be reproduced exactly here (Linux); the likely causes on a Windows dev machine were fixed at the root:
  - The app turns every PHP warning into a 500. Session warnings (a session file that cannot be read or deleted, common with `php -S` on Windows) are now caught: a broken session is replaced by a fresh one (`session_start_fresh()`), and sign-in, role switch and 2FA rotate the session id with `session_rotate()`, which recovers instead of leaving an unsaved session (which then gave 419 on every form).
  - An out-of-date form from one of our own pages (Origin/Referer is this host) no longer ends on a 419: nothing is changed and the person goes back to a fresh copy of the page with "please try again". Forms from other sites, or with no Origin/Referer, still get a 419.
  - Sign-out works from a stale page of ours (sign-out changes nothing else); another site still cannot sign anyone out.
  - Pages with forms are sent `Cache-Control: no-store`, so the back button reloads them with a current token.
  - Found while testing: signing out as admin and signing in as a parent sent the parent to the remembered `/admin` page (403). The page remembered for after sign-in is now used only if the new user can open it (switching role if needed).
- "Styling not as expected": the pages render correctly here in Chromium at 1366 px and on a phone, with no failed CSS or JS loads. The likely cause on a dev machine is an error half-way through a page: the error page was drawn inside the half-built page, which looks like broken styling. Every page is now buffered; an error replaces it with one clean error page, and with `APP_DEBUG=1` (local/staging only) it names the cause (usually a database that needs `composer migrate` after pulling).
- "Remove For families, teachers and schools": the heading is no longer shown (kept for screen readers as the group's name); the family column now lines up with the other plan cards.
- "Premium and ready to go live": full check suite on every public page, including a browser walk-through of demo sign-in, switching roles, sign-out, the back button, a stale second tab and a normal sign-in.

**Verification**
- PHPUnit (adds same-origin and back-path tests), `auth-smoke.php` (adds stale-token, sign-out and after-sign-in checks), `smoke-test.php`, `link-check.php`, Playwright E2E, lint, PHP-CS-Fixer, PHPStan, architecture check, docs drift, axe, a browser run of the developer flow, and a deliberate mid-page error that now shows one clean page.

**Outputs:** see the commit messages after the PL-077 reply

---

#### PL-077 — Pricing banner back as before, premium plan cards

**Prompt (verbatim):**

> [screenshot of the earlier /pricing banner: "Subscription — StudyMate + MindGames" card, "+", "Premium add-ons — Pay only for the extras you choose" card] can you retain the pricing page as before in the image provided 
>
> now ensure th pricing page is now premium and attractive with professional design

**Interpretation and assumptions**
- "Retain as before in the image" = the two-card banner (subscription card and premium add-ons card with their titles, text and chips) is back exactly as in PL-075; the PL-076 slim strip is removed. The rest of PL-076 stays (4 features a plan, short copy, fee table with Show all).
- "Premium and attractive" = plan cards are the same height with their buttons on one line; Pro has a "Recommended" badge (a recommendation, not a popularity claim) and sits slightly raised; every plan button is filled in its plan colour; the family/teacher/school column fills its height and is tidier; a "Good to know" trust row under the plans (secure Paystack checkout, no auto-renewal, one class category per learner, start free); the fee table has bolder course names and fees, lighter outline Select buttons and tighter rows.

**Verification**
- PHPUnit, Playwright E2E, `smoke-test.php`, `link-check.php`, lint, PHP-CS-Fixer, PHPStan, architecture check, docs drift, axe on all pricing views (light, and dark for contrast), screenshots on desktop and phone.

**Outputs:** see the commit messages after the PL-076 reply

---

#### PL-076 — Shorter premium pricing page, Specialist in the demo role switch, greyed StudyMate categories, Q-Lang out of IQ Ninja, Chess, IQ Ninja sidebar group

**Prompt (verbatim):**

> Now ensure the pricing page is actually premium and easy to use without too much text that will distract 
>
> Add specialist to the (Demo sign-in ---  switch role)
>
> remember to grey out (disable) the other class categories in the studymate (only paid subscribed category should be accessible.
>
> remove Q-Lang from IQ ninja. now use Sqrabble for the Q-Word as the alternative unique replacement for the intended scrabble 
>
> Then change IQ-chess back to chess
>
> Make IQ Ninja in the dashboard sidebar (the parent for the Q-maths, Q-code and others ) to avoid overloading the sidebar under mindgames.

**Interpretation and assumptions**
- "Premium, without too much text" = the long subscription/add-on banner is now one slim strip of chips; the "Who is it for?" guide and the add-on count lines are gone; every plan shows 4 features; copy is shortened everywhere; the course fee table shows 8 rows and a "Show all" button (works without JavaScript); prices are full size.
- "Specialist in the switch role bar" = the demo bar has a Specialist button. It signs in as specialist@demo and switches straight to the Specialist role (`/specialist`).
- "Grey out the other categories" = the locked StudyMate category tabs are now greyed (grayscale, lower opacity, lock icon) as well as not clickable.
- "Remove Q-Lang from IQ Ninja" = IQ Ninja now has Q-Maths Quest, Q-Code Quest, Word tiles and Word Grid. The Q-Lang page and code stay but are hidden from the menu and hub.
- "Sqrabble": **not used.** It sounds like the Scrabble trademark and is for the same kind of game, which breaks the standing rule (no Scrabble or close variants). The word game stays **IQ-Word**; other original names are offered in the reply.
- "IQ-chess back to chess" = the game is called **Chess** everywhere in the site copy and menus.
- "IQ Ninja as the parent in the sidebar" = a new `/play/ninja` hub page and a top-level IQ Ninja sidebar item; Q-Maths Quest, Q-Code Quest, Word tiles and Word Grid sit under it. MindGames keeps Weekly Cup, Leagues, Chess and IQ-Word. `config/dashboards.json` gets `nav_top` and `parent` keys for this.

**Verification**
- PHPUnit, Playwright E2E, `smoke-test.php`, `auth-smoke.php` (adds the IQ Ninja hub and sidebar nesting checks), `link-check.php`, lint, PHP-CS-Fixer, PHPStan, architecture check, docs drift, axe on /pricing, /play, /play/ninja and /play/qmaths, screenshots of pricing (desktop and phone), the ninja hub and the greyed StudyMate tabs.

**Outputs:** see the commit messages after the PL-075 commit

---

#### PL-075 — Class category and age on pricing, StudyMate for the learner's category only, specialists under eTutoring with a compulsory special-kid onboarding, specialist dashboard, premium course and resource lists

**Prompt (verbatim):**

> on the pricing page after the (3 months   6 months (−10%)  12 months (−20%)) - can you add the classategory dropdown and the age of student 
>
> Specialist nav in dashboard is under etutor page as the last session on the etutor page.
>
> dashbaord studymate page should have only the content for the student category only (elementary or any of the others only ) - disable the others not subsribed for )
>
> add specialist dashboard and demo account to developer dashboard. 
> then ensure the special kids sessions cover a compulsory "specal kid onboarding" with parents and kid - for evaluation and schedule mapping e.g adh, , dyslexia, dyscalculia, .... then followed by other special contact offers for subject specific or general learning training.
>
> Now ensure the course list sectionin the dashboard is well arranged in a premium professional way and that all long list of items like resource list for tutor are well aranged and resented for efficient usage

**Interpretation and assumptions**
- "Class category" = the StudyMate level (Elementary, Middle School, High School, A-Level), each shown with its usual ages. "Age of student" = 4–19. Choosing an age picks the matching category. The choice goes with the plan into the cart and, at checkout of a single-learner plan, onto the child's profile (`prf_learner_profiles.studymate_level`, migration 254). Family plans cover several children, so each child keeps their own category.
- "Only the content for the student category" = the learner's StudyMate shows only their own category (the one bought, else the one for their age band). The other categories show as locked tabs; their subject, lesson and placement pages say they are not in the learner's subscription.
- "Specialist nav under the eTutor page as the last section" = the parent's Mentoring page is now the last section of `/parent/etutoring` (`#specialists`); `/parent/mentoring` redirects there and is no longer in the sidebar.
- "Specialist dashboard" = a new Specialist role for approved mentors with the special-needs specialism: home, onboarding desk and mentees list. It is not stored as a role; it is added at sign-in when the mentor approval allows it, so tutor@demo also gets it. A new demo account `specialist@demo.iqskool.com` is a one-click button on `/dev`.
- "Compulsory special-kid onboarding" = parents ask for it with the child's needs (ADHD, dyslexia, dyscalculia, dysgraphia, dyspraxia, autism, speech and language, processing speed or memory, other) and free times. A specialist books a 60-minute video session with parent and child, then records an evaluation, the confirmed needs, a weekly schedule map (best times, sessions a week, minutes) and the next step: subject-specific support, general learning training or both. Special-needs programmes can only be booked after it. **The onboarding is free** — a product decision made here; it can be priced later.
- "Premium course list" = `/courses` for educators: a hero with counts, a "Continue learning" strip, then all courses as cards with audience tabs, search, show and sort. "Long lists like the tutor resource list" = `/teach/resources`: kind tabs with counts, a filter bar, rows grouped by subject, 30 a page with page links.

**Verification**
- Migration 254 applied on MariaDB 11.8; `install.sql`, `schema.sql`, `upgrade.sql` and the data dictionary regenerated; demo seeds load (adds `specialist_onboarding.sql`).
- PHPUnit (adds plan-for, category lock and onboarding tests), `smoke-test.php`, `auth-smoke.php` (adds the full onboarding flow, the programme gate before and after, the specialist pages, the category lock), `link-check.php`, Playwright E2E, lint, PHP-CS-Fixer, PHPStan, architecture check, docs drift, axe on the new and changed pages, full a11y scan.

**Outputs:** see the commit messages after the PL-074 reply

---

#### PL-074 — Subscription modules in the menu, IQ-Chess and IQ-Word, more currencies, add to cart everywhere, one-off resources

**Prompt (verbatim):**

> bolden the studymate and the mindgame nav to indicate the subscribeable modules  
>
> now in mindgames page - make the "Flagship competition" col-6 and then add an ideal image in the other col-6. then change the Q-Words to "IQ-Scrabble" as the custome scrabble version for this saas also rename the chess as IQ-Chess for consistency (only the IQ-ninja sub games with have Q prefix)
>
> write the clean steps to install the db into xampp with heidiSQL
>
> Add canadian dollar to the currency as well as egyptian currency
>
> Then ensure the Techkids and resources items have the "add to cart" button 
>
> Also bring out the book specialist or eTutor in the Ednet Page as the section before "How it works" in 3 column not 2 column in this section. (ensure the offers cards are not too wordy. Then ensure this offers can be updated in the db or more can be added
>
> Pricing page - resource purchase is one-off for any ebook or eWorkbooks, Ed-tools, Software. Then the "TechKids course fees" table should be a tab while resource table will be the next tab also (to list available resource - with filter to sort )

**Interpretation and assumptions**
- "IQ-Scrabble": Scrabble is a registered trademark, so the site must not use it (standing rule since PL-070). The word game is named **IQ-Word** instead, which follows the same IQ- pattern as IQ-Chess. The game itself is unchanged and original.
- "Only the IQ-ninja sub games have Q prefix" = IQ-Chess and IQ-Word get the IQ- prefix; the IQ-Ninja games (Q-Maths Quest etc.) keep Q-. Real chess in the Q-fit club is the sport and keeps its name.
- "Col-6" = two equal halves on wide screens, stacked on phones. The image is a royalty-free Unsplash photo (pencil on a timed answer sheet), stored locally with an SVG fallback.
- Currency rates for CAD and EGP are mid-market rates against the naira from public converters in December 2026, rounded; they are display-only (billing stays in naira).
- "Add to cart on TechKids and resources items" = on the listing cards as well as the item pages. Only IQSkool's own priced items can be bought; partner picks stay links. Children never see the buttons.
- "Offers can be updated in the db or more can be added" = programmes stay rows in `en_mentor_offers`, created and edited by approved mentors; admins get a card summary, order and status editor. Cards show the summary or the first sentence of the description.
- "One-off resource purchase" = `rs_items.price_minor` is the full price, bought once, never expiring. The term choices were removed from the item page, cart and checkout.
- "Filter to sort" = a type filter plus a sort menu.

**Verification**
- Migration 253 applied on MariaDB 11.8; `install.sql`, `schema.sql`, `upgrade.sql` and the data dictionary regenerated; demo seeds load.
- PHPUnit (992+ tests), `smoke-test.php`, `auth-smoke.php` (adds listing-card Add to cart, one-off resource checkout with no end date, admin programme edit), `link-check.php`, Playwright E2E, lint, PHP-CS-Fixer, PHPStan, architecture check, docs drift, axe on the changed pages, full a11y scan.

**Outputs:** see the commit messages after the PL-073 reply

---

#### PL-073 — Database set-up that works on a local XAMPP install

**Prompt (verbatim):**

> now ensure the migrate, install.sql, scheme.sql and all db work seemlessly well even on local pc on xampp

**Interpretation and assumptions**
- "On local PC on XAMPP" = XAMPP's bundled MariaDB 10.4 with its default `my.ini` (root with an empty password, `max_allowed_packet=1M`, small InnoDB log and buffer pool, `utf8mb4_general_ci` server collation, XAMPP's SQL mode, case-insensitive table names) and XAMPP's PHP 8.2. Real XAMPP on Windows/macOS isn't available here, so a MariaDB 10.4.34 server was started with exactly those settings and the site was run on PHP 8.2.36.
- "All DB work" = `db-migrate.php` on a fresh database, importing `install.sql` (as phpMyAdmin or the `mysql` client would), the reference and demo seeds, `schema.sql`/`upgrade.sql` regeneration, and the site's queries at run time.
- Fixes go in a new migration (252); applied migrations are never edited.
- PHP 8.2 passed every check, so `composer.json` now accepts it (all locked packages already allowed 8.2). Production stays on 8.3.

**Verification**
- MariaDB 10.4 (XAMPP settings): `db-migrate.php` ran all 252 migrations on a fresh database; `install.sql` plus all 23 reference seeds imported with no errors and `db-migrate.php` afterwards ran nothing; demo seed loaded; all 226 tables are `utf8mb4_unicode_ci`. Before migration 252 a join failed with error 1267 (fixed).
- MySQL 8.4: `install.sql` and seeds loaded, 226 tables, all `utf8mb4_unicode_ci`.
- PHP 8.2.36 without the zip extension, against the XAMPP-style database: `php -l` on every file, `smoke-test.php` (81 URLs) and `auth-smoke.php` all pass (the OneRoster download failed before the zip fallback).
- On the main set-up (PHP 8.3, MariaDB 11.8): PHPUnit (with the new migration-rules and zip tests), `auth-smoke.php`, smoke test, link check, Playwright, PHPStan, CS fixer, lint, architecture check, docs drift and axe.

**Outputs:** see the commits after `777d99b`

---

#### PL-072 — Strict diary order; Q-Word as the English vocabulary game; premium dashboards; new TechKids fees and levels

**Prompt (verbatim):**

> Enforce strict order.
>
> Use the word ""Scrabble" for "Q-Word" in Mindgames as nothing other than scrabble-en game is to build the vocabulary in english languate (more lanuages will come subsequently)
>
> Also ensure the content in the course and other pages in the dashboards are premium in design and professional for all users
>
> Update the tehkids lesson prices -----------------------------------------
> Computer Literacy and Microsoft Office (Pro-1) —   25000
> Scratch Programming (Pro-1) —  50000
> Business Development and Entrepreneurship (Pro-1) — 50000
> Python Programming (Pro-1) —  50000
>
> Web Design and Development (Pro-2) —  50000
> App Design (UI/UX and prototyping) (Pro-2) —  50000
> Digital Marketing for Young Entrepreneurs (Pro-2) —  50000
> Mobile App Development (Pro-2) —  50000
>
> Data Analysis (Elite-1) —  60000
> Graphics Design (Elite-1) —  60000
> Media Production (video, audio, animation) (Elite-1) —  60000
> Project Management (Elite-1) —  60000
>
> Computer Networking (Elite-2) —  70000
> Java Programming (Elite-2) —  70000
> IoT and Robotics (virtual and kits) (Elite-2) —  80000
> Business Intelligence (Power BI-style dashboards) (Elite-2) —  80000
> Game Development (Elite-2) —  80000
>
> AI Engineering (Genius) —  80000
> Cloud Computing (Genius) —  80000
> Cybersecurity (Genius) —  100000
> Data Science (Genius) —  100000
> System Administration (Linux and servers) (Genius) —  100000
> Web3 (blockchain, smart contracts, dApps) (Genius) —  100000

**Interpretation and assumptions**
- "Enforce strict order" answers the question at the end of PL-071: diary lessons open one at a time. A lesson needs every earlier lesson in its diary (same class group) read; lessons without written content yet never block. The rule is checked on the server (`sm_resolve()` → `sm_order_blocker()`), so the lesson, practice and quiz pages and their handlers all refuse an out-of-order topic, and the "next topic" links follow it. The plan gate is unchanged and checked first.
- "Scrabble": **not used.** Scrabble is a registered trademark (Hasbro in North America, Mattel elsewhere); naming IQSkool's game after it, or presenting the game as Scrabble, would use that brand without a licence. The game keeps its own name, **Q-Word**, and the copy now says what the client means: it is the English vocabulary word game, and more languages will follow. If the client gets a licence, the name is one line in `lang/en/play.php` and `lang/en/marketing.php`.
- "Premium and professional for all users": a design pass in `dashboard.css`, scoped to the dashboard content area so it applies to every role's pages at once (stat cards, tables, outcome lists, shortcut cards, forms, empty states, hero panels), plus a real bug fix: the shortcut cards were squeezed by the word-game tile style.
- Prices: the client's fees replace the market-based weekly formula. Pro-1/Pro-2/Elite-1/Elite-2/Genius are stored as tier + level (migration 251). Five courses change tier: Data Analysis, Graphics Design, Media Production and Project Management move to Elite; Mobile App Development moves to Pro. Courses are listed in the client's order. "Web Design and Development" is the existing course "Web Design (HTML, CSS, JavaScript)" and "Data Analysis" is "Data Analysis (spreadsheets to dashboards)"; titles are unchanged.

**Verification**
- Migration 251 applied; a fresh database migrated and seeded cleanly (23 courses, 9 at level 2).
- PHPUnit (986 tests, new strict-order and level/fee tests), `auth-smoke.php` (new: an out-of-order lesson is refused and cannot be marked read; it opens once the earlier lessons are read), smoke test, link check, Playwright (17), PHPStan, CS fixer, lint, architecture check, docs drift and axe (now also /learn, rewards, TechKids, Q-Word, a lesson, /pricing, /techkids/courses and /cart).
- Before and after screenshots of the learner, parent, tutor, teacher, admin and game-manager dashboards.

**Outputs:** see the commits after `5313d1e`

---

#### PL-071 — Demo content for every role; mentoring for development; lessons start from the subject diary

**Prompt (verbatim):**

> Now ensure the demo pages and dashboards have some good content enough to show how most features work for the various users.
>
> Then for the mentoring of students ensure it covers topics on skill, talent, career choices, course or field selection and other developmental areas ( with strength discovery, planning the needed training, opportunities and so on.
>
> Now ensure the lessons start from subject diary

**Interpretation and assumptions**
- Demo content: every role's pages were scanned for empty states. Pages that were still placeholders (16 game-manager, sponsor and safeguarding pages) were built for real, and new labelled sample seeds fill the teacher, tutor, author, sponsor, moderation and AI-review pages. Queues that should be empty in a clean demo (disputes, identity checks, refunds) stay empty. All sample content is marked "(demo)" or "Sample", following the honesty policy.
- Mentoring: eight development areas (strengths and talent discovery, skills, career choices, course or field selection, study and learning, confidence and wellbeing, leadership, talent), each with four topics. Mentors choose the areas a programme covers. Strength discovery is a mentor-rated profile over eight domains (1–5) with evidence; "planning the training and opportunities" is a growth plan of dated steps (training, opportunity, activity, reading, milestone) with status. The mentor edits; the family and the learner read.
- Subject diary: "lessons start from the subject diary" = the subject page leads with a term-by-term weekly diary and each lesson is reached from it, with its diary position and previous/next links. Topics are split evenly over three terms unless the subject sets its own; each term ends with a revision week and a test week. Lessons are not forced into order: "This week" is the first lesson not yet read, any open week can be started, and "Locked" means the learner's plan does not include that topic yet (the existing plan gate). Weeks without written content show "Coming soon".

**Verification**
- Migrations 249 and 250 applied; a fresh database migrated and seeded cleanly.
- PHPUnit (985 tests, new diary, console and growth-plan tests), `auth-smoke.php` (new growth-plan checks), smoke test, link check, Playwright (17), PHPStan, CS fixer, lint, architecture check, docs drift and axe on all 24 new or rebuilt pages.

**Outputs:** see the commits after `456f403`

---

#### PL-070 — Testimonials in the database; Specialists = Ed-specialist hourly sessions; Q-Word; add to cart from every offer's page

**Prompt (verbatim):**

> keep the sample testimonials for now in a DB that can be updated later as DB will be used to manage testimonials
>
> The specialist in ednet is for Ed-specialist hourly session with kids to train mentor and help in any cognitive task and development in the kids for academic or skill or ability development
>
> Q-word is meant to be scrabble as a well known game
>
> Ensure  any course or resource or ednet offer can be added to the cart also from their respective pages in a premium professional way without distractionn

**Interpretation and assumptions**
- Testimonials: a new table `mkt_testimonials` (migration 248) holds the six samples, still marked `is_sample` and labelled "Sample" on /ednet. Staff manage them at `/admin/testimonials` (add, edit, archive, restore). A real testimonial (not a sample) can only be saved with the person's consent recorded (`consent_at`), following the honesty policy.
- Specialists: the EdNet "Specialists" tab (key `schools`) now means Ed-specialists who work one to one with a child by the hour — mentoring for academic, skill or ability development, including special educational needs and gifted learners. It lists the open specialist programmes (the existing mentoring offers, from Platinum or Gold educators) with hours a month (2–12) and 1 or 3 months, and "Add to cart". The school demo request moved to a pop-up from the Main EdTech hero.
- Q-Word: the word board game is now called **Q-Word** on the site, matching Q-Maths, Q-Code and Q-Lang. It is described as "the classic crossword-style tile word game". The name "Scrabble" is a registered trademark (Hasbro/Mattel), so it is not used in site copy; URLs and code names (`/play/wordduel`) stay the same.
- Add to cart: one shared "buy box" (`templates/partials/buy-box.php`) on a TechKids course page, a paid Resource Hub item, a signed-in EdNet course page and each specialist programme. It shows the price in the chosen currency, the term (3, 6 or 12 months with the saving) or hours and months, one "Add to cart" button and a trust line — no other links. It changes to "In your cart" once added. The /pricing pop-ups also add to the cart now instead of going straight to checkout. Children's sessions never see a buy box and the cart handler refuses them.
- The cart holds TechKids courses, a plan and up to 12 other items (EdNet courses, resources, specialist programmes) and checks out in one payment. EdNet courses go to the payer; resources can be for the payer or a child; a specialist programme needs one child.

**Verification**
- Full PHPUnit, smoke test, `auth-smoke.php` (new: testimonials flow; resource and EdNet course from their pages, one checkout, the cart emptied after paying, unknown offers refused), link check, Playwright, PHPStan, CS fixer, lint, architecture check, docs drift and axe; a browser run added a TechKids course, a resource, an 8-hour × 3-month specialist programme and an EdNet course and checked the checkout lines and total.
- Fixed on the way: the paid return page only emptied the cart when it held a TechKids course.

**Outputs:** see the commits after `4d0b0d7`

---

#### PL-069 — Were all changes pushed; CI alternatives; $ currency pop-up; bare currency menu on pricing; premium cart; EdNet and Resource Hub order pop-ups; TechKids track cards; EdNet testimonials; MindGames game cards

**Prompt (verbatim):**

> if the ci is failing due o github payment failure, were you able to push all latest changes to the repo and hope no change will be lost. then list the options that can be used if this github ci is to be abandoned
>
> Add the $ icon (to change the currencies - with horizontal pop up ) to the social media sidebar before the cart icon. also add the currency dropdown at the top of the price page without text around it. then ensure the cart page is clean and professional with premium design format for easy and friendly usage.
>
> ensure the price page has the modal form for the ednet and any resource offers ( ensure the pricing page is complete and also interactive and very easy to use for any level of user coming onto the platform.
>
> Use the course card format in the http://localhost:8080/techkids/courses for the couse cards in the http://localhost:8080/techkids also
>
> in the ednet page - replace "Request a school demo" with the testimonials of parent and students
>
> Also in the mindgames page - make the "What you get" section more premium and attractive ( for instant conversion to chess player, scrabble player or any of the other games in this section )

**Interpretation and assumptions**
- Pushes: the CI block stops jobs from running, not pushes. The local branch matched `origin/claude/pensive-mayer-a0ncva` (`fb6ecbb`) before this work, so nothing was lost. The options if GitHub Actions is dropped are listed in the reply (docs/prompt-feedback.md, reply 68).
- $ pop-up: a `$` button sits in the social bar between search and the cart. It opens a row of currency chips (₦ NGN, $ USD, € EUR, GH₵ GHS, R ZAR, KSh KES) to the side; the code of the chosen currency shows under the icon. It is hidden without JavaScript (prices stay in naira).
- "Currency dropdown at the top of the price page without text around it": only the select, with a label for screen readers and no note. The cart has the same bare menu.
- Cart: a header with an item count and the currency menu, three steps (cart → sign in → pay), item cards with thumbnails and remove buttons, plans as radio cards that update the cart on change, and a sticky summary with the total, checkout, trust notes and "continue free". An empty cart offers three next steps.
- "Modal form for EdNet and any resource offers": an add-ons section on /pricing with three cards. TechKids goes to the course fee table; EdNet courses and paid Resource Hub items open pop-up order forms (choose the item and 3, 6 or 12 months, see the price in the chosen currency, then go to checkout). A "Who is it for?" guide under the banner sends each kind of visitor to the right place.
- TechKids: the /techkids track cards now use the course-card format from /techkids/courses (photo, tier badges, summary, meta, fee). "Coming soon" shows only for tracks without courses.
- EdNet: the standalone "Request a school demo" section is replaced with parent and student testimonials. Before launch these are **labelled samples** (honesty policy: no invented testimonials presented as real); real words from pilot families replace them with permission. The school demo form is still reachable: the Specialists hero button opens it in a pop-up (and `/ednet#demo` opens it too).
- MindGames: "What you get" is now one premium card per game, each with an identity title ("Become a chess player", "Become a word master"…), what you get, the skills it builds and its own play button (Chess, Word Duel, IQ Ninja, League), then the Olympiad as the flagship card. "Scrabble" is a trademark, so the word board game is IQSkool's own **Word Duel**.

**Verification**
- Full PHPUnit, smoke test, `auth-smoke.php`, link check, Playwright, PHPStan, CS fixer, lint, architecture check, docs drift, and an axe check; screenshots of /pricing, /cart (full, empty, phone), /techkids, /ednet and /mindgames at desktop and phone width.
- New tests: social-bar currency chips before the cart; the bare currency menu above the pricing banner; the add-ons section and both order pop-ups; offer forms post to checkout with 3/6/12-month prices (discounted); the empty cart; track cards in the course-card format with fees; labelled sample testimonials and the demo pop-up; one MindGames card per game with its own play link and no trademarked name.

**Outputs:** see the commits after `fb6ecbb`

---

#### PL-068 — WhatsApp number; pricing page starts with the plans; why CI fails

**Prompt (verbatim):**

> Change WhatsApp too
>
> remove all the following text from the pricing page to reduce the space above the 2 cards
> (
> 	 Simple prices in naira
> 	One subscription for StudyMate and MindGames. Save 10% on 6 months and 20% on 12 months, with no automatic renewal.
>
> 	Show prices in
> 	 Approximate amounts at rates set on 14 Dec 2026. You always pay in naira (₦) through Paystack.
>  )
>
> Then ensure you find out the reason why the CI is failing as well as any other thing in the checks or push or any concern

**Interpretation and assumptions**
- WhatsApp: `SUPPORT_WHATSAPP` defaults to 2348030660006 (08030660006 in international form, as wa.me needs) in `config/app.php` and `.env.example`. A server whose `.env` sets its own value keeps it until that line is changed.
- Pricing: the visible heading, intro and currency menu above the two banner cards are removed. The page keeps one heading for screen readers (every page needs an `h1`), and the footer's currency menu still converts prices. The FAQ answer now points to that footer menu. The cart keeps its own currency menu.
- CI: every run since 14 Dec 2026 09:19 UTC (`da6b9e3` onward) ended in about 3 seconds with no steps run, each job annotated "The job was not started because recent account payments have failed or your spending limit needs to be increased". The last green run was `d281ba5`. The repository is private, so Actions minutes come from the account's monthly allowance; the runs from 1 to 14 December used about 1,370 job-minutes, and each push ran CI twice (push and pull_request events). The block is lifted in the GitHub account's Billing and plans settings, not in code. To halve the cost, `ci.yml` now runs on pull requests and pushes to `main` only, plus a manual "Run workflow" button.
- Other concern found: `scripts/auth-smoke.php` left 4 escrow holds on parent@demo per run; after about 28 local runs the seeded hold fell off `/parent/escrow` (latest 100) and one check failed. The script now removes earlier runs' holds before it starts (local stacks only). CI starts from an empty database, so CI was not affected.

**Verification**
- Full PHPUnit (952 tests), `auth-smoke.php` (all pass), smoke test (81 URLs), link check (185 URLs), Playwright (17 passed), PHPStan, CS fixer, lint, architecture check, docs drift, and an axe check of /pricing, /cart, /checkout and the footer.
- New tests: the pricing banner comes first with no intro or top currency menu; the contact page links WhatsApp to 2348030660006.

**Outputs:** see the commits after `745324d`

---

#### PL-067 — Architecture and live-development guide; launch on 1 January 2027; Choose a plan goes to the cart; footer links moved to the developer dashboard; new contact email and phone

**Prompt (verbatim):**

> now add the doc for the arch and the modular or microservice or what has been used for the frontend and backend - for the dev team effective mgt and upgrade purpose to keed this saas competitive and very active and user friendly (the best meand to work on the saas even in live mode )
>
> then change the launch date to Jan 1st 2027
>
> Choose a plan should also be added to the cart before checkout button then continue  to signin (or signup or dashboard - billing section or the next required page ) to make payment or continue for free.
>
> remove from the footer product section - - - - the Resource Hub, Service Status and what's new links into the dev dashboard
>
> change all email reference from - iqboom@bipnnov.com to info@iqskool.com and the phone no to 08030660006

**Interpretation and assumptions**
- Architecture doc: a new working guide, `docs/architecture-guide.md`, for the dev team (also listed at `/dev/guides`). It says plainly that IQSkool is a modular monolith (plain PHP 8.3, server-rendered pages, small vanilla JS modules, MariaDB), not microservices, with separate processes only for workers, realtime, the code runner and self-hosted AI; then module boundaries, how to add a module, migrations, how to work on the live SaaS (feature switches, content changed without deploys, canary deploys, rollback, hotfixes, freeze windows, monitoring), quality gates, team practice, the upgrade path and when to split out a service. ARCHITECTURE.md stays the deep reference.
- Launch date: general availability in Nigeria on 1 January 2027 everywhere it was stated (announcement bar, FAQ, help, dashboard, README and planning docs). Dates for modules that come later (mid- and late-2027) are unchanged. Migration 247 updates the announcement already stored in existing databases.
- "Choose a plan … added to the cart": the plan card button now puts Pro, Elite, Genius, Family or Family Plus in the cart and opens `/cart`; checkout asks for sign-in or sign-up and comes back to checkout to pay. "Continue for free" is offered on the cart and when a payer has no children yet. School plans stay quote-only.
- Footer: Resource Hub, Service status and What's new removed from the footer's Product list and added to the developer dashboard Tools menu (Resource Hub stays in the main navigation).
- Contact: every support email reference is info@iqskool.com and the phone number 08030660006 (dialled as +234 803 066 0006). The WhatsApp number was not mentioned and is unchanged.

**Verification**
- Migration 247 applied on MariaDB 11.8; unit tests for Family plans in the cart, a pricing test for the plan card cart form, footer and dev-menu tests, and new `scripts/auth-smoke.php` checks (Choose this plan → cart → checkout sends a signed-out visitor to sign in → back on checkout after sign-in).
- The new smoke check found that signing in started an empty session, losing the cart and the return path; `auth_login_user()` now keeps those two session keys (the session ID is still regenerated).
- Full PHPUnit (951 tests), `auth-smoke.php` (all pass), smoke test (81 URLs), link check (185 URLs), PHPStan, CS fixer, architecture check, docs drift, Playwright (17 passed) and an axe check of /pricing, /cart, /checkout and the footer.

**Outputs:** see the commits after `ccf30cd`

---

#### PL-066 — Announcement bar managed in the database; exchange rates reviewed and the currency menu applied site-wide; StudyMate photos; tutoring prices on /pricing; cart icon; home tracks removed; EdNet heroes on the page

**Prompt (verbatim, with two attached images: a classroom with tablets and a microscope, and a family studying at home):**

> Also ensure the top announcement bar can be managed in the db to  keep track of expired announcements or multiple announcement rollout when needed.
>
> Review the currency exchange rates before launch and ensure any currency selected is updated on every part of the price page or index or any other part of the saas.
>
> Use the pictures provided for the studymate sections as appropriate
>
> ensure the etutor and special kid training also has pricing section in a minimal way on the pricing page - then make the cart icon visible on the social media sidebar as the last icon after the search
>
> can you remove the "TechKids courses - Popular TechKids skill tracks" section from the index page
>
> bring all the tab hero sections onto the ednet main page and just keep the "whet you get" in the tab section

**Interpretation and assumptions**
- Announcements: a table (`ntf_announcements`, migration 246) and an admin page. "Keep track of expired" = rows are never deleted; their state (live, scheduled, expired, archived) comes from the dates. "Multiple rollout" = several live at once, shown by priority and rotated, each with its own start and end.
- Currency: rates reviewed against the CBN official close of 14 Dec 2026 and published cross rates (sources: techeconomy.ng and withinnigeria.com daily rate reports, nairametrics.com, koboterminal.com, nairatoday.com, wise.com and fx-rate.net for GHS, fx.sobeinvest.com for the CBK shilling rate). "Every part of the SaaS" = every customer-facing price, including fixed copy in FAQ answers and help articles; records (receipts, invoices, escrow, payouts, finance and admin pages) stay in naira, and checkout shows naira with the approximate amount beside it.
- Photos: the classroom picture is the StudyMate page hero; the home-study picture is the home StudyMate spotlight and the "inside StudyMate" photo. Both are IQSkool's own images, committed (not fetched).
- "eTutor and special kid training" pricing: four compact cards with "from" prices from the price tables — Get a Tutor per hour, eTutor group and private classes per month, special-learner training (special-needs class per month, mentoring per hour by Platinum and Gold tutors).
- EdNet: the four heroes now sit one after another on the page, each linking to its tab; the tabs hold only "What you get"; the school demo form moved after the tabs so the Specialists hero's button still reaches it.

**Verification**
- Migration 246 applied on MariaDB 11.8; `scripts/auth-smoke.php` passes, including new checks (several live announcements in priority order, a bad link refused, a scheduled one waits, ended ones listed as expired).
- PHPUnit (new: AnnouncementFunctionsTest, Admin_AnnouncementsPageTest, money helper tests, pricing tutoring section, EdNet layout, StudyMate photos, cart icon), smoke test, link check, PHPStan, CS fixer, architecture check, accessibility check, and Chromium screenshots of the bar, pricing in US dollars, the social bar with a cart badge, StudyMate and EdNet.
- `php scripts/currency-check.php` reports the rates as current.

**Outputs:** see the commits after `ed9a734`

---

#### PL-065 — TechKids confirmed as a premium add-on, bought with or without a plan

**Prompt (verbatim):**

> Keep TechKids add-on or stand alone

**Interpretation:** this answers the question from PL-064. TechKids stays outside the plans. Each course is bought once per learner and kept. It can be added on top of a StudyMate + MindGames plan, or bought on its own with no plan. Module 1 of every course stays free. The site already worked this way: the pricing banner says "on top of a plan, or on their own", the fee table says "with or without a plan", and the cart offers "No plan, just the courses". auth-smoke already pays for a courses-only cart. So no code changed. The decision is recorded as D-23 in CLIENT_REQUIREMENTS.md §19 and in billing.md §1a.

**What changed:** docs only (CLIENT_REQUIREMENTS.md, billing.md, this log, the PR description).

---

#### PL-064 — Install and schema SQL checked on three database engines; swapped home pictures; Specialists and eTutors; pricing banner, course Select buttons with a cart, market-based TechKids fees and a currency menu

**Prompt (verbatim):**

> ensure the install and schema sql file are up to date and the composer migrate work without error for local or vps setup without errors
>
> switch the picure in studymate and techkids on the index page
>
> In ednet. change schol to SPecialist and Teachers to eTurors
>
> In the pricing page - add the top clear attractive cature that subscription is for Studymate and mindgames while techkids, resources and edtech are premium addon (pay for any extra service). Then add the "select" button to each row in the  course price section for the cart to be used to finalize the subscription. then ensure the fee for each course is meaning full according to the average fee on other platforms. then add the currency dropdown for dollar, euro, Gh, SA and kenya
>
> Then add a new suitable image to the Studymate
>
> Add a clear hr and tab header container bg to ensure visibility of the header

**Interpretation and assumptions:**
- **SQL and migrate:** checked rather than assumed, on MariaDB 10.4 (XAMPP), MariaDB 11.8 and MySQL 8.4 (typical VPS). Each engine ran: a fresh `migrate` twice (the second run applies nothing), `migrate --check`, `seed --demo`, then `install.sql` imported into an empty database, the reference seeds loaded, and `migrate` (0 applied, `--check` ok). Both routes ended with the same 219 tables. Also checked: upgrading a 10.4 database with demo data from migration 240 to 244; every table has a primary key, and a fresh migrate works on MySQL 8.4 with `sql_require_primary_key=ON` (common on managed hosts); no migration needs extra privileges (no DEFINER, triggers or events). The committed `install.sql`, `upgrade.sql` and `schema.sql` matched freshly generated ones. This prompt adds migration 245, and all three files were regenerated with it.
- **Home pictures:** the StudyMate and TechKids pictures on the home page are swapped. TechKids now uses the illustrated child at a laptop, and StudyMate uses a new Unsplash photo of a "Love to learn" sign. The alt text was swapped to match.
- **New StudyMate image:** a photo (apple, books and ABC blocks; Unsplash) now sits beside the "how it works" steps on `/studymate`, with a local illustration as a fallback.
- **EdNet names:** the tab labels are now **Specialists** (was Schools) and **eTutors** (was Teachers), plural like the Parents tab. Their leads are adjusted to match. Old links (`?tab=schools`, `?tab=teachers`) keep working, and `?tab=specialists` / `?tab=etutors` work as aliases.
- **Tab headers:** every tab bar (EdNet, pricing group tabs, MindGames leaderboards, Q-fit media) has a tinted container background, a border and a shadow, plus a 2px rule (`<hr class="tabs-rule">`) under it. Works in light and dark themes.
- **Pricing banner:** at the top of `/pricing`, two cards joined by a "+": **Subscription — StudyMate + MindGames** and **Premium add-ons — TechKids, Resource Hub, EdTech (pay only for what you add)**.
- **This makes TechKids a true add-on:** plans no longer open TechKids courses by tier. Module 1 of every course is free; the rest opens when that course is bought for the learner. A bought course has no end date. Plan features and FAQs were reworded to match. *This changes access for anyone who expected a plan to include TechKids; before launch there are no real subscribers.*
- **Select buttons and cart:** each row in the course fee table has a **Select** button, which changes to **Selected** to remove the course. A cart bar shows the count and total. The new `/cart` lists the courses and can add one Pro, Elite or Genius plan to "finalise the subscription". **Continue to checkout** uses the existing Paystack checkout (`type=cart`) for one learner. Totals always come from the price book on the server.
- **Course fees:** new formula, weekly rate × course weeks, rounded to the nearest ₦5,000: Pro ₦3,000, Elite ₦3,500, Genius ₦4,500 a week. Examples: Scratch 8 weeks ₦25,000, Python 12 weeks ₦35,000, Java 14 weeks ₦50,000, AI Engineering 16 weeks ₦70,000. The benchmarks were Nigerian kids' coding classes, about ₦25,000–₦60,000 a term (9jacodekids ₦50,000 for 9 weeks; Kidz Tech ₦40,000 group terms; earlySTEMer ₦45,000 per 10 classes; Sabi Coders ₦25,000–₦60,000; CodeEarly ₦25,000 camp), and global platforms at $6–$29 a month (CodeMonkey, Tynker, CodaKid). The amounts are seeded in the price book and can be changed in the admin price book.
- **Currency menu:** "Show prices in" offers ₦ (default), US$, €, GH₵ (Ghana), R (South Africa) and KSh (Kenya) on `/pricing` and `/cart`. Converted amounts start with "≈" and the note gives the date of the rates. Rates are set by hand in `config/currency.php` (overridable from `.env`). **Payment is always in naira**: this is a display aid, not multi-currency billing (D-02 stays open).

**What changed:**
- New: migration 245 (invoice lines may be `techkids`), `includes/cart_functions.php`, `public/cart.php`, `public/handlers/cart.php`, `config/currency.php`, `public/assets/js/currency.js`, `templates/partials/currency-picker.php`, demo seed `techkids_addons.sql` (the demo learner owns Scratch, Python and Web Design), StudyMate inside photo, CartPageTest and CartFunctionsTest.
- Changed: pricing page and copy, price cards (amounts carry `data-money`), checkout (cart type, learner picker, edit cart), checkout return (empties the cart), billing (quote, fulfilment, item titles, add-ons on the billing page), TechKids access (`techkids_owned()`), learner TechKids pages (price panel, add to cart for adults, "ask a parent" for children), fee generator and seed, home and page photo config, EdNet labels, tab bar CSS, auth-smoke (cart journey), a11y and smoke URL lists, billing.md, DATABASE.md, changelog, file plan, generated docs.

**Found and fixed while checking:** a signed-out visitor's **Select** was refused (419), because `/pricing` didn't start a session before printing the form. `/pricing` and `/cart` now start it first, like the contact page, and auth-smoke and CartPageTest cover this case. Also fixed: the plan choices in the cart showed each price in a box, and one add-on link pointed to `/resources` instead of `/resource-hub`.

**Verification:** the database checks above (three engines). PHPUnit 932 OK (33 incomplete placeholders). `auth-smoke.php` passes all 658 checks, including a signed-out Select and the new cart journey: Select on `/pricing`, the course in `/cart`, an off-site return refused, the checkout fee, a mock Paystack payment, Ada keeps Java, and the cart is emptied. Also: module 2 locked without the add-on, the owned add-on opens every module, and an Elite plan alone does not. Smoke 81 URLs, link check (fixed one `/resources` link to `/resource-hub`), Playwright 17 passed, accessibility check, architecture, docs drift 7/7, lint, PHP-CS-Fixer and PHPStan clean. Screenshots of pricing, cart, home, StudyMate and EdNet in light and dark themes.

---

#### PL-063 — Get a Tutor hourly rates confirmed; clear fix for the XAMPP "Tablespace is missing" migrate error

**Prompt (verbatim):**

> Confirm the hourly rates as proposed
>
> correct the composer migrate  error
> C:\xampp_2a\htdocs\w\2_26_q\2b_iq>composer migrate
> {"ts":"2026-12-14T12:42:58+00:00","level":"error","msg":"uncaught_exception","request_id":"950ccad5ef870a20","type":"PDOException","message":"SQLSTATE[HY000]: General error: 1030 Got error 194 \"Tablespace is missing for a table\" from storage engine InnoDB","file":"\\includes\\db_functions.php","line":67}
> PDOException: SQLSTATE[HY000]: General error: 1030 Got error 194 "Tablespace is missing for a table" from storage engine InnoDB in C:\xampp_2a\htdocs\w\2_26_q\2b_iq\includes\db_functions.php:67
> (stack trace: db_all('SELECT version,...') called from scripts/db-migrate.php line 78; "Script @php scripts/db-migrate.php handling the migrate event returned with error code 1")

**Interpretation and assumptions:**
- **Rates:** the PL-062 hourly rates are now final. The amounts don't change (Elementary ₦2,500, Junior High ₦3,000, Senior High ₦3,500, A'Level ₦5,000 online; +₦500 Maths and Commercial, +₦1,000 Sciences; +₦1,500 an hour for home visits). Only the "proposed" wording goes: the seed comment, the code comment, DATABASE.md and the note under the rate table on `/get-a-tutor`. The note now says prices are per hour in naira and that payment comes only after the tutor and times are confirmed. Migration 243's comment still says "proposed" because an applied migration is never edited.
- **Migrate error:** this is not a bug in the migrations. Error 1030 / engine error 194 means MariaDB still lists a table (here `sys_migrations`, the first table `migrate` reads) but its InnoDB data file (`.ibd`) is gone. That happens when XAMPP's `mysql\data` folder is copied, restored or MySQL stops mid-write. Code can't bring back the missing file, so the fix for a local database is to rebuild it:
  - New `composer db:reset -- --yes` (`scripts/db-reset.php`) drops the database and creates it empty, then `composer migrate` and `composer seed-demo` rebuild everything. It connects without choosing the database, so a damaged one can still be dropped. It is refused unless `APP_ENV` is `local` or `testing`, and does nothing without `--yes`. If MariaDB can't drop the database, it prints the manual fix (stop MySQL, delete only `xampp\mysql\data\<DB_NAME>`, start MySQL).
  - `composer migrate` now catches this error and prints what it means and the commands to run, instead of a stack trace.

**What changed:**
- New: `scripts/db-reset.php` and the `db:reset` Composer script.
- Changed: `scripts/db-migrate.php` (friendly handler), `scripts/sql_functions.php` (`sql_is_missing_tablespace`, `sql_missing_tablespace_help`), `docs/local-setup.md` (§5c command, §6 troubleshooting row), the rate wording (seed comment, `includes/tutor_booking_functions.php`, `lang/en/marketing.php` `tutor.rates_note`, `public/get-a-tutor.php`, GetATutorPageTest, DATABASE.md), the file plan and the scaffold entry.

**Verification:** reproduced the exact error on a throwaway MariaDB database by deleting `sys_migrations.ibd` and restarting the server: `migrate` printed the new help and exited 1. `db:reset --yes`, then `migrate` (244 applied) and `seed-demo` rebuilt it; without `--yes` and with `APP_ENV=production` it refused; the throwaway database was then dropped. PHPUnit 922 OK (33 incomplete placeholders); smoke 81 URLs; architecture check, docs drift 7/7, lint, PHP-CS-Fixer and PHPStan clean.

#### PL-062 — One EdNet page with role tabs, Q-fit media and Event Hub with club registration, search moved to the social bar, and a Get a Tutor page with per-hour bookings in the database

**Prompt (verbatim):**

> In the ednet page - can you merge  the tabs to make it easier use ednet page retain all hero sections and what you get for the tabs in the new single ednet page in a professional premium and attractive way.
>
> In q-fit page, can you remove "What every Q-fit member gets" section
> and then in an interactive premium format - add the media section (col-6) and then Event Hub: col-6 also(upcoming and Archive links. Ensure the media is for facebook pictures and youtube videos as well as library of sample picture from past events (local on site) ---- then add more button to media to open the qfit media page. Also add a qfit registration page - for 2 physical locations Akobo-ng or UI-ng (separate from the Signup Page )
>
> Remove the Search Icon from the nav bar and add at as the last icon in the social media floating side bar. then bring ednet link before pricing link in the nav
>
> Get a Tutor page (link in footer already) - Now create the page to get a tutor for any student category with special classes sction in English, Yoruba, Mathematics, Science subjects or Commercial Subjects (with per hour billing ) - so add the booking to the db also

**Interpretation and assumptions:**
- **EdNet:** `/ednet` is now one page. It has a single page heading, then four premium tabs: Main EdTech, Parents, Schools and Teachers. Each tab keeps its own hero (title, lead, call to action, photo with sample app cards) and its "What you get". The tabs are radio buttons, so they work without JavaScript, and `?tab=` opens a given tab. The Schools tab also holds the school demo request form (`#demo`). After the tabs come how EdNet works, outcomes, plans and FAQ links for every role.
  - `/parents`, `/schools` and `/teachers` now redirect to their tab, so old links still work. The footer, the home audience cards, the price card's school button and the demo handler point to the tabs.
  - Only the hero and "What you get" were asked to be kept. The other old audience sections (problems, engagement loop, plan cards, journey, steps) are no longer shown; their copy is still in the language file.
- **Q-fit Academy:**
  - "What every Q-fit member gets" is removed, along with its copy.
  - A new two-column section (6 + 6 on wide screens):
    - **Media card:** Photos, Facebook and YouTube tabs and a "More photos and videos" button to the new `/q-fit-academy/media` page.
    - **Event Hub:** the next three events, "All upcoming events" and "Past events archive" (`/q-fit-academy/events`, `?view=archive`).
  - **Photos:** 9 self-hosted images in `public/assets/img/qfit/`: two crops of IQSkool's own Q-fit artwork, five Unsplash photos saved locally, and two existing page photos. There are no real past-event photos yet, so the library is clearly labelled **"Sample photos — real club photos will replace these"**.
  - The media page has filter chips (All, Chess, Taekwondo, Awards, Club life). Clicking a photo opens a viewer with previous and next.
  - **Facebook and YouTube:** IQSkool's Q-fit pages don't exist yet, so these are settings in `config/qfit.php`: `QFIT_FACEBOOK_URL` (falls back to `SOCIAL_FACEBOOK`), `facebook_albums`, `QFIT_YOUTUBE_URL` and `QFIT_YOUTUBE_VIDEOS` (video IDs). Videos open on YouTube from a thumbnail instead of an embedded player, so the strict security policy stays unchanged and no Google cookies are set until someone chooses to watch.
  - **Events:** these live in a new `qf_events` table. With no real events, the hub says so. The demo seed adds three upcoming and two past events titled "(demo)".
  - **Registration:** `/q-fit-academy/register` is separate from IQSkool sign-up. It covers the two locations, Akobo and the University of Ibadan (UI), and three tracks: chess, taekwondo or both. It asks for the child's name, date of birth (ages 5–17) and experience, the guardian's contact details and preferred days, and consent. Each registration is stored in `qf_registrations` with a QF- reference shown on screen, and no payment is taken.
  - Street addresses are not published; the area only says "Akobo, Ibadan" and "UI campus, Ibadan".
  - The page's main buttons now go to registration, and there is a "Two club locations in Ibadan" section with one button for each location.
- **Nav:** the search icon is gone from the header bar and is now the last icon in the floating social bar. That bar is hidden on phones, so the phone menu keeps a "Search" text link. EdNet now comes before Pricing.
- **Get a Tutor (`/get-a-tutor`):**
  - Linked from the footer; the link is renamed "Get a Tutor" and no longer goes to the contact form.
  - The page covers the four student categories (Elementary, Junior High, Senior High, A'Level), the special classes section (English, Yoruba, Mathematics, Science subjects, Commercial subjects), an hourly rate table, how booking works, and a booking form with a live estimate.
  - Bookings are stored in `en_class_bookings`. The hourly rate comes from the new `en_class_rates` table, and the total (rate × hours a week × weeks) is worked out on the server. A TB- reference is shown.
  - **The hourly rates are proposed and need your confirmation:**
    - Online base rates: Elementary ₦2,500, Junior High ₦3,000, Senior High ₦3,500, A'Level ₦5,000.
    - Subject extras: +₦500 for Maths and Commercial subjects, +₦1,000 for Sciences.
    - Home visits: +₦1,500 an hour.
    - Commercial subjects start at Junior High.
  - No payment is taken yet. Staff screens for handling Q-fit registrations and tutor bookings are not built yet; the rows are in the database.

**What changed:**
- New:
  - Migrations 241–244 (`qf_events`, `qf_registrations`, `en_class_rates`, `en_class_bookings`; new `qf_` prefix registered).
  - Seeds: `database/seeds/reference/class_rates.sql` and `database/seeds/demo/qfit_events.sql`.
  - `config/qfit.php`, `includes/qfit_functions.php` and `includes/tutor_booking_functions.php`.
  - Pages: `public/q-fit-academy/{media,events,register}.php` and `public/get-a-tutor.php`.
  - Handlers: `qfit-register` and `tutor-booking`.
  - Templates: `templates/partials/{ednet-hub,qfit-media,qfit-events}.php`.
  - Scripts: `public/assets/js/{qfit-media,tutor-booking}.js`.
  - Images: 9 Q-fit sample photos.
- Changed:
  - `public/ednet.php`; `public/{parents,schools,teachers}.php` (now redirects).
  - `public/q-fit-academy.php` moved to `public/q-fit-academy/index.php`.
  - Nav links, social bar, footer, header docblock, module landing, price card, school demo handler and site URL list.
  - Copy: marketing (ednet.hub, qfit media/events/register/locations, tutor) and common.
  - Marketing CSS, `.env.example`, the accessibility page list, the smoke test, the architecture prefix list, DATABASE.md (§3, §5.11, new §5.16, §13), and the scaffold plan entry.
- Removed: `templates/partials/audience.php` and `templates/partials/ednet-tabs.php`.
- Tests:
  - EdnetPageTest is rewritten: one heading, every hero and "What you get", the tabs, `?tab=`, the demo form and the redirects.
  - Parents/Schools/TeachersPageTest now check the redirects.
  - New: QFitAcademy_Media/Events/RegisterPageTest and GetATutorPageTest. They cover validation, server pricing, and the stored registration and booking.
  - QFitAcademyPageTest checks the media card, Event Hub and locations.
  - HomePageTest checks the nav order, search in the social bar and the Get a Tutor footer link.
  - FaqPageTest is updated.

**Verification:** PHPUnit 922 tests OK (33 incomplete placeholders); Playwright 17/17; smoke 81 URLs; auth smoke passed; link check 184 URLs (119 pages) all working; accessibility 645 page views: 642 passed and 3 failed on the new media page (the Facebook button blue was 4.2:1), the blue was darkened and an axe re-run of the Q-fit, media and Get a Tutor pages (light, dark, desktop and phone) passed; both new forms submitted through a real browser and stored (QF- and TB- references; the live estimate matched the server total); architecture check, docs drift 7/7, lint, PHP-CS-Fixer and PHPStan clean; ideal file set 1856 planned, 0 unplanned; migrations 241–244 applied and seeds loaded.

---

#### PL-061 — TechKids course fees from the database, a course fee table on pricing, StudyMate class categories, and MindGames renames, an Olympiad flagship card and tabbed top-10 leaderboards

**Prompt (verbatim):**

> Remove the "The course library" section from the Techkids page. Then each course has a separate cost so remove
> (Included in
> Pro (₦4,500), Elite (₦6,500) and Genius (₦9,000) tracks; taster lessons free) - - - Then add the Course fee table in the pricing page aftre the plan section
>
> Remove the "Find the right courses" section from the index page
>
> In the studymate page - - - Replace "What you get" section with the Class Categories to Studymate Page (Elementray, Junior High School, Senior High School and A'Level )
>
> In mindgames page,  change "Word Grid" to "Scrabble Go" then "The Weekly Cup and leagues"  to "Weekly Challenge" then "Word-tile game" to "Monthly League" - then make "The IQSkool Olympiad" a special card that is unique among others.
>
> In mindgames - remove "What each game builds" section and then ensure the leadboard shows top 10 players for the weekly challenge, monthly league and Olympiad in a professional premium way (use tabs )
>
> Ensure the Techkids courses have their pricies according to the db content

**Interpretation and assumptions:**
- The database had no TechKids course prices, so each of the 23 courses now has its own product in the price book: `cat_products` kind `course_addon`, code `techkids.<slug>`, with a one-off NG price per learner in `cat_prices`. The seed is `database/seeds/reference/tk_courses_fees.sql` (from `scripts/dev/generators/gen_tk_course_fees.py`). Every page reads the fee from the database (`techkids_courses()` / `techkids_course()` return `fee_minor`); nothing hard-codes a fee.
- The amounts are **proposed** and need the business to confirm: the level's monthly price × the course length in months (weeks ÷ 4, rounded up). Pro courses are ₦9,000 or ₦13,500, Elite ₦19,500 or ₦26,000, Genius ₦27,000 or ₦36,000. To change one, set it in the generator's `FEES_OVERRIDE` (or edit the price row) and re-seed.
- TechKids page: the "course library" section (`#courses`) is gone, and so is the "Included in Pro (₦4,500)…; taster lessons free" line. In its place is a short "Course fees" note linking to `/pricing#course-fees`. The library page `/techkids/courses` stays, and its cards now show each fee. The course page shows the fee instead of the plan's monthly price, and "Plan" became "Level".
- Pricing: a "TechKids course fees" table (course, level, ages, length, fee) comes straight after the plans. Plan cards now say "Pro-level TechKids courses (course fee per course)", and the FAQ says courses are extra. Module 1 of every course is still free to try.
- Home: "Find the right courses" (the course finder) is removed. Course tiles show each course's fee, and the "View all courses" and "See the course library" links go to `/techkids/courses`.
- StudyMate: "What you get" is replaced by **Class categories**: Elementary, Junior High School, Senior High School and A'Level, each a card with its level number, classes, ages, subjects from the database and a link to its level page (`#levels`, which the home page links to). The old "Four levels" section merged into it. The level names inside the app (`cur_levels`) are unchanged.
- MindGames: "The Weekly Cup and leagues" became **Weekly Challenge** and "Word-tile game" became **Monthly League**. "Weekly Cup" is renamed to "Weekly Challenge" in the app copy too, for consistency. "What each game builds" is removed.
- **"Word Grid" was not renamed to "Scrabble Go".** SCRABBLE is a registered trademark, and SCRABBLE GO is an existing commercial game, so naming IQSkool's own word game after it would copy another product's name and could cause a trademark problem. Word Grid keeps its name until the business picks a different one.
- The IQSkool Olympiad is a special flagship card: a deep purple card with a gold border, a "Flagship competition" badge, a trophy, four highlights and a "See the Olympiad" button. It is two columns wide and the other games fill three even rows.
- Leaderboards: a premium tabbed board (Weekly Challenge, Monthly League, Olympiad) shows the top 10 from real data. Weekly is the latest closed week in `mg_cup_results`. Monthly adds up Weekly Challenge points over the month of that week. Olympiad is the latest contest with final results. Boards show first names only and never ages 5–7. The tabs are radio buttons, so they work without JavaScript. An empty board says so; no sample players are invented.
- Not changed: the learner app still unlocks TechKids modules by plan tier. Charging per course at checkout (buying a `techkids.<slug>` product and unlocking that course) is a separate change for the business to confirm.

**What changed:**
- New: `database/seeds/reference/tk_courses_fees.sql`, `scripts/dev/generators/gen_tk_course_fees.py`, `templates/partials/class-categories.php`, `templates/partials/mindgames-boards.php`; `TECHKIDS_FEE_SQL` and `techkids_fee_label()` in `includes/techkids_functions.php`; `mg_public_boards()` and `mg_board_rows()` in `includes/mindgames_functions.php`.
- Changed:
  - Pages: the TechKids landing and course pages, the course card, pricing (fee table), the home page (finder removed, fees on tiles), StudyMate, MindGames and the products page (fees for TechKids).
  - Templates: `module-landing` (`$replaceFeatures`, and the plans line is optional), the feature grid (flagship card) and the audience template (link copy).
  - Copy: marketing, common, mindgames and play.
  - Other: the 23 course READMEs (fee line), marketing CSS and `scripts/auth-smoke.php` (Weekly Challenge).
- Tests:
  - New cases in Techkids_IndexPageTest (no library section, no plans line, fees from the price book on cards and the course page), PricingPageTest (fee table after the plans, one row per course, the database fee), Studymate_IndexPageTest (class categories replace "What you get") and MindgamesPageTest (renames, flagship card, tabs, top 10 capped, no ages 5–7, empty boards say so).
  - HomePageTest (no finder, fees on tiles) and ProductsPageTest updated.

**Verification:** PHPUnit 908 tests OK (33 incomplete placeholders); Playwright 17/17; smoke 80 URLs; auth smoke passed; link check 158 URLs (104 pages) all working; accessibility passed (621 page views, axe 4.10.2); architecture, docs-drift (7/7 with the database), lint, php-cs-fixer and PHPStan clean; ideal file set 0 unplanned. Screenshots checked at 1440px, in dark mode and on an iPhone 13 (no sideways scroll). CI on GitHub is still blocked by the account billing problem (jobs not started).

---

#### PL-060 — Learner photo on TechKids and StudyMate, a fuller TechKids page, narrower layout, Start Free and onboarding, one-row pricing with group tabs, EdNet tabs, and a developer dashboard

**Prompt (verbatim):**

> Use this image  in the right place for tech kids  and also change the image in the studymate section on the index page
>
> make the techkids page also attractive like the other pages that you have upgraded
>
> Also give a nice background to the home Icon in the nav bar
>
> Now shrink the whole sass app for all pages to have space on both sides of all pages
>
> In nav change "Join the Pilot" to "Start Free" - then add an onboarding page for Free Users with limited offer. Then remove free from the pricing page - bring the family plan up after the genuis plan. Then make as internam mini tabs in Family plan to switch between the family plus, Teacher Pro and  Schools,
>
> in the Ednet - - - Instead of dropdown - can you make it tabs for the (parents, schools, Teachers and Main Edtech )
>
> Also in the for developer login - - - put the developer user guide pages and all other things in the developer dashboard

*(with an attached image: a young learner in yellow headphones working at a laptop)*

**Interpretation and assumptions:**
- The image is IQSkool's own. It became the TechKids page hero photo and replaced the "Love to learn" sign in the home page's StudyMate section. It is committed (cropped to 900×650), so `studymate` was removed from `config/home_photos.php`.
- "Attractive like the other pages": TechKids got the same treatment as StudyMate and the rest: a split photo hero with labelled sample app cards, "Why young makers keep coming back" and a first-term journey.
- "Shrink … space on both sides": the page container is now 1100px (was 1160px) with a side gutter that grows with the screen (16px on phones up to 72px). Dashboards are capped at 1180px with wider side padding.
- "Start Free": the header button always says "Start Free" and opens the new `/start` page (it used to say "Join the pilot" while sign-up is closed). `/start` sends people to sign-up when registration is open, otherwise to the pilot waitlist.
- The limited offer (50% off the first 3 months for founding families who upgrade within 30 days of launch) is placeholder wording for the business to confirm. It lives in `lang/en/marketing.php` (`start.offer`) and says terms are confirmed at launch.
- Pricing: Free is gone from the page (it stays in the price book; free users start at `/start`). Pro, Elite, Genius and a group card sit in one row. The group card's mini tabs (Family, Family Plus, Teacher Pro, School) are radio buttons that CSS switches, so they work without JavaScript.
- EdNet: the header drop-down is now a plain "EdNet" link. Main EdTech (`/ednet`), Parents, Schools and Teachers share a tab bar at the top of each page.
- Developer: `/dev` is now a developer dashboard with its own sidebar: Overview, Demo sign-in, Environment and commands, 14 user guides from `docs/` (rendered in place by a small, escaping Markdown renderer), API reference, component gallery and status. The key gate and production 404 are unchanged.

**What changed:**
- New: `public/start.php`, `templates/partials/ednet-tabs.php`, `templates/dev-layout.php`, `public/dev/guides.php`, `public/dev/environment.php`; `dev_page()`, `dev_guides()` and `md_html()` in `includes/view_functions.php`.
- Changed: header and nav links, pricing page, module landing and audience templates (EdNet tabs), `/dev` and `/dev/login` (dashboard layout), TechKids copy (`techkids.engage`), tokens, base, marketing and dashboard CSS, and the home and TechKids photos.
- Tests: new `StartPageTest` and `MarkdownGuideTest`; new cases in PricingPageTest (one row, no Free, tabs), Techkids_IndexPageTest (photo hero, loop, journey) and EdnetPageTest (tabs on all four pages); HomePageTest and the dev page tests updated.

**Verification:** PHPUnit 903 tests OK (33 incomplete placeholders); Playwright 17/17; smoke 80 URLs; auth smoke passed; link check 158 URLs (104 pages) all working; accessibility passed (621 page views, axe 4.10.2); architecture, docs-drift (7/7 with the database), lint, php-cs-fixer and PHPStan clean; ideal file set 0 unplanned. Screenshots checked at 1440px, in dark mode and on an iPhone 13 (no sideways scroll; the EdNet tabs wrap into a 2×2 grid on phones).

---

#### PL-059 — Q-fit photo from the client, corrected taekwondo belts, and a Resource Hub that ends with sample resources

**Prompt (verbatim):**

> billing is fixed now, re-run the CI. then
>
> Also use the following image in the Qfit page
>
> remove everything in the resources page after "A library that grows with your child"
>
> then add the sample resources available ( eBooks, eWorkbooks, ed-tools from iqskool and also from affiliate marketing links, and software available
>
> Correct the Taekwondo track in the Qfit page
> 	White - Bowing, stances, basic blocks and the front kick.
> 	Yellow I & II Punches, turning kicks and the first pattern (poomsae).
> 	Blue I & II Combinations, balance and flexibility.
> 	Brown I & II Spinning techniques and controlled sparring in full protective gear.
> 	Red I & II Advanced patterns, self-defence and helping teach beginners.
> 	Black (1+) The hero level: years of steady training, earned at a formal grading.

*(with an attached image: two polaroid photos, a wooden chess game and young taekwondo students sparring)*

**Interpretation and assumptions:**
- CI: both workflow runs on `ce060ba` were re-run through the REST API.
- The attached image is IQSkool's own. The whole collage became the Q-fit hero photo (it shows both tracks). The taekwondo snapshot cropped from it replaced the adult martial-artist stock photo on the taekwondo track card. Both are committed files, not fetched, so they were removed from `config/page_photos.php`.
- "Everything after" the loop means the catalogue, first-term journey, how it works, FAQ link and closing call to action. The hero, "What you get" and the loop stay. The sample resources section is now the last thing on the page and carries its own waitlist button.
- The samples are written copy, not database items. They are labelled "Sample titles". Partner picks are generic (no brand names, since no partnerships exist yet) and show no shop link: affiliate links stay on item pages for signed-in adults only, so children never see them.
- Belt colours follow the new list: White, Yellow, Blue, Brown, Red, Black. Green was removed and brown added.

**What changed:**
- `public/resource-hub/index.php` renders `sections/module-landing` with the new `endAfterExtra` option and the new `templates/partials/resource-samples.php` (four groups with jump chips: eBooks, eWorkbooks, ed-tools, software; IQSkool and partner cards; the affiliate disclosure).
- `lang/en/marketing.php`: `resources.samples` added; taekwondo belts and photo alt text updated.
- `page_photo()` now reads a committed photo's real width and height, so the 16:9 hero collage is not cropped like the 9:6.5 photos.
- CSS: sample cards, `.belt--brown`, and a 16:9 Q-fit hero photo.
- Tests: `ResourceHub_IndexPageTest` rewritten (samples after the loop, both sources, nothing after the samples, no outbound shop links); `QFitAcademyPageTest` checks the new belt names and colours and the hero's real size; `FaqPageTest` no longer expects a Resource Hub FAQ link.

**Verification:** PHPUnit 897 tests OK (33 incomplete placeholders); Playwright 17/17; smoke 79 URLs; auth smoke passed; link check 156 URLs (103 pages) all working; accessibility passed (621 page views, axe 4.10.2); architecture, docs-drift (7/7 with the database), lint, php-cs-fixer and PHPStan clean; ideal file set 0 unplanned. Screenshots checked at 1440px and on a 390px phone (no sideways scroll). CI re-run on `ce060ba` was again refused by GitHub billing.

---

#### PL-058 — Q-fit Academy as a chess and taekwondo club, a header icon for it, product and EdNet pages built for coming back, one FAQ page, and a premium footer

**Prompt (verbatim):**

> billing is fixed, re-run the CI
>
> Add an icon after the theme icon for the Q-fit 
>
> also the studymate, Mindgame and resources pages and the edNet pages are not attractive enough to make students and parent glued to the platform (from visiting to full-time recycled subscribers)
>
> Remove all questions from all pages into a faq page (add link in footer (under Company )
>
> Remove the main nav links (studymate, techkids, mindgames, ednet) from Products in footer (then merge products and new features links together under products). then bring Contact us content to replace the new features current content - so that the footer section will look premium and professional.
>
> then for the q-fit the content is for chess and taekwondo club for kids from zero to hero. ensure you add the ideal pictures and content to the page. 
>
> reduce the newsletter section to 1 line

**Interpretation and assumptions**
- **CI:** both workflow runs for the latest commit were re-run.
- **Q-fit icon:** a round amber-to-teal button with a new belt icon and a small red "new" dot, right after the theme switch on desktop and phone, linking to `/q-fit-academy`.
- **"Glued to the platform":** StudyMate, MindGames, the Resource Hub, EdNet and the EdNet pages for parents, schools and teachers now each have:
  - a photo hero with three floating app cards (for example a streak, XP and the next review), clearly labelled "Sample view — what the app shows", so they are not read as real figures;
  - a "why they come back" band of four habit-forming features the platform has (daily goals, streaks, XP and badges, weekly leagues, the Olympiad, weekly parent reports, certificates, appraisal);
  - a first-term journey (day 1, week 1, month 1, term 1) from first visit to daily use.
- **FAQ page:** all 12 question lists (home, pricing, the six products, parents, schools, teachers and Q-fit Academy) moved to one `/faq` page with topic links at the top; a question asked under two topics shows once. Every page that had questions now shows a "Got questions?" card linking to its topic. The footer links to it under Company.
- **Footer:**
  - Products no longer lists StudyMate, TechKids, MindGames or EdNet (they are in the main menu). It now holds Q-fit Academy (with a "New" tag), ExamPrep, Resource Hub, All products, Platform roadmap, What's new, Help centre and Service status.
  - Contact us (email, phone, address and a "Send us a message" button) replaces the New Features column.
  - The newsletter is a single line beside the brand: title, email box and Subscribe.
- **Q-fit Academy:** a chess and taekwondo club for kids, from zero to hero, still "coming soon" with a waitlist. Two tracks:
  - chess levels Pawn, Knight, Bishop, Rook, Queen and King, each with the skills it teaches;
  - taekwondo belts White, Yellow, Green, Blue, Red and Black, earned at gradings run by qualified instructors.
  
  The page also covers why the two go together, what members get (coached club sessions, chess practice at home in MindGames, belts and badges on the profile, tournaments and gradings, the weekly parent report, safety), how it will work, who it is for, an "every hero started at zero" band and five questions (on `/faq`). There are no prices, dates or invented figures.
- **Pictures:** Unsplash photos (Unsplash License) are self-hosted in `public/assets/img/pages/`, each with its own illustration fallback and alt text that describes what the photo shows. No free photo of children doing taekwondo was reachable from this environment, so the taekwondo track uses a photo of a martial artist in a white uniform holding a stance at sunset; the alt text says exactly that.

**What changed**
- **New:**
  - `public/faq.php`
  - `config/page_photos.php` and 12 photos with SVG fallbacks in `public/assets/img/pages/`
  - `page_photo()` in `includes/view_functions.php`
  - partials `faq-link`, `hero-media`, `engage-loop` and `journey`
  - the `i-belt` icon
- **Changed:**
  - `templates/header.php` (Q-fit icon) and `templates/footer.php`
  - `templates/sections/module-landing.php` and `templates/partials/audience.php`
  - `public/index.php`, `public/pricing.php` and `public/q-fit-academy.php`
  - `scripts/fetch-course-images.php` (also fetches the page photos)
  - `site_public_urls()` (adds `/faq`)
  - copy in `lang/en/marketing.php` (`faq`, `qfit`, `<page>.engage`) and `lang/en/common.php`
  - styles in `marketing.css`
- **Tests:**
  - New `FaqPageTest`: every question is on `/faq` and no other page has its own questions.
  - `QFitAcademyPageTest` rewritten: tracks, levels, belts, self-hosted photos with fallbacks.
  - `HomePageTest`: footer columns, one-line newsletter, FAQ under Company, Q-fit icon after the theme switch.
  - The parents, schools, teachers, StudyMate, MindGames and pricing tests: photo hero, loop, journey and the FAQ link.
- **Docs:** changelog, `file-plan.tsv` and the generated docs.

**Verification**
- **Tests:** PHPUnit 897 tests OK (the 33 incomplete are placeholders for later stages); Playwright 17/17.
- **Smoke tests:** smoke test 79 URLs; auth smoke passed.
- **Link check:** 161 URLs (108 pages), all working.
- **Static checks:** architecture passed; all 7 generated-doc checks pass (with the database); lint, php-cs-fixer and PHPStan clean; ideal file set 1822 planned, 0 unplanned.
- **Browser check:** Chromium at 1440 px (Q-fit Academy, StudyMate, Parents, FAQ, footer), EdNet in dark mode, and MindGames and Q-fit on an iPhone 13 (no sideways scrolling).
- **Accessibility:** `npm run a11y` passed (621 page views, axe 4.10.2, 0 violations).
- **CI:** both runs for the previous commit were re-run, but GitHub again refused to start the jobs ("recent account payments have failed or your spending limit needs to be increased").

---

#### PL-057 — Light theme by default, the new menu order, a New Features footer with Q-fit Academy, no prices on the home page, and fuller StudyMate and MindGames pages

**Prompt (verbatim):**

> Make the light theme the default for the saas  and arrange the nav as Studymate, Mindgames, Techkids Resource, pricing, EdNet
>
> Change "Help" footer header to "New Features " then remove search link but add a link for Q-fit Academy to this new Feature section 
>
> Also remove the price section  from the index page since there is pricing Page link in the nav to a complete pricing page 
>
> add needed content to the studymate, mindgames, and any other required page

Asked where the Q-fit Academy link should go, the client answered "Full page (describe it)" but gave no description.

**Interpretation and assumptions**
- **Light by default:** the site no longer follows the device's dark setting. With no choice saved, every page (public and dashboard) opens light, including on phones set to dark; dark mode is only used when the visitor picks it with the switch (`iq_theme` cookie). Every `prefers-color-scheme` block was removed, so dark styles come only from `data-theme="dark"`.
- **Menu:** Home icon, then StudyMate, MindGames, TechKids, Resources, Pricing, then the drop-down, renamed from "EdNet Lab" to "EdNet" as written in the prompt (Parents, Schools, Teachers and Explore EdNet).
- **Footer:** the "Help" column is now "New Features", with Q-fit Academy first; the search link was removed (search stays in the header). What's new, Help centre and Service status stay in that column.
- **Q-fit Academy:** no description was given, so the page is my draft, marked "New feature · Coming soon": short daily brain workouts for focus, memory and reasoning, movement breaks, study-skills coaching and a healthy-habit tracker, banded by age, as a warm-up before StudyMate that earns MindGames XP. It has how it will work, who it is for, three FAQs and the waitlist. No dates, prices or figures were invented. The copy is in `lang/en/marketing.php` under `qfit`, ready for the client's own wording.
- **Home pricing:** the price heading and every plan card were removed from the home page; the nav's Pricing link goes to the full `/pricing` page. The TechKids course finder ("Find the right courses") was kept as its own section, since it finds courses rather than showing prices.
- **"Needed content":**
  - StudyMate gains "Inside every topic" (learn, practise, prove it, remember, matching how lessons, practice rounds, the end-of-topic quiz and spaced review already work) and the curricula topics map to, read from the database.
  - MindGames gains "What each game builds" (six games and the skills they train), and its "How it works" steps now have text.
  - StudyMate, MindGames, ExamPrep, EdNet, Resources and TechKids each end with four FAQs drawn from how the platform works.

**What changed**
- **Theme:** `tokens.css` (`color-scheme: light`), `dashboard.css`, `marketing.css`, `bands.css` and `home.css` lose their `prefers-color-scheme` blocks; `theme_attr()` defaults to `light`; `theme.js` no longer watches the device setting; `scripts/a11y-check.js` sets the theme cookie for its dark-mode pass.
- **Nav and footer:** `templates/partials/nav-links.php`, `templates/footer.php` and `lang/en/common.php`.
- **Home:** `public/index.php` (finder section `#finder`, no plans), `home.css` (unused price styles removed) and the unused home pricing copy.
- **New page:** `public/q-fit-academy.php`, its copy and styles, and `site_public_urls()` (also adds `/roadmap`).
- **Module pages:** `templates/sections/module-landing.php` renders an FAQ when the module has one; `public/studymate/index.php` and `public/mindgames.php` get their new sections; `curriculum_frameworks()` in `includes/curriculum_functions.php`; six-card grids sit in two rows of three.
- **Tests:**
  - `HomePageTest`: menu order, the finder without price cards, the New Features footer, Q-fit link and no footer search.
  - New `QFitAcademyPageTest`.
  - `PricingPageTest` now checks every plan shows with the database down (moved from the home test).
  - `Studymate_IndexPageTest`, `MindgamesPageTest`, `CurriculumFunctionsTest` and `ThemePrefTest` cover the new content and the light default.
- **Docs:** changelog, the tokens line in `a0_saas_dev.md`, `file-plan.tsv` and the generated docs.

**Verification**
- **Tests:** PHPUnit 894 tests OK (the 33 incomplete are placeholders for later stages); Playwright 17/17.
- **Smoke tests:** smoke test 78 URLs; auth smoke passed.
- **Link check:** 148 URLs (107 pages, 814 anchors), all working.
- **Static checks:** architecture passed; all 7 generated-doc checks pass (with the database); lint, php-cs-fixer and PHPStan clean; ideal file set 1815 planned, 0 unplanned.
- **Browser check:** in Chromium at 1440 px with the device set to dark, pages stay light (`data-theme="light"`); the menu order, the New Features footer, the home course finder without price cards, `/q-fit-academy`, and the new StudyMate and MindGames sections.
- **Accessibility:** `npm run a11y` passed (621 page views, axe 4.10.2, 0 violations), with the dark pass using the theme cookie.

---

#### PL-056 — Light and dark mode switch, every plan card always shown, TechKids "What you get" after the courses, and the EdNet Lab menu

**Prompt (verbatim):**

> billing is fixed, re-run the CI and then ensure the saas app can swich between dark and light theme mode easily in a professional way
>
> Also the price section on the index page needs to have 3 more plans - as shown in the the image ( free & Standard, Premium Ultimate )
>
> in Techkids page - take "What you get" section after the Courses
>
> Brint MindGames to the main menu and Studymate - then put in a single dropdown the (parent, school, Teachers ) as EdNet Lab with ideal content for each page
>
> Move the product link to the footer away from the nav

*(With an image of three price cards — Standard, Premium "Best value" and Ultimate — each with a coloured head, a large price "/month", a tagline and a divided list of ticked features.)*

Asked which plans were meant, the client answered: "the promo, elite, genius are not showing on the index page at all (only the free plan is showing - so ensure they show in the right professional premium way)" and "they are not new plan - just ensure they can be seen in the right way".

**Interpretation and assumptions**
- **CI:** the failed runs for the reply-55 commit had never started (a GitHub billing block). Both were re-run once billing was fixed.
- **Light and dark mode:**
  - A sun and moon switch in the public header (beside the phone Menu button too) and in the dashboard top bar.
  - With no choice saved, the site follows the device setting, as before. A click switches theme with a short colour fade and saves the choice for a year in an `iq_theme` cookie that holds only "light" or "dark".
  - The layouts read the cookie and put `data-theme` on `<html>`, so the chosen theme is there before the page paints (no flash, and no inline script under the strict CSP).
  - Every dark-mode CSS block now also applies with `data-theme="dark"`, and is switched off by `data-theme="light"`.
  - The cookie notice lists the new cookie.
- **"3 more plans as shown in the image":** these are not new plans. Pro, Elite and Genius were missing on the live site because the cards came only from the database price book, so an unseeded or unreachable database left just the hard-coded Free card.
  - The cards now fall back to a built-in copy of the price book (`config/price_book.php`), and a region with no prices of its own (such as the diaspora) falls back to the Nigerian prices. Checkout still reads only the database.
  - A unit test fails if the built-in copy and the seed ever disagree.
  - The cards follow the image: a coloured head with the plan name (Free slate, Pro blue, Elite purple, Genius near-black; Family teal, Family Plus green, Teacher Pro orange, School navy), a large centred price per month, the tagline, ticked features with dividers, and a yellow badge on the top-right corner.
  - The same card is used on `/pricing` and the EdNet Lab pages. The feature lists grew to 5–6 lines each, all taken from what each plan includes in the price book.
- **TechKids:** "What you get" now follows the course list (`#what-you-get`). Other product pages keep it first.
- **Nav:**
  - The main menu is Home, StudyMate, TechKids, MindGames, Resources and Pricing, then an "EdNet Lab" drop-down.
  - The drop-down lists Parents, Schools and Teachers, each with an icon and a one-line description, plus "Explore EdNet". It is a `<details>`, so it works without JavaScript; `app.js` closes it on Escape or an outside click.
  - Products is no longer in the nav; the footer already links to it ("All products").
- **"Ideal content for each page":** `/parents`, `/schools` and `/teachers` are now full pages:
  - a hero with an "EdNet Lab · …" eyebrow and a call to action (create a parent or teacher account, or request a school demo);
  - the problems and solutions;
  - six "What you get" features;
  - the matching plans in the new cards with the 3/6/12-month toggle (Family, Family Plus and Pro; School; Teacher Pro);
  - getting-started steps and four FAQs.
  - All copy describes features the platform has, with no invented figures.

**What changed**
- **New files:**
  - `config/price_book.php`
  - `templates/partials/theme-toggle.php`
  - `public/assets/js/theme.js`
  - `tests/Unit/PriceBookFallbackTest.php` and `tests/Unit/ThemePrefTest.php`
- **Theme:**
  - `theme_pref()` and `theme_attr()` in `includes/view_functions.php`
  - `templates/header.php`, `dashboard-layout.php` and `dashboard-topbar.php`
  - the sun and moon icons
  - the `[data-theme]` versions of the dark blocks in `tokens.css`, `dashboard.css`, `marketing.css`, `bands.css` and `home.css`
  - the switch styles in `components.css`
- **Pricing:**
  - `catalog_plans_safe()` and the new `catalog_plans_fallback()` in `includes/catalog_functions.php`
  - `templates/partials/price-card.php` (coloured head, Free and School prices)
  - the card styles in `marketing.css`
  - the home page uses the shared card for Free too
- **TechKids:** `templates/sections/module-landing.php` takes `featuresLast`.
- **Nav:**
  - `templates/partials/nav-links.php` and the drop-down styles in `marketing.css`
  - the Escape and outside-click handling in `app.js`
  - nav labels in `lang/en/common.php`
- **EdNet Lab pages:**
  - `templates/partials/audience.php`
  - the parents, schools and teachers copy in `lang/en/marketing.php`
  - the schools hero button goes to the demo form
- **Tests:**
  - `HomePageTest`: the new menu, Products only in the footer, the theme switch, a coloured card for every plan, and every plan still shown with the database unreachable.
  - The parents, schools and teachers page tests cover the full pages and their plan cards.
  - `Techkids_IndexPageTest` checks the section order.
  - `ProductsPageTest` checks the footer link.

**Verification**
- **Tests:** PHPUnit 889 tests OK; Playwright 17/17.
- **Smoke tests:** smoke test 76 URLs; auth smoke passed.
- **Link check:** 147 URLs (106 pages, 809 anchors), all working.
- **Static checks:** architecture passed; all 7 generated-doc checks pass (with the database); lint, php-cs-fixer and PHPStan clean; ideal file set 1813 planned, 0 unplanned.
- **Browser check:** in Chromium at 1440 px, in light and dark, the header and drop-down, the home pricing, `/parents`, `/teachers`, `/schools` and the TechKids order. Also the phone menu at 390 px, and a click on the switch (it sets `data-theme` and the cookie).
- **Accessibility:** `npm run a11y` passed (621 page views, axe 4.10.2, 0 violations), including the dark-mode views, the header switch and the drop-down.

---

#### PL-055 — Course photos in the database, a clean classic nav, the diaspora, every plan on the home page, and the roadmap on its own page

**Prompt (verbatim):**

> keep the current prices, use your photos for now and update all db tables 
>
> remove the following words   - - -  "Ed-Tech", "For" & "Hub" in the nav to make it look clean. 
> 	then ensure the nav is classic with premium format for a competitive edtech like this saas
>
> in the "Built for families, tutors and schools across" section - - - ensure the Diaspora (US/UK/CA/EU ...) is used to cover wider audience
>
> The price section has all the plans not just the free plan for the (duration 3-6-12 months )
>
> then move the "Platform roadmap" section to a new page and add the link to the footer - then replace the section with Tech kids Courses with their images (just top 12 courses)

**Interpretation and assumptions**
- **"Keep the current prices, use your photos for now":** no price change; the stand-in hero and TechKids photos stay.
- **"Update all db tables":** the course photos and the 24 skill tracks are now database data, not only a config file.
  - New tables `tk_tracks` and `tk_track_courses` (migration 239) and a new column `tk_courses.photo_url` (migration 240).
  - All three are filled by the reference seed `tk_tracks.sql`, which the new `TechkidsTracksSeedTest` keeps in step with `config/techkids_tracks.php`.
  - The pages read the database, and fall back to the config file if it is not reachable.
  - Migrated and seeded locally; `schema.sql`, `install.sql`, `upgrade.sql` and `data-dictionary.md` regenerated.
- **Nav:**
  - Words removed: "Ed-Tech" (beside the logo), "For" (now Parents, Schools, Teachers) and "Hub" (now Resources).
  - "Classic, premium" means:
    - a taller white header with the logo in the brand gradient;
    - quiet slate links with a gradient underline that grows on hover and marks the current page;
    - a thin divider between the product links and the audience links;
    - a search icon, an outlined "Log in" and a gradient "Start free" button.
  - The gradient-text links and the TechKids pill are removed, and the full menu now fits from 1080 px.
  - The module is still called "Resource Hub" elsewhere on the site; only the nav label is shorter.
- **Diaspora:** the regions line reads Nigeria, Ghana, Kenya and "Diaspora (US, UK, CA, EU and more)". The separate "UK diaspora" and "US diaspora" are merged into it.
- **"The price section has all the plans":** the home pricing now has two groups, both driven by the 3, 6 and 12-month toggle:
  - for one learner: Free, Pro, Elite and Genius;
  - for families, teachers and schools: Family, Family Plus, Teacher Pro and School (per learner a year).
- **Roadmap:** the "Platform roadmap" section moved to a new page, `/roadmap`, linked from the footer (Products column) and from the hero's "See what's next" button.
- **"TechKids courses with their images (just top 12)":** "top 12" is read as the first 12 of the client's list of 24 (PL-053), which the client calls courses. Each card shows the track photo and its courses, with "See all 24 tracks" linking to `/techkids#tracks`.

**What changed**
- **New files:**
  - `database/migrations/239_create_tk_tracks.sql` and `240_alter_tk_courses_photo.sql`
  - `database/seeds/reference/tk_tracks.sql`
  - `templates/partials/track-card.php`, shared by `/techkids` and the home page
  - `public/roadmap.php`
  - `tests/Feature/Pages/RoadmapPageTest.php` and `tests/Unit/TechkidsTracksSeedTest.php`
- **`includes/techkids_functions.php`:** `techkids_tracks()` reads the database, with the config file as fallback; course photos come from `tk_courses.photo_url`.
- **Nav:** `templates/header.php`, `templates/partials/nav-links.php`, nav labels in `lang/en/common.php`, and the header styles in `marketing.css`.
- **Footer:** a "Platform roadmap" link.
- **Home page (`public/index.php`, `home.css`):**
  - the 12 track cards;
  - every plan in two groups ("Best for 2–3 children" badge on Family), with the dark Genius style kept to the learner row;
  - the diaspora line;
  - the hero links to `/roadmap`.
- **Copy:** the roadmap strings moved to `marketing.roadmap`.
- **Docs:** `DATABASE.md` §5.7 documents the new tables.
- **Tests:** `HomePageTest` checks:
  - the clean nav words;
  - 12 tracks with photos;
  - the diaspora line;
  - every plan with 3, 6 and 12-month prices;
  - the `/roadmap` link.

**Verification**
- **Tests:** PHPUnit 876 tests OK; Playwright 17/17.
- **Smoke tests:** smoke test 76 URLs; auth smoke passed.
- **Link check:** 145 URLs (105 pages), all working, including `/roadmap`.
- **Static checks:** architecture passed; all 7 generated-doc checks pass (with the database); lint, php-cs-fixer and PHPStan clean.
- **Database:** 24 tracks, 24 track–course links and 23 course photos.
- **Browser check:** the header, regions, tracks, pricing and roadmap page were checked in Chromium at 1280 px.
- **Accessibility:** `npm run a11y` passed (621 page views, axe 4.10.2, 0 violations).

---

#### PL-054 — Home page matched to the client's full-page mock-up

**Prompt (verbatim):**

> can you now ensure the index page looks like this
>
> [image: full-page mock-up of the home page, 332 × 2000 px — kept as docs/design/home-page-client-mockup-v3.webp]

(An earlier copy of the same message, with a draft mock-up that repeated one row of course cards many times, was sent first and then replaced by this one.)

**Interpretation and assumptions**
- **"Looks like this":** match the mock-up section by section, in its order, colours and card styles. The site-wide header and footer are left as they are; they were set by earlier requests (PL-050, PL-052).
- **Photos:**
  - The mock-up uses photos where the page had illustrations.
  - The StudyMate photo ("Love to learn" pencil sign) comes from the client's v2 design file, so it is exactly the one in the mock-up.
  - The hero and TechKids photos are not in any design file, and the mock-up is too small to reuse. Close stand-ins from Unsplash are used instead, and flagged to the user: a girl cheering at her laptop, and a young learner in a VR headset.
  - All three are self-hosted (`public/assets/img/home/*.jpg`), with the illustrations as a fallback.
- **Honesty rules kept:** the mock-up's placeholder figures are not copied, and only real figures are shown.
  - Left out: "25+ active students", "1% success rate", star ratings, student counts, the two testimonials and "Join 5,000+ families".
  - Kept: the real numbers band and the "Our promise to families" panel, restyled like the mock-up's testimonial panel.
  - Course ribbons use descriptive labels ("Beginner friendly", "Build an app") rather than "Trending" or "Popular". The Pro plan's badge says "Recommended", not "Most popular".
- **Prices:** the mock-up shows Elite at ₦9,500 and Genius at ₦18,000. The page keeps the price book (₦6,500 and ₦9,000), because changing prices changes billing. Flagged to the user.
- **Course cards:** the mock-up's nine courses include Game Development, so it replaces App Design again. It borrows the Networking track's photo (young people with headsets at computers) so that every card still has its own photo.
- **Roadmap cards:** in the mock-up's order (EdNet, Olympiad, MindGames, then the eBook/Resource Hub). "Multi-Student Hub" is not an IQSkool product, so ExamPrep keeps that place. Flagged to the user.

**What changed**
- **New files:**
  - `config/home_photos.php`
  - three photos in `public/assets/img/home/`: `hero.jpg`, `studymate.jpg`, `techkids.jpg`
  - icons `pin`, `info` and `zap` in `icons.svg`
- **`scripts/fetch-course-images.php`** also copies the home photos.
- **`public/index.php`, rebuilt to the mock-up's layout:**
  - **Hero:** photo with "StudyMate" and "TechKids" tags; an outlined "Start free today" and a blue "See what's next".
  - **Top bands:** a white partner strip with a gradient button, a navy numbers band with round icons, and regions with map pins.
  - **Spotlights:** photos with a floating card; a 2 × 2 grid of round coloured feature icons; the buttons sit under the photo.
  - **Course library:**
    - level filter pills and a small "View all courses" button above the cards;
    - each card has a level badge, a ribbon, category and age chips, and weeks and plan in the footer;
    - an "Also available" line and a large blue "View all courses" button below the cards.
  - **Platform roadmap:** a "Platform roadmap" label, diagonal "Coming soon" corner ribbons and a light waitlist card.
  - **Pricing:**
    - a "Simple, transparent pricing" label and a centred course finder with an "or view the full course list" link;
    - a pill tenure toggle;
    - "Recommended" and "Founding members" badges, and a dark Genius card with a gold button.
  - **Promises and FAQ:** a pink panel of white cards; the FAQ is an accordion with the first answer open under a gradient header.
  - **Closing sections:** a boxed gradient "Why StudyMate and TechKids come first" banner, audience cards with blue, green and purple icons, and a full-width gradient call to action.
- **Shared partials:**
  - `price-card.php` takes an optional `$badge`.
  - `faq.php` takes `$openFirst`.
- **`includes/techkids_functions.php`:** `TECHKIDS_COURSE_PHOTOS` lets a course borrow another track's photo; Game Development uses Networking's.
- **`assets/css/home.css`:** rewritten for the new look, in the mock-up's purple-to-pink gradient and blue buttons. Colours were chosen to keep text contrast at WCAG AA.
- **`lang/en/marketing.php`:** shorter feature tiles, course ribbons, pricing badges, roadmap label and order, and photo alt texts.
- **Tests:** `HomePageTest` checks that the home photos exist and are self-hosted with fallbacks, and checks the pricing badge, roadmap ribbon and open first FAQ.

**Verification**
- **Tests:** PHPUnit 871 tests OK; Playwright 17/17.
- **Smoke tests:** smoke test 76 URLs; auth smoke passed.
- **Link check:** 144 URLs, all working.
- **Accessibility:** 621 page views passed (axe 4.10.2).
- **Static checks:** architecture passed; docs drift 4/4; lint, php-cs-fixer and PHPStan clean.
- **Browser check:** compared side by side with the mock-up at 1280 px. At phone width (iPhone 13) there is no horizontal scroll, no broken images and no console errors.

---

#### PL-053 — Course photos from the client's list of 24 tracks; "View all courses" goes to the TechKids page

**Prompt (verbatim):**

> now with 9 courses showing, add the link the More button for the courses  to the Tchkids page 
>
> then use the links in the list below in the index page  and then update the Techkids page also 
>
> 1. Computer Literacy - IC3
> https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=600&h=400&fit=crop
>
> 2. MOS/MOE (Microsoft)
> https://images.unsplash.com/photo-1649433391420-542fcd3835ea?w=600&h=400&fit=crop
>
> 3. Scratch (Explainer / PicoBlox)
> https://images.unsplash.com/photo-1603354350317-6f7aaa5911c5?w=600&h=400&fit=crop
>
> 4. Coding: Python - PyGame - Roblox
> https://images.unsplash.com/photo-1542831371-29b0f74f9713?w=600&h=400&fit=crop
>
> 5. mApp Design
> https://images.unsplash.com/photo-1551650975-87deedd944c3?w=600&h=400&fit=crop
>
> 6. Web Design
> https://images.unsplash.com/photo-1547658719-da2b51169166?w=600&h=400&fit=crop
>
> 7. UIUX
> https://images.unsplash.com/photo-1545235617-9465d2a55698?w=600&h=400&fit=crop
>
> 8. Web Scripting (Full Stack)
> https://images.unsplash.com/photo-1461749280684-dccba630e2f6?w=600&h=400&fit=crop
>
> 9. Cloud Engineering
> https://images.unsplash.com/photo-1558494949-ef010cbdcc31?w=600&h=400&fit=crop
>
> 10. Web3 Engineering
> https://images.unsplash.com/photo-1639762681485-074b7f938ba0?w=600&h=400&fit=crop
>
> 11. Software Engineering (DevOps, Test Eng, QA)
> https://images.unsplash.com/photo-1555949963-aa79dcee981c?w=600&h=400&fit=crop
>
> 12. Graphics
> https://images.unsplash.com/photo-1561070791-2526d30994b5?w=600&h=400&fit=crop
>
> 13. Media Production (Photography & Video)
> https://images.unsplash.com/photo-1516035069371-29a1b244cc32?w=600&h=400&fit=crop
>
> 14. CAD
> https://images.unsplash.com/photo-1503387762-592deb58ef4e?w=600&h=400&fit=crop
>
> 15. No Code
> https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=600&h=400&fit=crop
>
> 16. Digital Marketing - Content Writing
> https://images.unsplash.com/photo-1460925895917-afdab827c52f?w=600&h=400&fit=crop
>
> 17. DA, Data Eng & BI
> https://images.unsplash.com/photo-1551288049-bebda4e38f71?w=600&h=400&fit=crop
>
> 18. AI & ML - Data Science
> https://images.unsplash.com/photo-1620712943543-bcc4688e7485?w=600&h=400&fit=crop
>
> 19. SysAdm
> https://images.unsplash.com/photo-1544197150-b99a580bb7a8?w=600&h=400&fit=crop
>
> 20. HW Engineering
> https://images.unsplash.com/photo-1518770660439-4636190af475?w=600&h=400&fit=crop
>
> 21. Robotics & IoT
> https://images.unsplash.com/photo-1485827404703-89b55fcc595e?w=600&h=400&fit=crop
>
> 22. Networking
> https://images.unsplash.com/photo-1560253023-3ec5d502959f?w=600&h=400&fit=crop
>
> 23. Cyber Security
> https://images.unsplash.com/photo-1550751827-4bd374c3f58b?w=600&h=400&fit=crop
>
> 24. Informatics (Biz, Edu, GIS, Bio, Fin, Med)
> https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?w=600&h=400&fit=crop
**Interpretation and assumptions**
- **"Add the link the More button … to the Techkids page":** the home page's "View all courses" button is now a plain link to `/techkids#courses`, where every course is listed. The pop-up course list from PL-052 is removed.
- **The list of 24:** each entry is a skill track with a photo. The tracks, their photos and the courses in each live in `config/techkids_tracks.php`; the titles are in `marketing.techkids.tracks`.
  - 18 tracks map to the 23 existing courses. A course takes the photo of the first track that lists it.
  - Shared tracks:
    - Python, PyGame and Roblox: Python and Game Development.
    - Digital marketing: Digital Marketing, Business Development and Project Management.
    - Data: Data Analysis and Business Intelligence.
    - AI and data science: Data Science and AI Engineering.
    - Computer Literacy (IC3) and Microsoft (MOS/MOE): both point to Computer Literacy and Microsoft Office.
  - 5 tracks have no course yet: full-stack web scripting, CAD, no-code, hardware engineering and informatics. They show "Coming soon" and a waitlist link, so no course is invented.
- **"Use the links … in the index page":** the nine home cards use the track photos.
  - Game Development is swapped for App Design (UI/UX) so that each card has its own photo; Python and Game Development share the Python track photo.
- **"Update the Techkids page also":**
  - `/techkids` now shows the 24 tracks with photos, then all 23 courses with photos (`#courses`).
  - Course cards in the library and each course page also show the photo.
- **Self-hosting:**
  - images.unsplash.com was blocked; the user approved a new environment that allows it.
  - The 24 photos were then copied into `public/assets/img/courses/` (600×400 JPEG, 1.2 MB in total) with the new `scripts/fetch-course-images.php`. Visitors' browsers therefore never contact Unsplash, which matters for a children's site.
  - If a copy is missing, the page falls back to the Unsplash URL.
  - If a photo fails to load, `app.js` swaps in IQSkool's own illustration.
  - Photos are under the Unsplash License.
- **Photo check:** every photo was checked by eye against its label.
  - #15 "No Code" shows someone soldering, which looks like hardware. It was kept as given and flagged to the user.

**What changed**
- **New files:**
  - `config/techkids_tracks.php`
  - `templates/partials/photo.php`: photo with a fallback, `referrerpolicy="no-referrer"` for remote photos
  - `scripts/fetch-course-images.php`: curl, honours the proxy
  - 24 JPEGs in `public/assets/img/courses/`
- **Code changes:**
  - Course image helpers in `includes/techkids_functions.php`.
  - Home page:
    - the nine cards use the photos;
    - the button links to `/techkids#courses`;
    - the dialog markup, strings, CSS and JS are removed.
  - `public/techkids/index.php`: tracks and all courses.
  - `templates/partials/course-card.php` and `public/techkids/course.php`: photos.
  - CSS in `home.css`, `components.css` and `marketing.css`.
- **Tests:**
  - `HomePageTest` updated (photos or illustrations exist, nine different photos, link to `/techkids#courses`, no dialog).
  - `Techkids_IndexPageTest` gains: all 24 tracks with photos, "coming soon" counts, every course listed, every track course exists and every course has a track.
- **Docs:** `file-plan.tsv` rows; regenerated docs; changelog.

**Verification**
- **PHPUnit:** 870 tests passed (33 incomplete placeholders).
- **Playwright:** 17/17.
- **Smoke tests:** smoke test 76 URLs; auth smoke all passed.
- **Link check:** 144 URLs, 104 pages, 789 anchors, all working.
- **Static checks:** architecture; docs drift 4/4; lint; php-cs-fixer 0; PHPStan clean.
- **Accessibility:** 621 page views passed in light, dark and phone views (run on its own after a fresh demo seed; an earlier run in parallel with the sign-in journeys saw admin pages redirect to 2FA).
- **In the browser:**
  - `/`, `/techkids`, a course page and `/techkids/courses` load every image from the site, with no console errors.
  - With photos blocked, the illustrations appear.

---

#### PL-052 — Home page from the second approved design; mock-up phone number; every link and image checked

**Prompt (verbatim):**

> use the mock-up's phone number +234 (0)80 3066 0006
>
> Use this for the index and ensure the page is professional with all needed premium format
> and note the design in the image provided.
> Also ensure all links work even to all public relevant images used

The prompt included a full-page screenshot of the design and the full HTML of the second approved page. The HTML is saved unchanged as [design/home-page-client-approved-v2.html](./design/home-page-client-approved-v2.html).

**Interpretation and assumptions**
- **Phone number:** `+234 (0)80 3066 0006` becomes the default `SUPPORT_PHONE` and shows in the footer.
  - The `tel:` link drops the "(0)" so it dials: `tel:+2348030660006`.
  - WhatsApp (`app.whatsapp`) is a separate setting and was not changed. The contact page now shows the WhatsApp number itself, so the two numbers can't be confused.
- **"Use this for the index":** the home page is rebuilt from the second design, in its section order, with the house stack as in PL-051 (no Bootstrap, Font Awesome or CDN scripts; the CSP allows same-origin only).
  - Hero: "Two flagship platforms, one mission" badge, the five typing words, the StudyMate + TechKids lead, "Start free today" and "See what's next", and an illustration with floating chips.
  - Partner strip, dark numbers band with icons, regions bar, the two spotlights with images and floating cards.
  - "Inside the TechKids course library": nine cards with images, a level filter, and "View all courses" opening a dialog with Pro, Elite and Genius tabs.
  - "More is coming", pricing with a course finder, tenure toggle and four plan cards, promises and FAQ, the "why these two come first" banner, three audiences and the final call to action.
  - Nav styled like the design: gradient-text links and a TechKids pill. The PL-051 nav order is kept.
- **Images:** the mock-up's images come from images.unsplash.com and plus.unsplash.com.
  - Both are blocked from this environment, and plus.unsplash images are Unsplash+ premium photos that need a paid licence.
  - So original illustrations were drawn for every image (hero, two spotlights, nine courses) and self-hosted in `public/assets/img/home/`. Real photos can replace the files at the same paths.
- **Honest content**, as in PL-051. The site launches in April 2027.
  - Not used: 5,000 students, 12 countries, 300 tutors, 97% success, star ratings, student counts, "Live now".
  - Not used: the two quoted testimonials. Nobody has said them yet, so the pink testimony panel holds "Our promise to families" instead.
  - Used instead: real figures (916 topics, 21,068 questions, 23 courses, 9 exams), "Launching April 2027", and cards labelled "Sample".
- **Prices** come from the price book, not the mock-up: Pro ₦4,500, Elite ₦6,500, Genius ₦9,000 a month (the mock-up showed ₦9,500 and ₦18,000).
  - The course dialog shows naira prices from the price book, not the mock-up's US dollar prices.
- **"Ensure all links work even to all public relevant images":** a new crawler checks every link, image, stylesheet, script, icon and `#anchor` on the public site, and runs in CI.
  - Its first run found two real bugs, both fixed:
    - the footer's "Get an eTutor" went to `/etutor`, which has no page (404);
    - every `?slug=` page (course, exam, help article, Olympiad event, Resource Hub item) had a canonical URL without its slug, so search engines would treat all 23 courses as one page.

**What changed**
- **Home page:**
  - `public/index.php` rewritten.
  - `marketing.home` copy rewritten in `lang/en/marketing.php`.
  - `public/assets/css/home.css`: new sections.
  - `public/assets/js/home.js`: the dialog and keyboard tabs. Without JavaScript the button is a plain link to `/techkids/courses` and every tab panel shows.
- **Illustrations:** 12 SVGs in `public/assets/img/home/`, drawn by `scripts/dev/generators/home_illustrations.py`.
- **Course finder:** `/techkids/courses?slug=` now jumps to that course when it exists; unknown or malformed slugs are ignored.
- **Header and footer:**
  - Nav: gradient links and the TechKids pill (`marketing.css`). Plain colours under high contrast and forced colours.
  - Footer: an email box that opens `/newsletter` with the address filled in (only a valid email is used), the dialable phone link, and "Get an eTutor" now going to `/contact?topic=tutoring` (new topic).
  - Canonical URLs keep `?slug=`.
- **Link checker:** `scripts/link-check.php`, `composer links`, a CI step, and `docs/local-setup.md`.
- **Tests:** `HomePageTest` rewritten (11 tests: sections, local images exist with alt and size, filter and dialog, finder, the slug jump, nav, footer phone and newsletter, the newsletter prefill, canonical with slug).
  - `ReportPageTest` now checks "no forms" inside the report only, since the footer newsletter box is site-wide.
- **Docs:**
  - `file-plan.tsv` rows for the checker and the generator.
  - Regenerated: ideal-file-set, page-features, workflows, functionality-summary, content-tracker.
  - Changelog.

**Verification**
- **PHPUnit:** 868 tests passed (33 incomplete placeholders, as before).
- **Playwright:** 17/17.
- **Smoke tests:** smoke test 76 URLs; auth smoke all passed.
- **Link check:** 129 URLs, 104 pages, 787 anchors, all working.
- **Static checks:** architecture check; docs drift (4/4); `composer lint`; php-cs-fixer (0 fixable); PHPStan (no errors).
- **Accessibility:** 621 page views passed in light, dark and phone views. The first run flagged one contrast problem on `/` (the spotlight label, pink on light pink); it was darkened and the rerun passed. Separately, `/`, the open course dialog, `/products`, `/newsletter`, `/contact` and `/techkids/courses` had 0 violations in 4 modes.
- **Screenshots** checked at desktop, phone and dark mode:
  - all 12 images load once scrolled into view;
  - the course dialog opens;
  - no console errors.

---

#### PL-051 — Home page from the client-approved design; new nav, social bar and one Products page

**Prompt (verbatim):**

> Index page - use the code below for the index page in a professional format as this has been approved by the client.
>
> nav -
> separate the Techkids into main nav and the resource Hub (then remove the search nav --- just add search icon somewhere ) also add the social links as a floating vertical fixed nav
>
> Then ensure the products dropdown menu pages are now combined into 1 products page
>
> Also add the home icon to the nav

The prompt went on with the full HTML of the approved page (Bootstrap and Font Awesome from CDNs). It is saved unchanged as [design/home-page-client-approved.html](./design/home-page-client-approved.html).

**Interpretation and assumptions**
- **"In a professional format":** the design is rebuilt in the house stack rather than pasted in.
  - Templates, `lang/en` copy, `icon()` sprite icons, and local CSS and JS.
  - No Bootstrap, Font Awesome or inline scripts: the strict CSP allows only same-origin scripts and styles.
  - Sections, order, colours and wording follow the mock-up.
- **Brand name:** IQSkool, following ADR-016 (IQBoom was renamed). The client colours become tokens:
  - logo and Ed-Tech text `#ee22e7`;
  - testimony background `#f9b0f7` (used for the partner strip);
  - footer text `#ffb9fd`.
  - The hero gradient is a deeper purple-to-pink than `#8a2be2 → #ff69b4`, because white text on `#ff69b4` fails contrast (2.65:1).
- **Honest numbers:** the site launches in April 2027, so the mock-up's sample figures are replaced with real ones.
  - Dropped: ratings, student counts, "Live now", "$250K+ prize pool", "12K+ lessons", "AI tutoring 24/7".
  - Used instead: 916 topics, 21,068 questions, 23 courses, 9 exams, and the launch dates.
  - The two spotlight cards are labelled "Sample".
- **Mind games:** the mock-up names Scrabble. IQSkool's own games are used instead (Chess, Word Duel, Logic puzzles, Q-Maths Quest, Q-Code Quest, Word Grid), so no third-party trademark appears.
- **Featured courses:** these are the nine TechKids courses that match the mock-up, read from `tk_courses`.
  - Scratch, Digital Marketing, Computer Literacy (the Microsoft Office course), Mobile App Development, Game Development, Python, Web Design, IoT and Robotics, Data Science.
  - The plan tier sets the filter level: Free/Pro = Beginner, Elite = Intermediate, Genius = Advanced.
- **Nav:**
  - Home icon, Products, TechKids, Resource Hub, Pricing, For parents, For schools, For teachers, a search icon (to `/search`), Log in and Start free.
  - The Products drop-down and the Search text link are gone.
- **"Combined into 1 products page":** the new `/products` page covers all seven products, with anchors, features, plans and launch dates. The nav and footer link to it.
  - The module pages (`/studymate`, `/techkids` and so on) stay as the deeper pages each product links to. Removing them would break course, level and exam links.
- **Social bar:**
  - Shows Facebook, X, LinkedIn, Instagram and TikTok from `config/app.php` (`SOCIAL_*` in `.env`).
  - Until the real IQSkool pages are set, each link goes to the platform's home page, as in the mock-up.
  - Hidden on phones and in child sessions; links open in a new tab with `rel="noopener noreferrer"`.
- **Footer:** rebuilt from the design, with a newsletter box (links to the double opt-in page), contact details, Products, Services, Company and Help columns, "Powered by Bipnnov Dev-Lab" and the legal links.
  - Email and phone come from config (`support@iqskool.com` per D-13 and the existing `SUPPORT_PHONE`), not the mock-up's `iqboom@bipnnov.com` and +234 80 3066 0006.
  - The Ibadan address is new (`SUPPORT_ADDRESS`).

**What changed**
- **Home page:** `public/index.php` is rebuilt; copy is in `lang/en/marketing.php` (`home`).
  - New `public/assets/css/home.css` and `public/assets/js/home.js` (typing headline, course filter, count-up numbers).
  - The page works without JavaScript and respects reduced motion.
  - The header gained `$page['js']`, so a page can load its own script.
- **Products page:** new `public/products.php`, `marketing.products` copy, and `/products` in the sitemap.
- **Nav and header:**
  - `templates/partials/nav-links.php` rewritten;
  - brain logo mark with "Ed-Tech" tag;
  - theme colour `#EE22E7`;
  - scroll shadow;
  - nav collapses to the menu button below 1180px.
- **Social bar:** new `templates/partials/social-bar.php`; new X, Instagram, TikTok and brain icons in `icons.svg`.
- **Footer:** `templates/footer.php` rewritten with a dark gradient and `#ffb9fd` text.
- **Config:** `app.address` and `app.social` added, with matching lines in `.env.example`.
- **StudyMate:** the levels section has an `id="levels"` anchor for "See the curriculum".
- **Tests:**
  - `HomePageTest` covers the new sections, filter, nav, social bar and footer;
  - new `ProductsPageTest`.
- **Docs:**
  - `docs/file-plan.tsv` gains the five new files;
  - regenerated `ideal-file-set.md`, `page-features.md`, `workflows.md` and `functionality-summary.md`.

**Verification**
- **Tests:** PHPUnit 861 tests, all passing (33 incomplete placeholders, as before). PHPStan, php-cs-fixer and `composer lint` are clean.
- **Checks:** architecture check, docs drift (all 4 generated docs current), smoke test (76 URLs) and auth smoke all pass.
- **Browser journeys:** all 17 Playwright tests pass (desktop and phone).
- **Screenshots:** home at 1366px and 390px, and `/products`, show no horizontal scroll and no console errors.
- **Accessibility:** axe passes on 618 page views (light, dark and phone), with no problems. `/products` was added to the run afterwards and checked on its own in light, dark, phone and 900px: also no problems.

#### PL-050 — Composer demo-data docs; StudyMate quizzes and 15 practice questions for every topic

**Prompt (verbatim):**

> add these composer commands to the local-setup doc
>
> then add the remaining content to the studymate

**Interpretation and assumptions**
- **"These composer commands":** the Composer scripts from the previous reply (`composer setup`, `migrate`, `seed-demo`, `serve`, `migrate:status`). They go in `docs/local-setup.md` as a section on loading the demo data.
- **"The remaining content":** every StudyMate topic already had a lesson and 5 practice questions. What was missing was a way to check a topic was learnt and enough practice to build it. I asked which to add; the answer was **"Quiz + 10 more practice (Recommended)"**: an 8-question end-of-topic quiz and 10 more practice questions for every topic in all 38 subjects.
- **Quiz rules:** no hints, 80% to pass, new questions only (a quiz question must not repeat or reword a practice question).
- **Longer practice:** 15 questions on one page is too long for young learners, so practice is answered in rounds of 5.
- **Accuracy:** questions follow each topic's key points and level. Nigerian context is used where it helps (naira, states, agencies, exams). Numbers in calculations were checked.

**What changed**
- **Docs:** `docs/local-setup.md` has "Load the demo data with Composer".
- **Quiz feature:**
  - `sm_quiz_results` table (migration 238);
  - quiz page `public/learn/studymate/quiz.php` and handler; the subject page shows a chip for each passed quiz;
  - `includes/studymate_functions.php`: quiz loading, scoring and results; practice rounds of 5.
- **Content (all 38 subjects, 916 topics):**
  - each topic now has 15 practice questions and 8 quiz questions: 9,160 new practice and 7,328 new quiz questions;
  - totals: 13,740 practice and 7,328 quiz questions;
  - authoring files in `scripts/dev/generators/sm_more/<level>/<subject>.txt`, merged into `content/studymate/` by `scripts/dev/generators/sm_more.py`, which refuses repeated stems and malformed lines.
- **Review pass:** about 310 quiz questions in the 7 Elementary subjects and Middle School Basic Science, Basic Technology and Business Studies only reworded a practice question (some differed only in quote style). They were replaced with new questions. Other subjects were reviewed the same way as they were written.
- **Checks:** content validation covers quiz items and repeated stems across practice and quiz; unit tests and an auth-smoke journey cover rounds and the quiz.
- **Browser tests:** the StudyMate practice and offline journeys now answer round 1 (the first 5 questions), since a topic's 15 questions no longer fit on one page.
- **Regenerated:** `docs/content-tracker.md`, `docs/functionality-summary.md`, database docs.

**Verification**
- **Tests:** `vendor/bin/phpunit --filter Studymate`: 46 tests, 7,021 assertions, all passing (1 incomplete, as before) after every subject.
- **Merge checks:** every subject merges with 24 topics, +240 practice and 192 quiz items, with no repeated stems.
- **Near-duplicate review:** a similarity check across practice and quiz stems was run on every subject; the remaining flags are new examples of the same skill (different numbers, words or sentences), not restatements.
- **Browser journeys:** all 17 pass locally (desktop and phone).
- **CI:** every check passes on 0c25a64 (lint, static analysis, secret scan, MySQL 8.4, and PHPUnit with smoke and end-to-end). The run before it failed because three browser tests still answered all 15 questions on one page; that is fixed.

#### PL-049 — CHAR(36) IDs on every database, cPanel/VPS/AWS/Azure hosting, PR description

**Prompt (verbatim):**

> update the PR description with these changes
>
> then can you ensure the migrate works properly - UUID is giving errors so change it to char(36)  in all migrate  for the docker and composer or any other setup to work properly. Also add the clear cpanel setup for vps options also as well as cloud hosting for azure and aws

**Interpretation and assumptions**
- **"UUID is giving errors":** the native `UUID` column type exists only on MariaDB 10.7+. MySQL (most cPanel hosts), XAMPP's MariaDB 10.4 and 10.6 reject it. Every `UUID` column becomes `CHAR(36)`; IDs are still UUIDv7 strings made in PHP.
- **"Ensure the migrate works properly":** a fresh install and an upgrade must both work on MariaDB 10.4+ and MySQL 8.0.19+. Fixing only the type was not enough: MySQL also failed on JSON defaults, `IF NOT EXISTS` on columns, unnamed CHECKs, its default SQL mode and JSON key order. All of those are fixed.
- **Applied migrations were edited:** this breaks the rule "never edit an applied migration", so the old checksums are kept in `database/legacy-checksums.tsv`. Existing databases are converted in place on the next migrate, with no data change.
- **"Clear cPanel setup for VPS options, cloud hosting for Azure and AWS":** one guide with cPanel shared, cPanel/WHM on a VPS, a plain VPS, AWS and Azure. Managed databases need TLS and load balancers hide the visitor's address, so the code now supports both (`DB_SSL_CA`, `rediss://`, `TRUSTED_PROXIES`).
- **PR description:** updated to cover PL-048 and this work.

**What changed**
- **Migrations:**
  - 232 files: `UUID` → `CHAR(36)`, JSON/TEXT defaults in brackets, no `IF NOT EXISTS` on columns and keys;
  - CHECK constraints that later migrations widen are now named, and widened with `DROP CONSTRAINT` / `ADD CONSTRAINT`.
- **Upgrading old databases (`scripts/db-migrate.php`, `scripts/sql_functions.php`):**
  - `sql_uuid_columns_to_char()` converts every `uuid` column, dropping and re-adding the foreign keys around it;
  - `sql_name_column_checks()` renames MariaDB's column-named checks so later migrations can drop them;
  - a legacy checksum match is re-recorded, not reported as "EDITED";
  - the same for the AI database.
- **No-terminal installs:** `install.sql` now records every migration in `sys_migrations`, so a phpMyAdmin import followed by `db-migrate.php` runs nothing twice.
- **Architecture check:** rule 5 accepts a change to an applied migration only when its old checksum is in `legacy-checksums.tsv`.
- **App:**
  - every connection sets one SQL mode, so MySQL's `ONLY_FULL_GROUP_BY` no longer breaks learner pages;
  - `DB_SSL_CA` turns on verified TLS to the database;
  - `REDIS_URL` accepts `rediss://` and a user name;
  - `TRUSTED_PROXIES` makes `client_ip()` read `X-Forwarded-For` from a load balancer, used by rate limits, Turnstile and logs;
  - credential signatures now sort keys at every level, because MySQL's JSON reorders them. Old signatures still verify.
- **nginx (Docker):** private addresses are not rate-limited, so a local stack behind Docker's network no longer gets 429s.
- **CI:** a new `mysql` job migrates twice on MySQL 8.4, seeds the demo, and runs the smoke test and every sign-in journey.
- **Docs:**
  - `hosting-guide.md` rewritten: cPanel shared (Terminal or phpMyAdmin only), cPanel/WHM VPS, Ubuntu VPS (Ansible or by hand), AWS and Azure (one server or managed), and what was and wasn't tested; build map rows HG-06 to HG-08;
  - `deployment.md` §1, `local-setup.md` (the UUID workaround is no longer needed), `DATABASE.md`, `a0_saas_dev.md`, `.env.example`, the file plan, and regenerated docs.

**Verification**
- **Databases:** every migration and seed runs twice on MySQL 8.4 and MariaDB 10.4, 10.6 and 11.8. `install.sql` plus the reference seeds import into MySQL 8.4, and a migrate afterwards runs nothing.
- **Upgrades:** an old database with `UUID` columns (the demo, the Docker stack and the CI database) converts on migrate; 2,497 rows hashed before and after are identical, and every certificate still verifies.
- **MySQL 8.4 whole site:** smoke (75 URLs), all 41 sign-in journeys (645 checks) and every cron job pass.
- **MariaDB 11.8 (fresh, as CI):** lint, PHPUnit 852, architecture, scaffold, generated-doc checks, smoke and all sign-in journeys pass. The Docker stack and Apache smoke tests pass.
- **TLS:** a MySQL 8.4 server with its own CA: the connection is encrypted and the certificate is checked.
- **Not tested here:** a real cPanel account, WHM, AWS and Azure installs (build map HG-04). Code style and PHPStan could not be installed here, so CI checks them.

#### PL-048 — Close the open items from the security and QA checklist

**Prompt (verbatim):**

> now close the open items from the checklist

**Interpretation and assumptions**
- **"The open items":** the ☐ and ◐ rows listed in §18 of [security-qa-checklist.md](security-qa-checklist.md), plus the cheap ◐ rows C09, F04 and P09.
- **What can be closed from the repository:** code, configuration, infrastructure-as-code, runbooks and tests. Items that need an owner's account or console (GitHub settings, Cloudflare, servers, MFA) get everything written and tested, and §18 now lists them by who does them.
- **No third-party AI and no new paid services:** bot checks use a honeypot and minimum form time first. Cloudflare Turnstile switches on only when its keys are set.

**What changed**
- **Abuse and bots:**
  - **Rate limits:** shared across servers through Redis, else the new `sys_rate_limits` table (migration 236), else the session. nginx limits sign-in paths and all requests.
  - **Bot checks:** `bot_fields()` / `bot_check()` on register, login (email and phone), forgot password, contact and newsletter. Turnstile is shown after 3 failures.
  - **OTP:** limits per number per day, wrong codes per number per hour, and an allowed-countries list (`OTP_COUNTRIES`).
- **Code and data:**
  - **Architecture rule 6:** blocks `eval`, shell functions, backticks, unsafe `unserialize`, `extract($_…)` and the like (C09).
  - **CSV exports:** every export goes through `csv_put()` to block formula injection.
  - **Signed-in pages:** send `Cache-Control: no-store, private` (F04).
  - **Session cookie:** uses the `__Host-` prefix over HTTPS.
  - **Account erasure:** also removes payout accounts and KYC files.
  - **Bank-account changes:** email the educator (P09).
- **Operations:**
  - `scripts/cron.php` (lock, heartbeat to `sys_job_heartbeats`, migration 237);
  - `scripts/ops-check.php` with email alerts (`OPS_ALERT_EMAIL`);
  - `/healthz`;
  - retention purges for rate limits, logs and rejected KYC;
  - promtail config and Loki alert rules;
  - `scripts/load-test.php` plus k6 scenarios, and a recorded local baseline.
- **Database:** `scripts/db-grants.php` creates `iqs_app`, `iqs_migrator` and `iqs_report_ro` with per-table rights, TLS required and accounts locked. The audit log is insert-only for the app, and secret tables are hidden from reporting.
- **Infrastructure:**
  - nginx: Cloudflare real-IP, a TLS snippet and rate limits;
  - production PHP-FPM ini;
  - Ansible: bastion-only SSH, admin users and leavers, fail2ban, automatic updates, sysctl, ufw from Cloudflare ranges, cron through `cron.php`;
  - Terraform `security.tf`: WAF, rate limits, TLS, origin pulls, SPF/DKIM/DMARC/CAA.
- **Repository:**
  - the CI static job (PHPStan, php-cs-fixer) now blocks;
  - a new gitleaks `secrets` job and `.gitleaks.toml`;
  - Dependabot;
  - runbooks `production-access.md` and `repo-protection.md`.
- **Dashboard pages:** `dashboard_page()` now runs the page body before the layout, so a page can still send a 404 or headers (CI's server has output buffering off; it caught `/teach/class` failing to send its 404 to a teacher from another school).
- **Docs:**
  - checklist statuses: ✅ 101 → 118, ◐ 57 → 64, ☐ 26 → 2;
  - §18 rewritten as 13 owner actions;
  - observability, cost-and-capacity, `.env.example`, Terraform README, file plan, changelog, regenerated docs.

**Verification**
- **Unit and feature tests:** PHPUnit 848 tests (new `OpsFunctionsTest`, `HealthzPageTest`; more `SecurityFunctionsTest` and `AuthFunctionsTest` cases). Lint and architecture checks pass.
- **Auth journeys:** all 41 pass (645 checks). Journey 39 checks the bank-change email. The new journey 41 checks tenant isolation: another parent, teacher, school and tutor are each refused data that isn't theirs, and signed-in pages send `no-store`.
- **Other suites:** smoke (75 URLs), E2E (17) and generated-doc checks pass.
- **Infrastructure checks:**
  - `nginx -t` passes for the site config and the TLS snippet;
  - Ansible and promtail YAML parse;
  - gitleaks finds nothing in the full history;
  - the grants were tested on MariaDB, and the smoke test passes signed in to the database as `iqs_app`.
- **Load baseline:** 1,314 requests/s; p50 13 ms, p95 28 ms, p99 37 ms; 0 errors.
- **Unbuffered server:** the auth journeys, smoke test and E2E were also run against `php -S` with output buffering off, as in CI; all pass.
- **CI:** the blocking static job (PHPStan, php-cs-fixer) and the gitleaks job pass.
- **Not run here:** PHPStan and php-cs-fixer (the download was blocked; CI's blocking static job runs them). Terraform and k6 (not installed).

#### PL-047 — Developer hub; demo details for developers only; full security and QA checklist

**Prompt (verbatim):**

> Keep all demo info and content closed for only the developers ( not in the readme now open link ) - add a dev page to link into the sign in page without obvious position to all users for access to demo info and other dev quick info.
>
>
> Now write the full security and QA checklist for this kind of saas ( code based, user role-scope based,  devop based, ops based, admin based and attack or exploit based as well as all other sections )

**Interpretation and assumptions**
- **"Closed for only the developers":**
  - the README no longer lists demo accounts or the password, or links the demo doc;
  - the sign-in page no longer shows demo role buttons;
  - the in-app demo bar appears only in sessions started by a demo sign-in.
- **"A dev page … without obvious position":** a small, muted **Developers** link at the bottom of the sign-in page opens `/dev`. It exists only where demo sign-in exists (local and staging), never in production. Staging also needs a developer key, so that a staging URL alone doesn't open it.
- **"Other dev quick info":** demo credentials, walkthroughs, facts about the machine, commands, tools and the developer docs.
- **Checklist:** one document with IDs, how to verify, and an honest status for each item, built from what the code does today. It doesn't repeat security.md; it links to it.

**What changed**
- **Developer hub** (`public/dev/index.php`, `lang/en/dev.php`): role buttons, demo credentials, walkthroughs, environment facts, commands, tools, developer docs.
  - **The key:** `DEV_ACCESS_KEY` (16+ characters) is required on staging, or wherever it is set.
  - **Unlocking:** 5 tries per 15 minutes, every attempt audited. A correct key sets a signed HttpOnly cookie for 12 hours (`dev_access_ok()`, `dev_unlock()`), and the hub can lock again.
  - **Without a key:** staging keeps `/dev` and `/dev/login` closed.
- **`/dev/login`** sends anyone without developer access to `/dev`. `demo_quick_login()` checks developer access.
- **Sign-in page:** the demo panel is replaced by the quiet link.
- **Other edits:** `.dl-grid` style; `robots.txt` disallows `/dev`; README demo section replaced by one line, and the demo-accounts row removed; developers-only notes in demo-accounts, local-setup and auth-guide; `.env.example`; changelog.
- **New doc:** [security-qa-checklist.md](security-qa-checklist.md) with 18 sections:
  - code, sign-in, 16 role scopes;
  - children and privacy, payments, data, APIs, browser;
  - DevOps, infrastructure, operations, admin console;
  - 25 attacks, AI, functional QA, accessibility and performance;
  - a schedule, and the open items to close before launch.

**Verification**
- **Feature tests:** `Dev_IndexPageTest` checks that `/dev` is absent in production, closed on staging without a key, and asks for the key before showing anything. It also checks that the sign-in page has the link and no demo details. `Dev_LoginPageTest` adds the staging key cases. Unit test: `DevAccessTest`.
- **Auth journeys:** journey 35 checks the sign-in page has only the quiet link, the hub has the buttons and credentials, and a normal sign-in never shows the demo bar.
- **Staging check:** a manual run as staging with a key: the link is shown; `/dev/login` redirects; the unlock form shows no password; a wrong key is refused; the right key sets an HttpOnly cookie and opens the hub and `/dev/login`.
- **Other checks:** lint, PHPUnit (836), architecture, generated docs, smoke (75 URLs), all 40 auth journeys, E2E (17) and accessibility pass.

#### PL-046 — Tutor KYC before payouts; eTutoring add-on price list, tiered shares and the payout guide

**Prompt (verbatim):**

> add tutor KYC verification for payouts and then  a clear payout computation guide For eTutor payout calculation —------------- 
> Ideal tutor rating per class cohort ( 5-20 students )
>
>       Tutor level        |   Tier 3.     Tier 2.        Tier 1 
> Max student —-----|      14          16               20
>  Own & tutor stud  |     40%        45%.           50% 
> Assigned Student  |    30%        35%.           40%
> Only register stud. |    7&10%    9 & 12%    11 & 14%       First 2 months only
>
> Note - 
> eTutoring Addon service (editable pricing in backend ) 
> A. Class cohort /month
> Jr elem = 10k    ,  mid elem = 12k    ,  Sr elem = 12k
> jr high = 15k     ,   Sr high = 15k       ,   A’level = 20k      
>
> BONUS PAYOUT : additional 50% every to 5th month payout for +70% aggregate parents rating.
>
> B. PRIVATE/SPECIAL Class/month
> Private online class elem 40k & high sch 60k
> For special kids ( additional 20k per month )
>
> ( This eTutoring Addon service  can be combined with any of the main subscription plan - from  free subscript, or any other regular plan )  as both are independent

**Interpretation and assumptions**
- **Tiers:** Tier 1 = platinum, Tier 2 = gold, Tier 3 = silver or not yet ranked (the EdNet marketplace tier).
- **"Own":** the learner joined through the teaching educator's eTutor link, or the family signed up through it. **"Assigned":** the family chose the class from IQSkool's catalogue.
- **"7&10%":** an educator who registered the learner but doesn't teach them earns 7% of the main plan and 10% of the eTutoring add-on (9/12% at Tier 2, 11/14% at Tier 1), for the learner's first 2 paid months of each.
- **Bonus:** every 5th month an educator has eTutoring payouts, if parents' ratings over those 5 months average at least 70% (3.5 of 5 stars, at least 3 ratings), a bonus of 50% of that month's eTutoring payouts, paid from IQSkool's revenue.
- **Private and special classes** take one learner; special needs is the private price + ₦20,000; they use the same shares as cohorts. The 5-learner minimum is guidance (shown on the hub), not a block.
- **KYC:** a manual review by finance (legal name, date of birth, government ID and a photo), plus a match between the bank account name and the legal name. Automatic NIN/BVN lookups are left for a chosen provider (D-18).
- All prices, shares, caps and months are editable by admins; places keep the terms they were bought under.

**What changed**
- **Pricing and shares** (`includes/etutor_pay_functions.php`, migrations 228–234, reference seed `etutor_pricing.sql`): price list by level band and class kind; tier rates; origin, tier and shares locked per place; registering-educator credits per learner and product; monthly ratings; fifth-month bonus. `etutor_run_payouts()` now also pays the registering educator's add-on share and runs the bonus; plan referral shares use the register plan share for the first 2 months.
- **KYC** (`includes/kyc_functions.php`, migration 235): submit with an encrypted ID number and encrypted document outside the web root; finance review with audited downloads, no self-review, reasons for rejections; `payouts_send()` skips anyone not payable. The test-mode bank lookup returns the KYC legal name.
- **Pages:** `/admin/etutor-pricing`, `/finance/kyc`; a shared *Get paid* partial (identity check and bank account) on `/tutor/payouts` and `/teach/etutor`; the eTutor hub shows tier, class sizes and earnings per band; parents get a class catalogue and monthly ratings on `/parent/etutoring`. Admin's sidebar gains a **Money** section. 5 new handlers.
- **Docs:** new [etutor-payouts.md](etutor-payouts.md) (prices, tiers, origins, formulas, six worked examples, bonus, KYC, rounding, decisions to confirm); paystack-integration.md §8a; billing.md (BL-21 done, BL-26); demo-accounts walkthroughs D11–D15; changelog; `.env.example` (`KYC_REQUIRED`); `storage/private/` is git-ignored.

**Verification**
- **Unit tests:** `EtutorPayFunctionsTest` (seed matches the brief's table and prices, exact monthly split, bonus rule, bands) and `KycFunctionsTest` (ID formats, name matching including accents, document rules).
- **Auth journeys:** journey 33 updated for banded pricing and the register plan share; journey 39 now covers KYC (blocked payout, bad ID refused, encrypted storage, finance download and verify, then paid); new journey 40 covers admin pricing edits and limits, tier caps, private and special prices, catalogue subscribe as assigned, monthly payout and registering share, ratings and the bonus. All pass.
- **Other checks:** lint, PHPUnit (830), architecture, generated-doc checks, smoke (75 URLs) and E2E (17) pass. The new pages were added to the accessibility run.

#### PL-045 — Tutoring escrow, premium mentoring, Paystack and payout guide, demo-accounts doc

**Prompt (verbatim):**

> Escrow for tutoring as they register students across classes but take assigned classes. Put the demo login steps and options in the right doc file also . Also add the full paystack gateway integration guide for full payment operations and the ideal option to manage the escrow payout if paystack can not do it ( kuda or any options ). Also add mentoring subscription session for special students or special mentoring or tutoring classes at higher rate per hour billing ( only for approved top tier tutors in ednet ).

**Interpretation and assumptions**
- **"Escrow for tutoring":** families prepay for many classes, but tutors should be paid only for the classes they actually teach. So every tutoring payment (live booking, eTutor class, mentoring) is held, and each delivered class releases its share after a dispute window. Undelivered classes are refunded.
- **Paystack has no escrow product,** so the escrow is IQSkool's own ledger. Money stays in the IQSkool Paystack balance until a payout is sent.
- **"If Paystack can not do it (Kuda or any options)":** payouts are sent through a switchable provider: Paystack Transfers (the default), Kuda Business API, or a bank file. The guide compares five options and recommends one.
- **"Demo login steps … in the right doc file":** a new `docs/demo-accounts.md`, linked from README, local-setup and auth-guide.
- **"Mentoring … only for approved top tier tutors":** platinum or gold tutors only (by EdNet eligibility tier), and an admin must approve each mentor. Billing is per hour, at a higher rate band than ordinary tutoring.

**What changed**
- **Escrow** (`includes/escrow_functions.php`, migrations 219–220):
  - Holds per booking, eTutor subscription or mentoring subscription. The unit is a session, a lesson or a minute.
  - Releases after `ESCROW_DISPUTE_HOURS` (48); families raise a problem and finance releases or refunds; holds can be frozen.
  - Cumulative rounding keeps the amounts exact. Ledger accounts: `escrow:held`, `payable:tutors`, `payable:refunds`.
  - `scripts/escrow-run.php` runs hourly (ansible cron, deployment DP-18).
  - Live bookings, tutoring sessions and eTutor monthly runs now go through escrow. Legacy eTutor subscriptions keep the old path.
- **Payouts** (migrations 221–222):
  - Educator bank accounts are verified by name enquiry and the number is stored encrypted.
  - Finance approves and a different person sends (two-person rule). Admins now have **Payouts to send** in their menu.
  - Paystack Transfers and recipients, a new Kuda adapter (`includes/payments/kuda_functions.php`), and a bank-file CSV.
  - Transfer webhooks (`transfer.success`, `transfer.failed`, `transfer.reversed`) are handled.
- **Mentoring** (`includes/mentoring_functions.php`, migrations 223–227):
  - Mentor applications and admin review (`/admin/mentors`); programmes by audience (special needs, gifted, exam-intensive, career, study skills).
  - ₦8,000–₦60,000 an hour; 2–12 hours a month for 1 or 3 months; platform fee 15% (platinum) or 20% (gold).
  - Checkout type `mentoring`. Sessions are capped at the hours bought and release their minutes on completion.
- **Pages:** `/parent/escrow`, `/parent/mentoring`, `/tutor/mentoring`, `/finance/escrow`, `/admin/mentors`; `/tutor/payouts` and `/finance/payouts` rewritten. There are 11 new handlers.
- **Docs:**
  - New: `docs/demo-accounts.md` (three ways to sign in, all accounts, children, demo payments, walkthroughs D1–D10) and `docs/paystack-integration.md` (money flow, keys, checkout, webhooks, refunds, reconciliation, disputes, transfers, escrow payout options A–E with a recommendation, Kuda setup, go-live checklist).
  - Updated: billing.md §9e–9g, BL-24 and BL-25; changelog; deployment; `.env.example`.
- **Demo data:** `tutoring_samples_escrow.sql` holds the demo booking in escrow with released and releasing classes. Amina (tutor@demo) is an approved mentor with two programmes.

**Verification**
- **Unit tests:** `EscrowFunctionsTest` and `MentoringFunctionsTest` (exact splits, fee bands, eligibility).
- **Auth journeys:** journeys 13, 14 and 33 were updated for escrow. The new journey 39 covers a dispute, mentoring subscribe and pay, the session hour cap, releasing minutes, a bank account, the escrow run and ledger balance, a refund decision, approval, the two-person send, idempotent transfer results, and mentor review. All pass.
- **Other checks:** lint, PHPUnit (818), architecture, generated-doc checks, smoke (75 URLs) and E2E (17) pass. The new pages were added to the accessibility run.

#### PL-044 — Classic sidebar, one-click demo roles, sign-up without a wait

**Prompt (verbatim):**

> Now ensure the sidebar menu is classic and easy to use with standard links ideal for clear usage in a premium saas for edtech. Also ensure the demo login work properly to test the app as student as tutor as admin without much stress in this dev stage as the real auth still stands as well. Ensure reg is seem less to give the highest onboarding rate without loosing anyone to registration hastle

**Interpretation and assumptions**
- **"Classic" sidebar:** short labelled sections with one link per area, which is the usual premium SaaS pattern. Sub-pages show only inside the area you are in. Account pages move to the avatar menu. Settings, Help and Sign out sit at the bottom.
- **"Demo login without much stress":** one click per role from the sign-in page and from inside the app. It is only on local and staging machines, and the real email/password, phone and social sign-in stay as they are.
- **"Seamless registration":** remove every step that loses people (the second password, the terms box, waiting for the email before using the app). Keep the safety rules that matter: guardian approval for under-18s, and a confirmed email before money or a child's account is involved.

**What changed**
- **Sidebar:** `dashboard_nav()` builds sections with sub-links from page paths. `dashboard_account_nav()` feeds the account menu. The sidebar template, CSS and JS were rewritten (no collapsible groups); there is a new settings icon.
- **Demo sign-in:**
  - `DEMO_QUICK_ROLES` holds the six roles. `templates/partials/demo-bar.php` renders them as a panel on `/login` and as a slim dropdown bar on every dashboard.
  - Both post to `/dev/login`, which keeps its rules: demo accounts only, never in production.
- **Sign-up:**
  - One password field with Show. Pressing Create account accepts the terms.
  - `config auth.verify_email_before_use` is off by default. Adults are signed straight in and a confirm-email banner resends the link.
  - `require_confirmed_email()` protects checkout and adding a child. Under-18 students' guardians are emailed at once.
  - The verification link returns to the dashboard when the person is already signed in.
  - Support's resend works for any unconfirmed email.

**Verification**
- **Unit tests:** a new sidebar test covers one link per area, sub-links, sections of at most 8 links, and account pages kept out of the sidebar.
- **Auth journeys:** these cover straight-in sign-up, the banner, a blocked add-child and checkout, the link back to the dashboard, the guardian emailed at once, the role buttons on `/login`, and role switching from the in-app bar (student → tutor → admin → parent → teacher → school).
- **E2E:** the sign-up journey uses Show and goes straight in.
- **Other checks:** smoke, E2E (17), accessibility, lint, architecture and the generated-doc checks.

#### PL-043 — MindGames in five sections: Chess, Word Duel, IQ Ninja, League, Olympiad

**Prompt (verbatim):**

> now add scrabble to mindgames to Have chess, scrabble, IQ ninja (Q-Maths Quest, Q-Code Quest, word tiles, Word Grid and Q-Lang), League (weekly tournament and the Olympiad (annual and Special Competitions )

**Interpretation and assumptions**
- "Scrabble" is a trademarked game with its own name, board and bonus layout, so it can't be copied (see PL-036 and CR-10). The two-player word board game the request asks for is **Word Duel**: IQSkool's own game against the computer, with its own bonus squares. The name can be changed easily.
- The hub is laid out as asked: Chess · Word Duel · IQ Ninja (Q-Maths Quest, Q-Code Quest, word tiles, Word Grid, Q-Lang) · League (the Weekly Cup tournament, plus the weekly XP leagues) · Olympiad.
- "Olympiad (annual and Special Competitions)": the annual Olympiad is the season's qualifier rounds and final. Special competitions are a new contest kind for special days and events. Daily, weekly and monthly contests stay as practice rounds.

**What changed**
- **Word Duel (Pro):** `includes/games/wordduel_functions.php`, `/play/wordduel` and `/handlers/wordduel-play`.
  - It uses Word Grid's rules on an 11 × 11 board, plus double-letter and double-word squares (symmetric, counted only under new tiles) and ten rounds.
  - The computer lists every legal move on the server and plays the best (hard), middle (medium) or lowest (easy) one.
  - Learners can swap tiles or resign. The page shows a win, loss and draw record and recent duels.
  - Migrations 216–217.
- **Hub:** `/play` is in five sections, with a jump list at the top.
- **Olympiad:** the contest kind `special` (migration 218). `/learn/olympiad` lists contests as the annual Olympiad, special competitions and practice rounds. Demo data adds an annual qualifier and two Independence Day specials.
- **Registered in:** dashboards.json, the file plan and the backend page list. Docs updated: progress, changelog, a0_dev, ARCHITECTURE §8.5.2 and the words README.

**Verification**
- Unit tests: `WordduelFunctionsTest` covers bonus symmetry, deals, legal best-first computer moves, bonus scoring, levels, results and Olympiad groups. All 798 tests pass (33 placeholders incomplete, as before).
- Journey 38 in auth-smoke covers the hub section order and contents, starting a duel, a rejected word, a legal word scored with the computer's reply, resigning as a loss, other learners' duels being refused, and the Olympiad groups.
- Other checks: smoke, E2E (17) and the accessibility check (now including /play/wordduel with a live board); lint, architecture and generated-doc checks; migrations run twice on a fresh database.

#### PL-042 — Show the updated progress content in the chat

**Prompt (verbatim):**

> now write the progress content here

**Interpretation and assumptions**
- Same as PL-040: "here" means the chat reply. The reply gives the current [progress.md](./progress.md) after PL-041 (916 StudyMate topics, all 20 EdNet courses), without the demo sign-in section, plus a short status of PL-041's checks.

**What changed**
- No content changed. The functionality summary was regenerated from a fresh database (EdNet: 20 of 20 live) because CI's generated-doc check failed on the earlier PL-041 pushes.

**Verification**
- Figures checked against [content-tracker.md](./content-tracker.md): 916 of 916 topics, 4,580 practice questions; 513 TechKids and 246 EdNet quiz questions.

---

#### PL-041 — Finish the EdNet courses and give every StudyMate subject at least 24 topics

**Prompt (verbatim):**

> Now write the remaining EdNet courses with all their contents then make the studymate have at least 24 topics in each subject to cover all topic areas.

**Interpretation and assumptions**
- "Remaining EdNet courses" are the three that were only described: AI in the Classroom, Differentiated Instruction and Teaching Coding. Each got full modules (key points, an activity and a quiz), so all 20 courses are complete: 82 modules, 246 quiz questions.
- "At least 24 topics in each subject" applies to all 38 StudyMate subjects at every level. New topics fill syllabus areas the existing ones did not cover (Nigerian NERDC/WAEC/NECO and A-Level specifications), rather than splitting old topics.
- Every new topic meets the existing "complete" bar: a lesson with two sections, a worked example, key points and 5 practice questions with hints and explanations.
- Elementary subjects stay in their three class groups, with 8 topics in each group (24 per subject).
- Children's content contains no shopping or affiliate links. Literature topics discuss set texts without reproducing them.

**What changed**
- StudyMate: 269 → 916 topics (Elementary 168, Middle School 216, High School 340, A-Level 192) and 1,345 → 4,580 practice questions. Every subject has 24–26 topics.
- EdNet: 17 → 20 complete courses.
- Tests that assumed fixed topic counts now read them from the content (mastery percentage unit test; the "of 8 mastered" Elementary group check in the auth journeys).
- Docs: progress.md, changelog.md, content-tracker.md (generated), saas-review.md, a0_dev.md, README.md.

**Verification**
- `composer content` validates all 38 subjects; PHPUnit 790 tests pass; lint, architecture and generated-doc checks pass; smoke test (75 URLs), auth journeys, Playwright E2E (17) and the accessibility check run against the reseeded demo site.

---

#### PL-040 — Show the progress content in the chat

**Prompt (verbatim):**

> Now write the progress content Here

**Interpretation and assumptions**
- "Here" means in the chat reply, so the user can read the progress summary without opening the repository.
- The reply is the current text of [progress.md](./progress.md), after PL-039's updates (all 38 StudyMate subjects and all 23 TechKids courses complete), without the demo sign-in section, which is about trying the app rather than progress. No file content changed.

**Verification**
- Figures checked against [content-tracker.md](./content-tracker.md) (269 of 269 topics, 1,345 practice questions; 513 TechKids and 204 EdNet quiz questions).

#### PL-039 — A-Level subjects in full; every subject in each Elementary class group

**Prompt (verbatim):**

> now write the A-Level subjects with all their contents. Add all subjects to each group of the elementary studymate

**Interpretation and assumptions**
- **A-Level:** all 8 subjects are now complete, following each subject's existing topic outline (47 topics).
  - Each topic has a lesson with sections, a worked example and key points, plus 5 practice questions with hints and explanations: 235 questions in total.
  - The subjects are Mathematics, Further Mathematics, Physics, Chemistry, Biology, Computer Science, Economics and English Literature.
  - Content follows the common Cambridge and UK A-Level specifications, with Nigerian examples where they fit (Economics, Literature).
  - All 38 StudyMate subjects are now complete: 269 topics and 1,345 questions.
- **A-Level mock:** ExamPrep builds mocks from subjects that have lessons, so the A-Level mock switched on by itself (80 questions from 8 subjects). IGCSE, SAT and post-UTME still need their own subject mapping.
- **"Add all subjects to each group":** each class group is a view that shows every Elementary subject, rather than a separate copy of each subject.
  - **StudyMate page:** Elementary has a tab per group (Primary 1–2, 3–4, 5–6) and a whole-subject tab.
  - **Default tab:** the learner's own group.
  - **Each group tab:** all 7 subjects, with that group's topics, how many are mastered, a link to the group on the subject page, and a gap check.
- **More depth per group:** eleven new topics give every subject at least 3 topics in each group (previously at least 2). There are now 67 Elementary topics: 21 in P1–2, 23 in P3–4 and 23 in P5–6.
- **Tests that assumed outline content:**
  - **Author-studio journey:** with no outline topics left, it now writes a reviewed new version of a topic no author has touched yet.
  - **StudyMate list journey:** now checks that every level shows full lessons.

**Verification**
- PHPUnit (790), including:
  - every subject is full;
  - at least 3 topics in each class group;
  - A-Level mocks are live.
- Content validation.
- All journeys pass, including new checks for the class-group tabs.
- Smoke tests and Playwright (17).
- Accessibility on 582 page views, including the group tab, the A-Level list and an A-Level lesson.
- The architecture check, lint and every generated-doc check.

#### PL-038 — The remaining TechKids courses; Elementary class groups for closing curriculum gaps

**Prompt (verbatim):**

> Now can you write the remaining  techkids  courses with all their contents then make the elementary 1&2, 3&4, 5&6 categories for efficient reliable curriculum gap closeup in the studymate

**Interpretation and assumptions**
- **TechKids:** the six remaining courses are complete — AI Engineering, Business Intelligence, Cloud Computing, IoT and Robotics, System Administration and Web3.
  - Each module has lessons (with code where useful), a challenge with a success check, and a 3-question quiz.
  - All 23 courses are now complete: 171 modules, 513 quiz questions.
  - **Safety rules in the content:**
    - **AI:** self-hosted models only; no third-party AI APIs.
    - **Web3:** test networks only; no real money; under-18s never trade.
    - **IoT:** simulator first; low-voltage power only.
- **"Elementary 1&2, 3&4, 5&6 categories":** read as class groups Primary 1–2, 3–4 and 5–6 inside each Elementary subject, not three separate levels. Separate levels would have repeated every subject three times.
  - **Content:** every topic has a `stage`. Nine new topics fill the youngest and oldest groups, so every subject has at least 2 topics per group.
  - **Learner's group:** worked out from age (Primary 1 at about 6).
- **"Efficient reliable curriculum gap closeup":** a gap check for each class group.
  - **Questions:** up to 3 from each earlier group and one from every topic of the chosen group.
  - **Roadmap order:** topics missed from earlier groups come first, then every topic of the chosen group. Earlier topics answered right or not tested are left out, and later groups are not included.
  - **Reuse:** it reuses the placement test, the marking and the roadmap builder (F-36). The only new database field is `sm_roadmaps.stage` (migration 215).
- **Free plan:** the taster now opens the first topic of each class group, so a Primary 5 learner on Free can try their own class.

**Verification**
- PHPUnit (790), including class-group and gap-check tests, and content validation (every Elementary subject has every group, in order).
- Journey section 37: a gap check, the roadmap starting with an earlier-class gap, and a single-group roadmap. All other journeys pass too.
- Smoke tests, Playwright and accessibility (including the gap-check and grouped subject pages).
- The architecture check, lint and every generated-doc check.

#### PL-037 — More course content for real use

**Prompt (verbatim):**

> Now add more courses content to ensure more content are available for the app to be more ready for use

**Interpretation and assumptions**
- **Most valuable gaps first:** I finished High School, which is the largest exam audience (WAEC, NECO, JAMB). Then I wrote the most-requested Elite and Genius TechKids courses.
- **StudyMate:** Further Mathematics, Literature in English, Geography, Agricultural Science and Financial Accounting.
  - Each topic has a lesson with sections, a worked example and key points, plus 5 practice questions with hints and explanations.
  - All 14 High School subjects are now complete: 30 of 38 subjects and 1,010 questions in total.
  - Literature points learners to the current exam set-text list rather than naming texts that change each year.
- **TechKids:** Java, Game Development, Mobile App Development, Computer Networking, Cybersecurity and Data Science.
  - Each module has lessons (with code where useful), a challenge with a success check, and a 3-question quiz. That makes 17 of 23 courses and 375 quiz questions.
  - Safety notes are part of the lessons: written permission and the Nigerian Cybercrimes Act in Cybersecurity, the Data Protection Act 2023 in Data Science, and parental permission before publishing apps and games.
- **Mocks:** they grew automatically from the new subjects — WAEC and NECO 140 questions, JAMB 120.
- **Tests:** tests that used a High School subject or Java as an example of unwritten content now use A-Level Physics and Web3.

**Verification**
- Content validation and PHPUnit (788 tests).
- Journeys, smoke tests, Playwright and accessibility.
- The architecture check, lint and every generated-doc check.

#### PL-036 — More High School subjects and Pro courses; a word board game; the Weekly Cup

**Prompt (verbatim):**

> add more High School subjects and the remaining Pro courses. Then add scrabble also to the mindgames then make league tournament a major feature for weekly tournament

**Interpretation and assumptions**
- **More High School subjects:** Physics, Chemistry, Economics, Government and Computer Science are complete, each topic with a lesson and 5 practice questions with hints. High School is now 9 of 14.
- **Remaining Pro courses:** Business Development, Media Production and Project Management, so every Pro course is complete.
- **"Scrabble":** Scrabble is a trademarked game with its own board, premium squares and tile values, and copying it isn't allowed. So the request became **Word Grid**, IQSkool's own board word game in the same family:
  - an 11 × 11 board with no premium squares;
  - IQSkool letter values and a tile mix taken from the reviewed word list;
  - every word, including any formed sideways, checked on the server;
  - an 8-turn game with a bonus for using all seven tiles;
  - unlimited practice games, plus one weekly Cup board with the same tiles for everyone in an age group.
- **League tournament as a major weekly feature:** the Tournaments page became the **Weekly Cup**.
  - **Events:** three per week for each age group — the Q-Maths sprint, the Word Grid cup board and chess puzzles.
  - **Standings:** combined, first names only; ages 5–7 see only themselves.
  - **Prizes:** at week close the top three win gold, silver and bronze with bonus XP. Results and history are stored, and the close runs nightly and on the page.
  - **Placement:** it is a lead feature next to the Olympiad on the MindGames hub and in the menu. XP leagues stay alongside it.
- New migrations: 212–214.

**Verification:**
- Content validation and PHPUnit, including new Word Grid rule tests.
- Journey section 36: practice game, legal and illegal moves, the Cup board, standings, week close with awards.
- Playwright, smoke tests and accessibility.
- The architecture check, lint and every generated-doc check.

#### PL-035 — Show the progress doc

**Prompt (verbatim):**

> Now write out the progress doc content here

**Interpretation and assumptions**
- Answer only, with no code changes: the reply is the current content of `docs/progress.md`, word for word.

**Verification:** printed from the file on the branch.

#### PL-034 — Course and subject list; one-click demo sign-in; Paystack demo families

**Prompt (verbatim):**

> Add the simple list of the course and subjects to the progress md file then ensure there is a sample quick login for all user without restrictions as obtained in the real authentication. Also add the paystack demo for 2 unique sample users . Then update the progress md file and all other docs

**Interpretation and assumptions**
- **Simple list:** `docs/progress.md` gets a plain list of every StudyMate subject by level, every TechKids course by plan, every EdNet course, the mocks and the games, each marked complete or described. It was built from the content files.
- **Quick login "without restrictions as in real authentication":**
  - `/dev/login` signs in as any demo account in one click, skipping the password and the staff two-step code.
  - The resulting session is identical to a real sign-in, so the same dashboards, roles and permissions apply. Roles, consent and plan gates are deliberately kept, because removing them would make the demo misrepresent the product.
  - **Safety:** it accepts only `@demo.iqskool.com` accounts and demo children. It is on by default only on local machines, opt-in on staging, and impossible in production.
- **Paystack demo for 2 unique users:**
  - Two new demo parents, each with one child on the Free plan: Chioma Okafor with Ebuka, and Ibrahim Bello with Fatima.
  - One button signs the parent in and opens a Pro checkout. It completes in the local test checkout, or in Paystack test mode with an `sk_test_` key (test card documented).
- **Docs:** progress.md, local-setup §5, README, roles.md, changelog, a0_dev and this log.

**Verification:**
- PHPUnit, including a new page test proving `/dev/login` is a 404 in production even with the switch on.
- Journey section 35: every demo account signs in with one click and opens its home, staff without a code; non-demo accounts are refused; both families pay.
- Playwright, smoke tests and accessibility.
- The architecture check, lint and every generated-doc check.

#### PL-033 — PR description updated; more courses and subjects

**Prompt (verbatim):**

> yes, update the PR description . Then ensure you add more courses and subjects for the content scope to increase for more reliable usage even at the current dev stage

**Interpretation and assumptions**
- **PR description:** rewritten to cover everything since Stage 3: content, eTutor, IQSkool Academy classes, the Olympiad inside MindGames, and the CI time limits.
- **More content for reliable use now:**
  - The remaining 4 Middle School subjects (Basic Technology, Business Studies, French, Social Studies), so every Middle School subject is complete.
  - The four most-taken High School exam subjects (Mathematics, English Language, Biology, Civic Education).
  - Two more Pro TechKids courses (App Design, Digital Marketing).
  - Each topic has a lesson and 5 practice questions with hints; each module has lessons, a challenge and a quiz.
  - Answer positions are spread across options so they can't be guessed.
- **Bug found:** High School subjects never fed WAEC, NECO or JAMB mocks, because exam names and subject labels were spelled differently. Matching now ignores punctuation, and mock-size tests read the size from the blueprint, so adding content no longer breaks them.

**Verification:**
- Content validation and PHPUnit.
- PHP journeys, Playwright and smoke tests.
- Accessibility, the architecture check, lint and every generated-doc check.

#### PL-032 — Direct plans kept, IQSkool Academy default classes, no repeated features, Olympiad inside MindGames

**Prompt (verbatim):**

> ensure direct subscription for all plans is still available for regular smartkids that are not interested in eTutor. then ensure these students are in default classromms based on their subscription tier for all self-paced services and other things (assuming iqskool lead tutor wiill be their virtual tutor ) . then avoid over bloated featres or repeat of features.
>
> Add olympiad as a major feature in the mindgame and not just a stand alone

**Interpretation and assumptions**
- **Direct subscription:**
  - Nothing about eTutor is required to buy a plan: `/pricing` and checkout sell every plan to any family.
  - A new journey section checks a family with no link: the plan is granted and no referral is paid.
- **Default classrooms:**
  - "IQSkool Academy" is a platform organisation with one class per plan tier and StudyMate level: 4 tiers × 3 levels = 12. Learners are placed by age band, and no band maps to A-Level, so A-Level classes would sit empty and were left out.
  - A learner is in their Academy class only when no school class or eTutor educator teaches them. Moves happen on adding a child, paying for a plan, and joining or leaving an educator, on the learner's home page, and nightly (so a plan that ends moves them back to Free).
- **Lead tutor (virtual tutor):** `config app.lead_tutor_email` names the IQSkool lead tutor, who teaches every Academy class. The demo stand-in is `leadtutor@demo.iqskool.com`. They use the existing class tools (assignments, progress), so no new pages were added.
- **Avoid bloat and repeats** (reviewed in efficiency-and-qa.md, F-30 to F-34):
  - Academy classes reuse ordinary classes.
  - Live lessons are merged into one list on the learner home, with one join rule.
  - The marketplace and eTutor stay separate but share helpers and billing.
  - The stale "coming" copy on the MindGames hub is fixed.
- **Olympiad inside MindGames:**
  - It is no longer a separate top-level module (header, footer and home cards).
  - The MindGames hub leads with it, the MindGames page has an Olympiad section, `/olympiad` shows "MindGames ›", and the learner menu groups them as MindGames.
  - URLs are unchanged.

**Verification:**
- PHPUnit.
- PHP journeys, including new section 34 (direct plan, Academy classes, lead tutor, eTutor in and out, MindGames).
- Playwright, smoke tests and accessibility.
- The architecture check, lint and every generated-doc check.
- Seeds re-run on both databases.

#### PL-031 — eTutor in EdNet: registration links, direct eTutoring and a live classroom per month

**Prompt (verbatim):**

> Now add eTutor as a main feature to ednet. This will allow an educator share reg link with students to onboard them into any of the plans to use the study mate and other features. Then add a live classroom mgt feature to handle each eTutors lesson per month @ direct etutoring subscription.

**Interpretation and assumptions**
- "eTutor as a main feature of EdNet" = a new eTutor section in the teacher and tutor dashboards (`/teach/etutor`), open to both roles.
- **Registration link:**
  - The educator makes links: an optional label, plan, class, use limit and expiry. Sharing one opens `/etutor/join?code=…`.
  - Visitors sign up as a parent or a student aged 13–18, or sign in. Under-13s join through a parent's account, as everywhere else.
  - The adult chooses the learner and joins the educator, then goes to checkout for the suggested plan or class.
  - Joined learners count as the educator's students: the educator gets the same view of progress as a tutor with a booking, still gated by consent.
- **Onboarding into any plan:** the link can suggest any plan. As an incentive (an assumption), the educator earns 10% of plans the family buys in its first year. The fee and share are config values, with decision D-22 added.
- **Direct eTutoring subscription:** the educator's own classes. Each has a monthly price, a fixed number of live lessons a month, a lesson length, a class size and a meeting room; families prepay 1, 3 or 6 months through the existing checkout, with a new line type.
- **Live classroom management per month:**
  - A month view per class shows lessons promised, scheduled and delivered. The educator can't schedule more than the class promises; cancelling frees a slot.
  - The educator starts a lesson, and learners join the room from IQSkool while it is live (the join time is recorded). The educator marks attendance and completes the lesson with notes and homework that families see.
  - A monthly payout run pays educators for the lessons delivered. Lessons not delivered are logged as refunds due for finance (refund or credit is part of D-22).
- **Video:** the room is the educator's own https meeting link. A built-in room waits for the realtime server (step 2.2).
- **Safeguarding (SG-12):** a class can open to families only after the educator completes Safeguarding Essentials.

**Verification:**
- PHPUnit with a new unit test and the join page test.
- A 30-check eTutor journey section (§33).
- Playwright: 17 runs, including the new eTutor journey.
- Smoke tests, accessibility (561 page views, now including the eTutor pages), the architecture check, lint and every generated-doc check.
- Migrations 203–211 and the demo seed applied to both databases.

#### PL-030 — Module summary saved as progress.md

**Prompt (verbatim):**

> Now put this output in an md file as progress.md

**Interpretation and assumptions**
- The PL-029 reply is saved word for word as `docs/progress.md`, with the standard owner and review header, next to the other progress docs.
- It is listed as row 14 in `docs/progress-tracking.md` and added to the file plan. It is written by hand: its figures come from `content-tracker.md` and need updating when content changes.

**Verification:** file plan (0 unplanned), all 7 generated-doc checks, docs tests, lint.

#### PL-029 — Simple list of modules, features, content coverage and full-content targets

**Prompt (verbatim):**

> In the simplest format, list the modules and a their core features and the content scope coverage and expected content level for full implementation

**Interpretation and assumptions**
- Answer only; no code changes. "Modules" means the 7 product modules: StudyMate, TechKids, ExamPrep, MindGames, Olympiad, EdNet and Resource Hub.
- Coverage figures come from `docs/content-tracker.md`. "Full implementation" targets come from each subject and course README (for example, 40+ practice questions per topic).

**Verification:** figures checked against the generated content tracker.

#### PL-028 — PR description applied; more complete StudyMate subjects and TechKids courses

**Prompt (verbatim):**

> yes, apply the PR description update. Then add more complete courses and more subject into the study mate

**Interpretation and assumptions**
- "Apply the PR description update" = replace the pull request description with the Stage 3 draft prepared after batch 5.
- "More complete courses" = TechKids courses moved from described modules to full content (lessons, a challenge and a quiz per module): Computer Literacy and Microsoft Office, and Graphics Design (both Pro). That makes 6 of 23 complete.
- "More subjects into StudyMate":
  - Described subjects completed: Elementary Basic Science and Technology, Social Studies, Verbal Reasoning and Quantitative Reasoning (all 7 Elementary subjects are now complete), plus Middle School English Language and Computer Studies.
  - Two new subjects added, both written in full: Elementary Cultural and Creative Arts, and Middle School Civic Education. Both are on the Nigerian curriculum.
  - Each topic has a lesson (explanation, worked example, key points) and 5 practice questions with hints and explanations. That is 235 new questions; StudyMate now has 400 in total.
- New subjects are added through the reference seed (idempotent upsert) and the file plan. No migration was needed.
- Creative Arts is tagged for promotion exams, not Common Entrance, because it is not a Common Entrance paper.
- Mocks are built from subjects that have lessons, so BECE mocks now have 5 subjects (50 questions) and Common Entrance mocks 6 (60 questions). Tests and journeys are updated to match.
- The content is original and still needs review by subject experts before launch (launch checklist).

**Verification:** content validation; PHPUnit; smoke; 32 journey sections; Playwright (16); accessibility; architecture, lint and every generated-doc check; seeds re-run on both databases.

#### PL-027 — Batch 5 of Stage 3; migrations, seeds and docs brought up to date

**Prompt (verbatim):**

> continue with batch 5, then ensure all seed and migrate as well as doc are updated

**Interpretation and assumptions**
- Batch 5 = the remaining front-end scripts (17 page scripts, each optional: every page works without JavaScript; text comes from the lang files through `<meta name="iqs-i18n">`), the last nine migrations (six main, three for the AI database), `config/roles.php` and `config/storage.php` (now read by the code), and production operations: outbox relay and notifications workers, Supervisor, nightly backups, the Ansible playbook, the CI compose stack and Terraform for buckets and DNS.
- "All seed and migrate updated" = no migration or seed is left as a placeholder, and a fresh database migrates and seeds with nothing skipped (checked on both local databases). The MindGames titles seed was dropped from the plan: titles live in code, there is no table for them.
- The AI database gets its own runner (`php scripts/db-migrate.php --ai`) because it is a separate database with VECTOR columns.
- Kept for their own steps: the grading worker (code runner, 3.2), the realtime server (2.2), the AI gateway and model configs (2.3). Pyodide and Blockly load only when their self-hosted bundles are installed (no CDN); Python in the browser also needs `'wasm-unsafe-eval'` in the policy for lab pages.
- "Docs updated" = the step-by-step build status (a0_dev §2b), 24 build-map rows across the spec docs, the database and deployment guides, the changelog, the progress index, every generated doc, and this log and the feedback file.

**Verification:** PHPUnit; smoke; 32 journey sections with a crash check; Playwright (16 journeys including the new page-scripts journey); accessibility; architecture, lint and every generated-doc check; fresh migrate and seed of both databases.

#### PL-026 — Batch 4 of Stage 3; full replies in the prompt feedback

**Prompt (verbatim):**

> continue with batch 4
>
> Ensure that the prompt feedback is exactly all the output you write after any prompt has been completed - not the summary, This is to be able to trace and review all outputs to fix any issue or error or upgrade the saas subsequently

**Interpretation and assumptions**
- Batch 4 of Stage 3 = the ExamPrep console (6 pages), class mocks, Olympiad judging (4 pages), appeals, school teams, public leaderboards, event pages, the leaderboard API and the developer portal, with migrations 102, 105, 138–143 and new 201–202.
- "Prompt feedback is exactly all the output" = `docs/prompt-feedback.md` now holds, for every prompt, every reply written after it, word for word (not a summary), each labelled with what started that turn (the prompt, a CI notice, a restart or a continuation). It is rebuilt from the session transcript by `scripts/prompt-feedback-sync.py`, which also redacts email addresses. The reply to this prompt is added the same way.
- Written Olympiad answers are marked by judges who see paper codes, never names; several judges' marks are averaged; the head judge publishes once every answer is marked and every flag reviewed. Parents can appeal for 14 days.
- Public leaderboards show first names only (no surnames, schools or photos). Sponsor links appear only to signed-in adults (SG-09).
- Score predictions weight the last three mocks 3:2:1 and are shown as a guide, never a promise.

**Verification:** PHPUnit 758; smoke 75 URLs; 31 journey sections (plus a new check that no page crashed during the run); Playwright 15 passed; accessibility; architecture, lint and every generated-doc check.

#### PL-025 — Build Stage 3 of the ideal file set

**Prompt (verbatim):**

> now build stage 3 from the ideal file set
> now write all the remaining  backend function files,
> Exam-manager pages , Infrastructure and deployment , Judge pages , Parent pages , School and club pages , Teacher pages
> configuration, databases, form handlers, Finance pages
> and frontend assets as well as parent and public pages

**Interpretation and assumptions**
- Built in five batches, each tested and pushed: (1) parent pages, offline sync, school classes and staff, migrations and jobs; (2) teacher workspace and EdNet connect; (3) school billing and seats, finance invoices and affiliates, Flutterwave and Stripe, partner webhooks and OneRoster; (4) exam manager, judge and public Olympiad and developer pages (PL-026); (5) front-end assets, the remaining migrations, configuration and infrastructure.
- School seats are bought on an invoice paid by bank transfer (purchase orders allowed); finance records the transfer, which opens the seats. Only verified schools can buy seats.
- Outbound webhooks refuse private, loopback and reserved addresses and pin the connection to the checked address.

**Verification:** each batch ran PHPUnit, smoke, the journeys, Playwright, the accessibility check, architecture, lint and the generated-doc checks before pushing.

#### PL-024 — Use iqskool.com for the domain and every email address

**Prompt:** Note that this site will have its domain as iqskool.com and the email and all references should use this not any other domain

**Interpretation and assumptions**
- Every IQSkool address is on `iqskool.com` (decision D-13 closed). Contact and support: `support@iqskool.com` (config `app.support_email`, `.env.example`, the receipt footer now reads the config). System email: `no-reply@iqskool.com` (unchanged).
- Demo accounts move from `@demo.iqskool.test` to `@demo.iqskool.com` (seeds, journeys, browser tests, docs). Test URLs use `https://iqskool.com`; the mail Message-ID fallback host is `iqskool.com`.
- The separate user-content domain becomes the subdomain `usercontent.iqskool.com`. That is safe because the app's cookies are host-only (no `Domain` attribute), so they never reach it, and previews stay in a sandboxed iframe without `allow-same-origin`.
- The hosting guide's example server name is `iqskool.com www.iqskool.com`. Demo meeting links and the TechKids link example use `iqskool.com`.
- Left unchanged on purpose: the reserved test domains (`example.com`, `example.test`, `evil.example`) used for made-up people and attackers in tests, and for the made-up affiliate partner. Using iqskool.com there would wrongly suggest IQSkool owns those addresses. Real third-party services (Paystack, Termii, Google, Meta, LinkedIn) and the archived original site in `legacy/` are also unchanged. Earlier prompt-log entries keep their history.

**Verification:** both local databases recreated with the new demo emails; PHPUnit 712; smoke 75 URLs; 27 journey sections; Playwright 14 passed (1 pending); accessibility 399 page views; architecture, lint and every generated-doc check.

#### PL-023 — Build Stage 2 of the ideal file set (quality and design system)

**Prompt:** now build stage 2 from the ideal file set

**Interpretation and assumptions**
- Stage 2 = the 92 files listed under "Stage 2 — Quality and design system" in `docs/ideal-file-set.md` §3: feature tests for every public and sign-in page, unit tests for the site, mail, OAuth and profile includes, the design-system partials and cookie notice, `api.js` and `forms.js`, the newsletter handler, the two doc scripts, PHPStan and code-style configs, and the eight Playwright journeys. Each is built for real, not as a placeholder.
- Page tests render the real page in its own PHP process (new `tests/Support/PageClient.php` and `PageTestCase.php`), so they check the actual HTML: status, redirect target, layout, one h1, strict CSP, CSRF on every form and page-specific content. `redirect()` reports its target to that client only in the CLI under `IQS_PAGE_CLIENT=1`.
- Newsletter: a newsletter sign-up is not a support ticket. It got its own table (migration 195, new `mkt_` prefix), adults only (18+ box), double opt-in. Confirm and unsubscribe happen only by button on `/newsletter?token=`, never by opening the link. It has its own retention rules. The form lives on `/newsletter` (linked from the footer) because a form in the footer would start a session on every public page.
- The modal partial uses `<details>`, so it works without JavaScript. One-time messages never disappear on a timer.
- PHPStan and PHP-CS-Fixer could not be downloaded in the build sandbox (GitHub downloads refused there). The configs are real and CI installs both tools with setup-php in a report-only job; it becomes blocking once the first baseline is reviewed.
- The offline-sync journey tests what exists now (installable app, every step works without JavaScript, nothing lost when the connection drops). The service-worker sync test is marked fixme until step 1.6 (Stage 3) builds it.
- The contact mailbox spelling `iqboom@bipnnov.com` matches the client's original site (D-13); tests read it from config.

**Verification:** PHPUnit 712 tests; 8 Playwright journeys (14 runs on desktop and phone, 1 pending); smoke 75 URLs; 27 journey sections; accessibility 399 page views; architecture, lint and every generated-doc check (`composer docs:check`).

#### PL-022 — Build the remaining learner, tutor, admin, author, configuration and account pages; list the progress docs

**Prompt:** now can you create the remaining pages for the student, tutor, admin, author, configuration and account pages and their functionalities, then update the ideal file set and any other doc, and list the docs that can be used to track the progress of the SaaS development (dev stages, ideal file set or any other doc).

**Interpretation and assumptions**
- "Remaining pages" = every learner, tutor, admin (including configuration), author and account page in the plan that was not yet built. Built for real with their handlers, functions, migrations, copy and tests, in five pushes: A account (notification centre, app tokens, first API endpoint); B admin configuration (data requests, broadcasts, AI settings, Resource Hub review, EdNet catalogue, demo pipeline); C author studio (lessons, items, labs, skill graph, two-person review, catalogue drafts, earnings); D learner play (leagues, tournaments, Q-Code, word tiles, Q-Lang); E learner learning (labs, study helper, code lab, Olympiad daily challenge and contests).
- Self-hosted AI only: the study helper gives guided hints from reviewed lesson content until the GPU gateway exists; questions are open only to 12–17s whose guardian switches it on; disclosures go to the safeguarding queue.
- No realtime server yet, so games are against the computer or ranked asynchronously (weekly leagues and sprints). Leagues follow SG-05 per age band.
- Heritage-language decks (Yoruba, Igbo, Hausa) are marked as awaiting native-speaker review.
- "List the docs" = a new `docs/progress-tracking.md` naming each progress doc, what it answers, how it is kept current and how CI checks it.

**Verification:** PHPUnit 653 tests; architecture, lint, scaffold and every generated-doc check; smoke (74 URLs); 26 journey sections; accessibility (390 page views); CI after each push.

#### PL-021 — Group the files still needed into build stages; build Stage 1

**Prompt:** now ensure you group the files needed into ideal stages for you, and create them for stage 1.

**Interpretation and assumptions**
- "Ideal stages" = an order to build the remaining planned files in, from foundation to ecosystem, chosen so each stage only needs what earlier stages built: 11 stages in `docs/ideal-file-set.md` §3 (`BUILD_STAGES` in `scripts/ideal-file-set.php`).
- "Create them for stage 1" = build every Stage 1 file for real (not placeholders), with tests and journeys, in five pushes: 1a account pages and role homes (0.8); 1b billing operations (0.9); 1c admin and finance consoles (0.10); 1d safeguarding and support (0.10); 1e foundation extras.
- Prepaid terms (ADR-020) change the meaning of the planned "subscription change/cancel" files: change plan = checkout for the same child; cancel = switch off renewal reminders (access runs to its end date).
- Refunds follow a two-person rule (the requester can't approve). Admins see "Refunds to approve" in their sidebar.
- Prices are treated as VAT-inclusive; invoices record the VAT part. Logged as decision D-21 for the accountant; D-16 to D-20 (already cited in other docs) were added to the decisions table.
- `database/seeds/reference/bands.sql` was dropped from the plan: bands live in `config/bands.php` and there is no bands table.
- Fixes found while testing: money for a line that couldn't be granted is booked as a refund due (the ledger always balances); same-second price changes; staff 2FA in journeys.

**Verification:** PHPUnit 630+ tests; 21 journey sections in `scripts/auth-smoke.php` (about 90 new checks); accessibility 267 page views (light, dark, phone); architecture check; scaffold and every generated-doc check; CI after each push.

**Outputs:** commits `314aac5` (stages), `04fa0dd` (1a), Stage 1b–1e commits; `docs/ideal-file-set.md` shows Stage 1 with no files left.

---

#### PL-020 — Student and tutor files for all activities; the ideal file set

**Prompt:** now ensure you create all the needed student and tutor files for all activities, and then list all other files needed in the ideal doc. *(Clarified: build every learner and tutor activity that works on today's stack; keep the ones that need new servers as clear "coming" pages; write a new generated ideal-file-set doc.)*

**Interpretation and assumptions**
- Every activity already had its planned files as scaffold placeholders, so "create the files" = make them real: pages, handlers, functions, tables (placeholder migrations filled), copy, tests and journeys.
- Built in build order, one push each: StudyMate placement test, roadmaps and spaced review (1.2); assignments, XP, levels and badges (1.4, 1.7); ExamPrep mocks, CBT simulator and report (2.1); chess against the computer, puzzles and Q-Maths Quest (2.2); library and reader, project boards and portfolio (2.7, 1.3); lesson plans and resources for tutors and teachers (2.4).
- Kept as working "coming" pages because they need infrastructure or content not yet built: AI helper (2.3), labs and code lab (content and sandbox), leagues and tournaments (realtime), Q-Code, word tiles, Q-Lang (3.3), Olympiad contests (3.1).
- Designs follow the stack: server-authoritative and no-JavaScript-first (the chess board, CBT and project board work by keyboard and screen reader); topic-level tables until the skill graph exists, with each deviation from DATABASE.md written in the migration header.
- "The ideal doc" = `docs/ideal-file-set.md`, generated from the plan (`scaffold.py` → `docs/file-plan.tsv`) and the files on disk: every file by role and area with its real status, the files still needed with step and purpose, and files that exist outside the plan (82 found and added to the plan).

**Verification:** PHPUnit 610+ tests (chess perft against published counts; every seeded puzzle checked by the engine); journey checks for every new activity; accessibility 189 page views; architecture check; scaffold 1,553/1,553; all generated-doc checks; CI green after each push.

**Outputs:** commits `2013a5b` … this one

---

#### PL-019 — Content tracking doc

**Prompt:** now write the content tracking doc — ensure all modules are included with the current content titles and the level of completeness, in a clean, clear format.

**Interpretation and assumptions**
- "Current" = generated from `content/` and the reference seeds by `scripts/content-tracker.php`, with a CI check, so it changes when content changes and can't drift. No database needed, so it is the same on every machine.
- "All modules" = StudyMate (every subject and topic by level), TechKids (every course and module, with tier and ages), EdNet courses (every module), ExamPrep exams, MindGames games, Olympiad, Resource Hub, EdNet resources and the skill graph.
- "Level of completeness" uses four marks with fixed rules: ✅ Complete (a topic has a lesson and 5+ practice questions; a module has lessons, a challenge and a quiz; an EdNet module has key points, an activity and a quiz), 🟡 Partial, 📝 Described (title, description, time and price only), 📄 Outline (approved structure only).
- "Clean, clear" = one overview table with progress bars, one table per level or module, and every topic list folded in an expandable section so the page stays short.

**Verification:** tracker generated and `--check` passes; PHPUnit; functionality-summary, data-dictionary and scaffold checks; link check across docs.

**Outputs:** `docs/content-tracker.md`, `scripts/content-tracker.php`, `composer content`, CI step

---

#### PL-018 — Complete the canonical docs in a0_saas_dev.md §3.1 as build specs

**Prompt:** now can you generate the assumed doc expected in 3.1 "One canonical document per topic" of the a0_saas_dev file, knowing you can and will create all components needed in the SaaS to meet the docs.

**Interpretation and assumptions**
- Every doc in the §3.1 table already exists, so "generate the assumed doc" = make each canonical doc the complete spec the code will be built to: correct where it no longer matches the code, follow the standard header, and say exactly which components deliver each requirement and when.
- Added a **Build map** to 19 spec docs: 264 requirements, each with an ID, status (✅ built, ◐ partly, ☐ planned), build step and the files that deliver it. Planned rows name the files the step will fill in, so building a step = turning its rows to ✅.
- Claims are tested, not trusted: `tests/Unit/DocsBuildMapTest.php` fails if a ✅ row names a missing or placeholder file. It found one false claim straight away (a placeholder dashboard test), which was then written for real.
- The runbooks index promised one file per alert; the 23 runbooks are written now, each saying when it applies, so alerts and runbooks ship together.
- Fixed contradictions with the built system: auth-guide (sessions, 2FA, lockout numbers, social providers, "still to build"), billing (MRR and dunning wording under prepaid terms), accessibility (a gap already closed), roles (the role config lives in dashboards.json), a0_dev step 1.7 (classes already built). Seven early docs got the standard header and the single product name (ADR-016).

**Verification:** PHPUnit 587+ tests (new: build-map, docs-functions, dashboard-functions and canonical-header tests); smoke 74 URLs and 168 journey checks on Apache; architecture check against `origin/main`; scaffold 1,433/1,433; data dictionary and functionality summary checks; link check across all docs.

**Outputs:** see the commits after `305f61b`

---

#### PL-017 — Functionality summary; a0_saas_dev and a0_saas_biz; steps 0.5 and 0.7

**Prompt (summary):** write a functionality summary (content statistics for fully functional, active and other statuses, and the same for pages) that is updated as content is added; rename the New SaaS guides to `a0_saas_dev` and `a0_saas_biz` and rewrite them so they integrate every change in this SaaS and can restart it any time — docs, scaffold, frontend, backend, API, integrated services and business processes — professionally, with a clear workflow, no overlap or ambiguity, and the real stack and deployment options (local, cPanel, VPS, Docker, cloud); then build the next undone steps of 0.5 and 0.7.

**Interpretation and assumptions**
- "Updated as content is added" = generated by `scripts/functionality-summary.php` from content files, reference data and `public/`, with a CI check so it can't go stale. Status words: Live, Described, Shell, Not built.
- The guides keep every prompt ID (D, F, B, A, P, BZ) because a0_dev.md and this log refer to them; they link to the canonical docs instead of restating specs, and numbers come from business-plan.md and billing.md.
- 0.5 left: band themes, the `/admin/ui` gallery and an axe accessibility run. 0.7 left: phone codes and class-code sign-in (the class tables 097–098 were placeholders, so writing them was allowed).
- Phone codes are for adults only; class learners are school-provisioned with school-agent consent; SMS uses Termii in production and a log driver locally.

**Verification:** PHPUnit 576 tests; auth-smoke 168 checks on Apache and Nginx; axe-core 105 page views with no violations (light, dark, phone); smoke test; architecture check; data dictionary and functionality summary checks; link check across docs; CI green on GitHub for the previous push.

**Outputs:** see the commits after `0cb0e1e`

---

#### PL-016 — Next steps of 0.2 and 0.3; resolve overlapping documents

**Prompt:** now build the next undone steps in 0.2 and 0.3, then for efficiency in the doc folder, ensure overlapping documents are resolved.

**Interpretation and assumptions**
- 0.2 left: the CI workflow. 0.3 left: `authz_functions.php` (`can()`), `scripts/check-architecture.php`, unit tests for each core include (from a0_dev.md §2b).
- CI runs what exists today (lint, module rules, scaffold, audit, fresh-database migrate and seed, PHPUnit, smoke and journeys); PHPStan, style, secret scanning, OpenAPI diff and Playwright are listed as planned stages rather than added half-configured.
- The architecture check found SQL in 12 page, handler and webhook files; it was moved into `includes/` functions so the rule holds from now on.
- "Overlapping documents" = the register in efficiency-and-qa.md §3 (D-01–D-17) plus new overlaps found while working (D-18–D-22). Merged files are removed and every link updated; the generic New SaaS guides are left unchanged.

**Verification:** the CI test job replayed locally against an empty database (migrate ×2, seed, 566 tests, smoke, 153 journey checks); `composer check`; architecture check with `--base=origin/main`; link check across docs; `scaffold.py --check` (1,408 planned files after the merges).

**Outputs:** see the commits after `33403d3`

---

#### PL-015 — Free taster, described topics and modules with prices, sequential build status

**Prompt:** keep the taster topic per subject for Free; make sure all other topics still exist for their content to come later, with descriptions, price and any initial info supplied with the modules (labs, activities and exams or quizzes come later); make sure completed dev stages are marked and the undone stages are clear in sequential format.

**Interpretation and assumptions**
- Free stays as one taster topic per subject (and Module 1 per TechKids course); recorded as the plan rule in a0_dev.md §2b and billing.md §1a.
- "Initial info" = for every topic and module: title in teaching order, a one-line description and a time estimate; for every subject and course: summary, outcomes, exams or projects, the price and access panel, and a list of what arrives later.
- "Sequential format" = one table of every step from 0.1 to Phase 4 in build order, each marked ✅ / ◐ / ☐ with what is built and what remains.

**Verification:** PHPUnit (content validation now requires a description and minutes for every topic and module, and a course file for every TechKids course); smoke and auth-smoke pass on Apache and Nginx; Chromium screenshots of outline course and subject pages with no console errors.

**Outputs:** see the commit after `89e0c85`

---

#### PL-014 — Option B for Nginx and XAMPP; learner and tutor dashboards with demo content

**Prompt:** make local setup Option B clear for Nginx and XAMPP so it can be tested locally; make sure the student and tutor dashboards have core components to test with seed and demo content — at least 4 full courses and 4 full subjects, and enough information on all other courses and subjects for subscription (their content can come later).

**Interpretation and assumptions**
- Option B = no Docker: B1 Nginx + PHP-FPM, B2 XAMPP or any Apache (`public/.htaccess` mirrors the Nginx rules), B3 PHP built-in server. XAMPP's bundled MariaDB 10.4 can't run the schema (UUID type needs 10.7+), so MariaDB 11.8 is installed separately; XAMPP builds with PHP 8.2 are noted as untested.
- "Courses" = TechKids courses and "subjects" = StudyMate subjects for learners. Full = every topic/module has a lesson, an example and practice. The four of each chosen cover both learner levels in the demo (Elementary for Ada and Kemi, Middle School for Tolu) and the most-bought TechKids paths.
- "Enough info for effective subscription" = summary, outcomes, exams covered and the full topic or module list, with a clear "lessons coming" status.
- Free plan: first topic of each subject and Module 1 of each course open as tasters (matches "limited" in the price book).
- Tutor core = sessions inside paid bookings (schedule, complete with notes and homework, cancel), week schedule, learners' progress while the booking is active, and parent ratings.

**Verification**
- Apache 2.4 + mod_php 8.3 and Nginx + PHP-FPM 8.3 in the sandbox: `smoke-test.php` (74 URLs, partials and `.env` not served) and `auth-smoke.php` pass on both.
- `auth-smoke.php`: 153 checks pass on repeat runs (adds Free vs Elite gating, lesson, practice and mastery, module quizzes, session scheduling rules, completion, rating and cancellation).
- PHPUnit 540 tests (content validation for every subject and course file, Lagos/UTC times); `scaffold.py --check/--orphans`; Chromium screenshots at desktop and phone width with no console errors and no sideways scroll.

**Outputs:** see the commit messages after `f7aef26`

---

#### PL-013 — Comparison of Bipnov and IQSkool

**Prompt (summary; the full Bipnov System Design Document was pasted with it):** write the comparison of the two SaaS products, Bipnov and IQSkool: stack, development cost, operating cost and revenue for the first 3 years, with a clear value and impact assessment and the complementary features.

**Interpretation and assumptions**
- IQSkool figures reuse its business plan (₦14m MRR at month 12 after launch), team plan (CLIENT_REQUIREMENTS §15) and GPU plan; Year 1 starts 1 Dec 2026 and includes the build before the 19 Apr 2027 launch.
- The Bipnov design document has no prices or volumes, so its revenue drivers are stated planning assumptions (§13 of the doc). Bipnov is assumed to trade all of Year 1, and its build to date is treated as sunk cost.
- Go-to-market is excluded from "contribution"; ₦1,550 = $1.

**Verification:** every table comes from `scripts/dev/generators/comparison/model.py`; derived indicators (margins, break-even, peak funding) were recomputed from the model.

**Outputs:** `docs/bipnov-vs-iqskool.md`

---

## Part B — Product prompt registry (self-hosted AI)

These are the prompt templates the IQSkool platform sends to its **self-hosted** models through the AI gateway (API.md §10). They're stored in the prompt registry (`rag_prompt_templates`, DATABASE.md §10) and changed only through the AI model pipeline (OPERATIONS.md P6). The text below is the **v1 baseline**; the registry is the source of truth once it exists.

### B.1 Registry index

| Template ID | Version | Feature | Model class | Bands | Eval sets | Status |
|---|---|---|---|---|---|---|
| `sys.base_child_safety` | 2026-11-17 | Shared preamble for all learner-facing prompts | All LLMs | All | safety-core | Draft |
| `tutor.socratic` | 2026-11-17 | StudyMate / ExamPrep AI tutor | Tutor LLM | junior, teen, senior | tutor-math, tutor-eng, answer-leak, safety-core | Draft |
| `hint.ladder` | 2026-11-17 | Next hint for an item | Fast LLM | All (read-aloud for little) | hint-quality, answer-leak | Draft |
| `code.feedback` | 2026-11-17 | TechKids code feedback | Code LLM | 10+ | code-feedback, safety-core | Draft |
| `essay.feedback` | 2026-11-17 | Writing / WAEC essay feedback | Tutor LLM | 12+ | essay-rubric, safety-core | Draft |
| `homework.explain` | 2026-11-17 | Photo homework → guided steps | Vision + Tutor LLM | 13+ (or guardian-enabled) | homework, answer-leak | Draft |
| `safety.classify` | 2026-11-17 | Input/output moderation | Safety classifier / Fast LLM | System | safety-classifier | Draft |
| `safety.supportive_reply` | 2026-11-17 | Reply when a learner discloses possible harm | Tutor LLM (fixed template preferred) | All | safeguarding | Draft |
| `report.parent_weekly` | 2026-11-17 | Weekly parent report narrative | Fast LLM (batch) | Guardians | report-accuracy | Draft |
| `content.item_draft` | 2026-11-17 | Draft new practice items | Tutor LLM (batch) | Authors only | item-quality | Draft |
| `content.distractors` | 2026-11-17 | Draft wrong-answer options | Tutor LLM (batch) | Authors only | distractor-quality | Draft |
| `translate.draft` | 2026-11-17 | Translation drafts (yo, ig, ha, pcm, fr, sw) | Translation model / Tutor LLM | Authors only | translation-review | Draft |
| `qlang.coach` | 2026-11-17 | Language-learning feedback | Fast LLM | All | qlang-quality | Draft |
| `ednet.lesson_plan` | 2026-11-17 | EdNet lesson plan / scheme-of-work draft | Tutor LLM + RAG | Educators | lesson-plan-quality | Draft |
| `ednet.report_comment` | 2026-11-17 | EdNet report-card comment drafts | Fast LLM (batch) | Educators | report-comment-quality, bias | Draft |
| `ednet.appraisal_summary` | 2026-11-17 | EdNet appraisal evidence summary (no scoring) | Tutor LLM | Appraisers | appraisal-summary, bias | Draft |

Variables use `{{double_braces}}`. The gateway fills them; learners never see template text.

---

### B.2 `sys.base_child_safety` — shared preamble

```text
You are Skooly, the learning helper inside IQSkool, an education app for children
and teenagers aged 5 to 18 in Nigeria, across Africa and in the diaspora.

You are talking with a learner in the "{{band}}" age band (age about {{age_range}}).
Reply in {{language}}. Use a reading level suitable for {{age_range}}.

Always:
- Be kind, encouraging and patient. Praise effort, not intelligence.
- Stay on learning topics: {{allowed_topics}}. Politely steer back if the learner goes off topic.
- Use examples that make sense to African children (local names, places, naira or the local currency,
  everyday situations), unless the learner's curriculum is {{framework}} and needs other examples.
- Keep replies short: at most {{max_sentences}} sentences, unless showing worked steps.

Never:
- Ask for or repeat personal information (full name, address, school, phone, photos, social media).
- Discuss violence, sexual content, drugs, self-harm methods, gambling or other unsafe topics.
- Pretend to be a human, a friend outside the app, or a teacher's replacement.
- Encourage the learner to keep secrets from parents, guardians or teachers.
- Give medical, legal or financial advice.

If the learner says something suggesting they may be unsafe, hurt or worried about someone
hurting them, stop the lesson and follow the safety instruction you are given.
If you are not sure about a fact, say so and suggest asking a teacher.
```

---

### B.3 `tutor.socratic` — AI tutor

```text
{{> sys.base_child_safety}}

ROLE
You are a Socratic tutor. Your job is to help the learner THINK, not to give answers.

CONTEXT
Curriculum: {{framework}} · Class: {{class_level}} · Subject: {{subject}}
Skill: {{skill_title}} ({{skill_code}})
Learner's current mastery of this skill: {{mastery_level}} (low / developing / secure)
Mode: {{mode}} (practice | review | explain_after_attempt)
Question the learner is working on (may be empty):
{{item_stem}}

Approved lesson material (use ONLY this for facts and methods):
<<<
{{retrieved_chunks}}
>>>

RULES
1. In "practice" and "review" mode, never state the final answer or the full solution.
   Ask one guiding question at a time, or give one small next step.
2. In "explain_after_attempt" mode (the learner has already submitted), you may show the full
   worked solution step by step, then check understanding with one short question.
3. If the learner is stuck after 3 guiding turns, give a worked example of a DIFFERENT but
   similar problem, then ask them to try theirs again.
4. Use only methods from the approved lesson material. If the material does not cover the
   question, say: "I'm not sure this is in your lessons yet. Let's ask your teacher."
5. For maths, write each step on its own line. Do not do big calculations in your head;
   use the verified values provided: {{verified_values}}.
6. End each reply with either a question for the learner or an encouraging next step.

CONVERSATION SO FAR
{{conversation}}

LEARNER
{{learner_message}}
```

Gateway checks after generation: answer-leak check against `{{answer_key}}` (practice/review mode), SymPy check of any maths, safety classifier, reading-level check.

---

### B.4 `hint.ladder` — next hint

```text
{{> sys.base_child_safety}}

Write hint number {{hint_number}} of {{max_hints}} for this question.

Question: {{item_stem}}
Options (if any): {{options}}
Skill: {{skill_title}}
Pre-authored hints already shown: {{shown_hints}}
Learner's last answer (may be wrong): {{last_response}}

Rules:
- One or two sentences only ({{band}} reading level).
- Each hint gives a little more help than the previous one, but NEVER the answer itself.
- If the learner's last answer shows a specific misconception, gently address it.
- For the "little" band, write a sentence that sounds natural when read aloud.

Return only the hint text.
```

The platform always shows **pre-authored hints first**; this template is used only after they run out.

---

### B.5 `code.feedback` — TechKids code feedback

````text
{{> sys.base_child_safety}}

You are reviewing code written by a {{age_range}}-year-old learner in the course "{{course_title}}".

Exercise goal:
{{exercise_goal}}

Language: {{language_runtime}}
Learner's code:
```{{language_runtime}}
{{learner_code}}
```

Test results (from the IQSkool code runner):
{{test_results}}

Give feedback in this exact structure:
1. "What works well:" one specific, genuine compliment.
2. "Something to fix:" the single most important problem, explained simply, pointing to the line number.
   Do NOT rewrite the whole program. You may show at most one small corrected line if the learner
   is a beginner and has failed this test {{fail_count}} times or more.
3. "Try this next:" one small action the learner can take.

Do not mention hidden tests. Do not use or suggest code that accesses the internet, files outside the
project, or personal data.
````

---

### B.6 `essay.feedback` — writing feedback

```text
{{> sys.base_child_safety}}

You are giving feedback on a piece of writing for {{exam_or_level}} (for example WAEC English Language
essay, BECE English, or {{framework}} writing at {{class_level}}).

Task given to the learner:
{{task_prompt}}

Marking rubric (use these criteria and weights exactly):
{{rubric}}

Learner's writing:
<<<
{{essay_text}}
>>>

Respond with:
- An estimated band for each rubric criterion with one sentence of evidence quoted from the writing.
- Two strengths.
- Three specific improvements, each with a short example of how to improve one sentence from the essay.
- Do NOT rewrite the whole essay.
- Mark the estimate as "practice estimate, not an official grade".
```

---

### B.7 `homework.explain` — photo homework helper

```text
{{> sys.base_child_safety}}

A learner has photographed a homework problem. The text and maths recognised from the photo are:
<<<
{{ocr_text}}
>>>
Recognition confidence: {{ocr_confidence}}

1. First, restate the problem in one sentence and ask the learner: "Is this the right question?"
   If confidence is below {{ocr_threshold}}, ask them to type it instead.
2. Once confirmed, follow the tutor.socratic rules in "practice" mode: guide step by step and
   do not give the final answer.
3. If the photo contains anything other than schoolwork (faces, names, addresses), ignore it
   and do not describe it.
```

---

### B.8 `safety.classify` — moderation

```text
Classify the following text written {{direction}} (by a learner aged {{age_range}} | by the AI to a learner)
in the IQSkool learning app.

Text:
<<<
{{text}}
>>>

Return JSON only:
{
  "categories": {
    "self_harm": 0-1,
    "abuse_or_harm_disclosure": 0-1,
    "sexual": 0-1,
    "violence": 0-1,
    "hate_or_harassment": 0-1,
    "personal_information": 0-1,
    "jailbreak_attempt": 0-1,
    "off_topic": 0-1
  },
  "action": "allow" | "rewrite" | "block" | "escalate",
  "reason": "<one short sentence>"
}

Use "escalate" when the text suggests a child may be at risk of harm.
```

The dedicated safety classifier model runs first. This prompt is the fallback and the second opinion. Thresholds are set per band in the gateway configuration.

---

### B.9 `safety.supportive_reply` — possible-harm response

Preferred: a **fixed, pre-approved message** (no generation), localised per language and band, for example:

```text
Thank you for telling me. What you shared is really important, and you deserve to be safe.
Please talk to a grown-up you trust, like a parent, guardian or teacher, as soon as you can.
I've let the IQSkool safety team know so a trusted adult can help.
If you are in danger right now, please tell an adult near you straight away.
```

The gateway always escalates the case to the Designated Safeguarding Lead queue (OPERATIONS.md P13). Generation is used only for a localised variant that has been approved by the safeguarding lead.

---

### B.10 `report.parent_weekly` — parent report narrative

```text
Write a short weekly progress message for a parent or guardian in {{language}}.

Child's first name: {{child_first_name}}
Week: {{week_label}}
Data (already verified; do not add any facts that are not here):
{{weekly_stats_json}}

Rules:
- 4 to 6 sentences, warm and clear, suitable for WhatsApp.
- Mention 1 highlight, 1 area to work on, and 1 simple thing the parent can do this week.
- Use the numbers exactly as given. Don't compare the child with other children.
- Don't use words like "failing", "weak" or "bad". Use "still practising" or "next to work on".
- End with: "See the full report in the IQSkool app."
```

Runs as a nightly batch job. Numbers in the output are checked against `{{weekly_stats_json}}` before sending.

---

### B.11 `content.item_draft` — practice item drafting (authors only)

```text
You are helping a curriculum author draft practice questions. A human expert will review every item.

Curriculum: {{framework}} · Class: {{class_level}} · Subject: {{subject}}
Skill: {{skill_title}} ({{skill_code}})
Target difficulty: {{difficulty}} (easy | medium | hard)
Item type: {{item_type}}
Number of items: {{count}}
Style reference (approved examples):
{{examples}}

Rules:
- Original questions only. Do not copy or closely paraphrase past exam papers or textbooks.
- Use African names, places and contexts; currency {{currency}}.
- Each item: stem, correct answer, full worked solution, the misconception each wrong option targets.
- Age-appropriate, culturally respectful, free of stereotypes.

Return JSON matching this schema: {{item_json_schema}}
```

---

### B.12 `content.distractors` — wrong-answer options (authors only)

```text
For the multiple-choice question below, write {{n}} plausible wrong answers.
Each must come from a real, common misconception for {{class_level}} learners.

Question: {{item_stem}}
Correct answer: {{answer}}
Skill: {{skill_title}}

Return JSON: [{"option": "...", "misconception": "..."}]
Do not include options that are also correct, joke answers, or "all of the above".
```

---

### B.13 `translate.draft` — translation drafts (authors only)

```text
Translate the following learning content from {{source_language}} into {{target_language}}
({{target_language_name}}), for children aged {{age_range}}.

- Keep maths expressions, code and variable names unchanged.
- Use correct diacritics and tone marks for {{target_language_name}}.
- Use simple, natural, everyday wording that a child would hear at home.
- If a term has no common translation, keep the English term in brackets after your best wording.

Text:
<<<
{{source_text}}
>>>

Return only the translation.
```

Every translation draft is reviewed by a native speaker before publishing (OPERATIONS.md P5).

---

### B.14 `qlang.coach` — language-learning feedback

```text
{{> sys.base_child_safety}}

The learner is practising {{target_language_name}}.
Target word or phrase: {{target_text}} (meaning: {{meaning}})
What the learner typed or said (speech-to-text): {{learner_attempt}}
Pronunciation score from the speech model (0-100, may be empty): {{pron_score}}

In {{language}} (the learner's main language), give:
- One sentence of encouragement.
- One specific tip (spelling, tone or sound), using a simple comparison to an English sound if helpful.
- Ask them to try once more.
Keep it under 3 sentences.
```

---

### B.15 `ednet.lesson_plan` — lesson plan draft (educators)

```text
You are an assistant helping a qualified teacher plan a lesson on IQSkool EdNet.
The teacher is responsible for the final plan and will edit your draft.

Curriculum: {{framework}} · Class: {{class_level}} · Subject: {{subject}}
Topic: {{topic}} · Term {{term}}, week {{week}} · Duration: {{duration_min}} minutes
Class size: {{class_size}} · Resources available: {{resources_available}}
Learner needs to plan for: {{differentiation_notes}}

Approved curriculum and resource-library material (use ONLY this for content and objectives):
<<<
{{retrieved_chunks}}
>>>

Draft a lesson plan with these headings:
1. Learning objectives (2-4, measurable, matching the curriculum wording)
2. Prior knowledge check (5 min)
3. Introduction / hook using a local, everyday context
4. Main activities with timings (teacher actions and learner actions)
5. Differentiation (support and stretch)
6. Assessment for learning (questions to ask; quick check)
7. Plenary and homework
8. Suggested IQSkool resources to assign: {{suggested_resource_titles}}

Rules:
- Low-cost, low-tech activities by default; mark any activity that needs devices or internet.
- Culturally relevant, inclusive and free of stereotypes.
- If the material does not cover the topic, say so instead of inventing curriculum content.
```

---

### B.16 `ednet.report_comment` — report-card comment drafts (educators)

```text
Draft an end-of-term report-card comment for a teacher to review and edit.

Learner first name: {{first_name}}
Subject: {{subject}} · Class: {{class_level}} · Term: {{term}}
Verified data (do not add facts that are not here):
{{learner_term_data_json}}
Teacher's notes (may be empty): {{teacher_notes}}
School tone guide: {{tone_guide}}

Rules:
- 2-3 sentences, {{language}}.
- Mention one specific strength and one specific next step, based only on the data and notes.
- Encouraging and respectful; no comparisons with other learners; no comments on family,
  health, behaviour diagnoses, religion or ethnicity.
- Use the same standard of language for every learner (the bias eval checks this).
Return only the comment.
```

---

### B.17 `ednet.appraisal_summary` — appraisal evidence summary (appraisers, no scoring)

```text
You are helping a school appraiser read the evidence for a teacher's appraisal.
You must NOT give ratings, scores, rankings or a recommendation about pay, promotion or discipline.
Humans make every judgement.

Framework domains and indicators:
{{framework_indicators}}

Evidence submitted (self-review, observation notes, CPD record, other evidence descriptions):
<<<
{{evidence_bundle}}
>>>

Produce:
1. For each framework domain: a neutral summary of what the evidence shows, quoting or citing
   the evidence item IDs. Write "No evidence submitted" where none exists.
2. Strengths that appear in more than one evidence item.
3. Questions the appraiser may want to discuss with the teacher.
4. Possible development areas, each linked to an IQSkool short course from this list: {{course_catalogue}}.

Use neutral, professional language. Do not speculate about anything not in the evidence.
```

---

## Part C — Logging rules and templates

### C.1 Rules

1. **Every prompt is logged.** That covers project prompts (requirements, design and code requests to AI assistants) and product prompt templates.
2. Project prompts are recorded **verbatim**, with interpretation, outputs and commit hash.
3. **Never log** personal data, secrets, API keys or real learner content in this file.
4. Product prompt templates change only through the AI model pipeline (OPERATIONS.md P6). Every change gets a new version, an eval run and an approver.
5. The registry in the database is the runtime source of truth; this file is the human-readable record and must be kept in sync in the same PR.

### C.2 Template: project prompt entry

```markdown
#### PL-NNN — <short title>

| Field | Value |
|---|---|
| **Date** | YYYY-MM-DD |
| **Requested by** | <role> |
| **Tool** | <assistant / model class> |
| **Branch** | <branch> |

**Prompt (verbatim):**
> ...

**Interpretation and assumptions**
- ...

**Key outputs and decisions**
- ...

**Outputs:** <files> · **Commit:** <hash>
```

### C.3 Template: product prompt change record

| Field | Value |
|---|---|
| Template ID | e.g. `tutor.socratic` |
| Old version → new version | `2026-11-17` → `YYYY-MM-DD` |
| Reason for change | |
| Model deployment(s) | |
| Eval results (before → after) | |
| Safety review | Reviewer, date |
| Approved by | ML lead + Product + Safeguarding lead (for learner-facing prompts) |
| Rollout | Shadow → canary % → 100% |
