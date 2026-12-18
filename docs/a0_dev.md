# a0_dev — IQSkool Development Timeline

> **What this is:** the single, ordered sequence of steps to build and launch IQSkool. It covers every page, every backend part, the database, the API, self-hosted AI, operations and launch. Work top to bottom. Don't start a step until the previous step's **Done when** check passes.
>
> Owner: Lead Product Developer · Last reviewed: 2026-11-19 · Status: Current
>
> **Related:** [ARCHITECTURE.md](./ARCHITECTURE.md) · [DATABASE.md](./DATABASE.md) · [API.md](./API.md) · [CLIENT_REQUIREMENTS.md](./CLIENT_REQUIREMENTS.md) · [OPERATIONS.md](./OPERATIONS.md) · [PROMPT_LOG.md](./PROMPT_LOG.md) · [a0_saas_dev.md](./a0_saas_dev.md) (prompt codes D, F, B, A, P) · [a0_saas_biz.md](./a0_saas_biz.md) (prompt codes BZ)

---

## Contents

1. [Fixed decisions](#1-fixed-decisions-apply-to-every-step)
2. [Timeline at a glance](#2-timeline-at-a-glance) and [build status, step by step](#2b-build-status-step-by-step-updated-2-dec-2026)
3. [Phase 0 — Foundation (weeks 1–8)](#3-phase-0--foundation-weeks-18)
4. [Phase 1 — MVP: StudyMate, TechKids, parents (weeks 9–20)](#4-phase-1--mvp-studymate-techkids-parents-weeks-920)
5. [Launch — closed beta to general availability (weeks 17–22)](#5-launch--closed-beta-to-general-availability-weeks-1722)
6. [Phase 2 — ExamPrep, MindGames, AI, EdNet v1, schools (weeks 21–34)](#6-phase-2--examprep-mindgames-ai-ednet-v1-schools-weeks-2134)
7. [Phase 3 — Olympiad, quests, EdNet v2, partners (weeks 35–52)](#7-phase-3--olympiad-quests-ednet-v2-partners-weeks-3552)
8. [Phase 4 — Ecosystem (year 2)](#8-phase-4--ecosystem-year-2)
9. [Complete page inventory](#9-complete-page-inventory)
10. [API endpoint build order](#10-api-endpoint-build-order)
11. [Database migration order](#11-database-migration-order)
12. [Background jobs and cron](#12-background-jobs-and-cron)
13. [Definition of done for every step](#13-definition-of-done-for-every-step)
14. [Weekly operating rhythm during the build](#14-weekly-operating-rhythm-during-the-build)

---

## 1. Fixed decisions (apply to every step)

| Topic | Decision |
|---|---|
| **Technology** | **PHP 8.3 + MariaDB (11.8 LTS), server-rendered pages, no framework.** One file per URL in `public/`, POST-only handlers in `public/handlers/`, all SQL in `includes/<subject>_functions.php`, templates in `templates/`. Composer only for small vetted libraries. Redis for sessions, cache, queues and leaderboards |
| **AI** | **Self-hosted open-weight models only**, on IQSkool GPUs, through the internal PHP AI gateway. No third-party AI APIs, ever |
| **Names** | Product **IQSkool**. Modules: **StudyMate**, **TechKids**, **ExamPrep**, **Olympiad**, **MindGames** (Chess, word-tile game, Q-Code Quest, Q-Maths Quest, Q-Lang), **EdNet**, plus the **Resource Hub** (eBooks, software, ed-tools — own and affiliate) |
| **Ages** | **5–18**, in four bands: Little Explorers 5–7, Junior Builders 8–11, Teen Innovators 12–14, Senior Achievers 15–18 |
| **Individual learner pricing** (per learner, per month) | Free ₦0 · **Pro ₦4,500** · **Elite ₦6,500** · **Genius ₦9,000** · 6 months −10%, 12 months −20% |
| **Bulk pricing** | **Family** (2 children) ₦7,500/month · **Family Plus** (3–5 children) ₦12,500/month · **Teacher Pro** ₦5,000/month · **School** ₦3,500 per learner per year |
| **Payments** | Paystack first (cards, bank transfer, USSD); Flutterwave (mobile money) in phase 2; Stripe for diaspora when non-NGN prices are decided |
| **Standing rules** | The standing rules in [a0_saas_dev.md](./a0_saas_dev.md) Part 1 apply to every step: escape output, CSRF on every form, `?` placeholders, strict CSP (no inline JS/CSS), tests with every change, docs updated in the same commit, never edit an applied migration |

**Calendar:** week 1 starts **Monday 23 November 2026**. Weeks 5–6 (21 Dec – 3 Jan) are a planned low-capacity holiday period; the plan already allows for it.

---

## 2. Timeline at a glance

> **Launch date moved (PL-067, 15 Dec 2026):** general availability in Nigeria is now **1 January 2027** (it was 19 April 2027). Launch covers the public site, sign-up, plans, checkout and the StudyMate and TechKids content already built; the phase 1–2 steps still open in the chart below continue after launch as live releases, behind feature switches (see [architecture-guide.md](./architecture-guide.md) §7).

```mermaid
gantt
  title IQSkool build timeline (week 1 = 23 Nov 2026)
  dateFormat  YYYY-MM-DD
  axisFormat  %d %b
  section Phase 0 Foundation
  Docs, repo, environment, core includes      :p0a, 2026-11-23, 3w
  Design system + public pages                :p0b, 2026-12-07, 4w
  Auth, dashboards, billing, admin basics     :p0c, 2026-12-14, 5w
  section Phase 1 MVP
  Curriculum, content, authoring studio       :p1a, 2027-01-18, 3w
  StudyMate                                   :p1b, 2027-01-25, 6w
  TechKids                                    :p1c, 2027-02-08, 6w
  Parent, learner home, PWA, classroom basics :p1d, 2027-02-22, 7w
  section Launch
  Hardening, closed beta                      :l1, 2027-03-15, 4w
  General availability (NG)                   :milestone, 2027-01-01, 0d
  section Phase 2
  ExamPrep                                    :p2a, 2027-04-12, 7w
  MindGames: Chess + Q-Maths, realtime        :p2b, 2027-05-10, 7w
  Self-hosted AI platform + tutor beta        :p2c, 2027-04-26, 9w
  EdNet v1 + school dashboard + bulk plans    :p2d, 2027-05-10, 10w
  Resource Hub library and affiliates         :p2e, 2027-06-21, 4w
  section Phase 3
  Olympiad                                    :p3a, 2027-07-19, 9w
  Q-Code, word game, Q-Lang                   :p3b, 2027-08-02, 10w
  EdNet v2 + partner API + production areas   :p3c, 2027-08-16, 14w
```

| Phase | Weeks | Dates | Exit gate |
|---|---|---|---|
| 0 Foundation | 1–8 | 23 Nov 2026 – 17 Jan 2027 | Sign up → add child → consent → pay → entitlement works end to end on staging; security review passed |
| 1 MVP | 9–20 | 18 Jan – 11 Apr 2027 | StudyMate + TechKids + parent dashboard complete; closed beta with ≥ 500 learners and ≥ 5 schools; D30 retention ≥ 25% |
| Launch (GA) | 6 | 1 Jan 2027 (moved forward by PL-067; open steps continue as live releases) | Launch checklist 100%; two weeks of GA with SLOs met and payment success ≥ 95% |
| 2 Exams, games, AI, EdNet v1 | 21–34 | 12 Apr – 18 Jul 2027 | ExamPrep mock improvement measurable; AI tutor passes the eval gate; EdNet v1 used by pilot schools |
| 3 Compete and expand | 35–52 | 19 Jul – 21 Nov 2027 | Olympiad season 1 completed with integrity review; ≥ 5 schools complete an EdNet appraisal cycle |
| 4 Ecosystem | Year 2 | From Nov 2027 | Per-feature gates |

### 2b. Build status, step by step (updated 2 Dec 2026)

Content and page counts (live, described, shell, not built) are generated in [functionality-summary.md](./functionality-summary.md); every file still needed, in build stages, is in [ideal-file-set.md](./ideal-file-set.md); all the progress docs are listed in [progress-tracking.md](./progress-tracking.md). Every step in build order. **✅ Done** = its "Done when" checks pass. **◐ Partly done** = usable parts are built and tested; the "Still to do" column is what remains. **☐ Not started** = only scaffold placeholders exist. Steps from later phases that were brought forward are shown in their own place in the order, marked *(brought forward)*. The next step to work on is the first one that is not ✅.

| # | Step | Status | Built and tested | Still to do |
|---|---|---|---|---|
| 1 | 0.1 Docs and repository | ✅ Done | Every doc written; `scaffold.py` file plan (1,412 files, `--check`, `--orphans`); README; ADR-001–020 | — |
| 2 | 0.2 Environment and CI | ✅ Done | Docker stack (Nginx, PHP-FPM, MariaDB 11.8, Redis, Mailpit), Makefile, Composer scripts, Option B for Nginx + PHP-FPM, XAMPP/Apache and the built-in server (all tested); **CI** (`.github/workflows/ci.yml`): `php -l`, architecture check (migrations compared with the PR base), scaffold check, `composer audit`, fresh MariaDB 11.8 migrate ×2 + seed, PHPUnit, smoke and end-to-end journeys; **Playwright browser journeys** (`tests/E2E`, 8 journeys on desktop and phone: sign-up → consent → pay, StudyMate practice, code lab, CBT mock, chess, lesson plan, Olympiad, low-connection use); **every generated doc checked** (`composer docs:check`); **PHPStan and PHP-CS-Fixer** (`phpstan.neon`, `.php-cs-fixer.dist.php`) in a report-only CI job | Make static analysis blocking after the first baseline (then raise the PHPStan level step by step to 8); Semgrep/gitleaks, OpenAPI diff, Lighthouse, release build |
| 3 | 0.3 Core includes | ✅ Done | bootstrap, db, security, i18n, view, features, validate, audit, events; **`authz_functions.php`**: `can()` / `authorize()` (role → relationship → entitlement → consent) used by StudyMate, TechKids, reports, billing and tutoring; **`scripts/check-architecture.php`** (SQL only in `includes/`, table prefixes, `?` placeholders, WHERE on UPDATE/DELETE, applied migrations unchanged) in CI; unit tests for every core include | — |
| 4 | 0.4 Foundation database | ✅ Done | **202 migrations, none left as placeholders** (`php scripts/db-migrate.php --status`), plus 3 for the AI database (`--ai`, VECTOR on MariaDB 11.7+); migrate/seed scripts with checksums; reference and demo seeds (two-child Family household, demo school, EdNet events, a judged Olympiad contest); a fresh install migrates and seeds with nothing skipped | — |
| 5 | 0.5 Design system | ✅ Done | Tokens, components, public and dashboard layouts, SVG charts (strict CSP); **four age-band themes** on learner pages with read-aloud for ages 5–11; dark and higher-contrast modes; **`/admin/ui` gallery** (every component, every band); **axe-core check** in CI (399 page views, no violations); **every design-system partial** (alert, badge, breadcrumbs, button, card, choice fields, level card, modal without JavaScript, pagination, progress ring, stepper, table, link tabs, one-time messages) and the cookie notice; `forms.js` (no double submits, focus on the first error, counters, modal and message controls) and `api.js` (same-site fetch with CSRF and problem+json errors) | Mascot after the new identity (D-12) |
| 6 | 0.6 Public website | ✅ Done | All public pages, forms, SEO files; subject and course pages show topics, module descriptions and prices; **newsletter** for adults with double opt-in (`/newsletter`); **a feature test that renders every public and sign-in page** (`tests/Support/PageClient.php`: layout, one h1, landmarks, strict CSP, CSRF on every form, page-specific content); `docs/page-features.md` generated from the page files | — |
| 7 | 0.7 Auth and consent | ✅ Done | Email + password with verification, Google/Facebook/LinkedIn, guardian approval 13–17, reset, lockout, staff 2FA, child PIN/picture sign-in on trusted devices; **phone verification and sign-in by SMS code** (Termii, log driver locally); **class-code sign-in** (teacher classes with join codes, school-provisioned learners with picture passwords and school-agent consent); **demo one-click sign-in** (`/dev/login`, local and staging only, never production) for every demo account and child, and two **Paystack demo families** (test checkout or Paystack test mode) | — (WhatsApp codes with step 1.4 notifications) |
| 8 | 0.8 Dashboards and account | ✅ Done | 14 role dashboards from `config/dashboards.json`, role switcher; **account pages**: profile, password change (signs out other devices), optional two-step verification for adults, notification choices, sign-ins with sign-out-everywhere, data export (JSON), deletion with a 14-day grace; **role homes** for parents, teachers and schools | — (the remaining role pages are built in their own steps) |
| 9 | 0.9 Billing and entitlements | ✅ Done | 3/6/12-month terms, Paystack initialise/verify/webhook, idempotent fulfilment, ledger, receipts, plan gates, course bookings, one-off items, mock gateway; **billing operations**: plan periods on the billing page (stop or resume reminders, extend, change plan via checkout), receipt download, **renewal reminders** 14 and 3 days out (`scripts/renewals.php`), failed-payment email, **daily reconciliation** (`scripts/reconcile-payments.php`), **7.5% VAT** recorded on every invoice, **refunds** with a two-person rule | Sequential invoice numbers and credit notes (with the legal entity, L.1); self-serve refunds within 7 days |
| 10 | 0.10 Admin, safeguarding, support | ✅ Done | **Admin**: overview with queues and health, users and staff roles (lock/unlock, grant/remove), organisations (verify schools), price book (changes keep history), feature switches with early access, audit search and CSV export, read-only role preview. **Finance**: overview, orders, refunds. **Safeguarding**: Report a concern for children and adults, queue with 1 h / 4 h / 24 h timers and paging, case actions, incidents, consent look-up and withdrawal. **Support**: desk with replies, notes and canned replies, audited account look-up, school onboarding, help articles. Every staff action is audited | Read-only impersonation, staff WebAuthn and IP allow-list, staff admin API |
| 11 | 1.1 Curriculum and authoring studio | ◐ Mostly done | Levels and subjects in the database; content as reviewed JSON files: 38 subjects (all 38 full, A-Level included; Elementary in three class groups, Primary 1–2, 3–4 and 5–6, each listing all 7 subjects with at least 3 topics and a gap check), 23 TechKids courses (all 23 full); mocks for Common Entrance, BECE, WAEC, NECO, JAMB and A-Level built from them; content validation tests; **authoring studio** (`/author`): lessons, multiple-choice questions and labs with versions and a two-person review, published work merged into StudyMate topics; **skill graph** with prerequisites (cycles refused); coverage per level; TechKids catalogue details; eBook and CPD course drafts; earnings | Item types beyond multiple choice, media uploads, licence checks, content packs; the 3 outline EdNet courses; deeper practice banks |
| 12 | 1.2 StudyMate | ◐ Mostly done | Subjects by level, topic status, lessons with worked examples, practice with hints and explanations, mastery at 80%, Free onboarding plan = curriculum and subject outlines only (PL-079); **placement test** (one question per topic, builds the roadmap), **roadmaps** (lesson → mastery steps that tick off from progress), **spaced review** (Leitner boxes, every practice answer becomes a card); every answer stored (`sm_attempts`); **labs** (five server-drawn engines, eight starter labs); **study helper** in guided-hints mode (see 2.3) | BKT skill mastery on the skill graph, end-of-topic quizzes (need content) |
| 13 | 1.3 TechKids | ◐ Mostly done | Catalogue for the learner's age, course pages, modules with lessons, code, challenge and quiz, progress and completion, Module 1 free; **project boards** (to do / doing / done, cards moved with buttons, starter cards) and **portfolio** of finished projects and completed courses; **code lab** (HTML and CSS projects, preview sandboxed with no scripts, share to portfolio) | Blockly and Python (need the code runner, 3.2), project reviews by tutors, certificates |
| 14 | 1.4 Learner home, rewards, notifications | ◐ Mostly done | `/learn` home: plan, streak, minutes, accuracy, continue, subjects, courses, live sessions; **XP and levels** from every learning event (idempotent ledger), **14 badges**, `/learn/rewards`; **assignments page**; **notification centre** (`/notifications`, unread count on the bell) fed by assignments, badges, payments, renewals, refunds, support replies and broadcasts; **weekly leagues** (12+; class table for 8–11; own progress for 5–7) | Coins, notification templates, push and WhatsApp delivery |
| 15 | 1.5 Parent dashboard and weekly report | ✅ Done | Children, devices, reports with share links, billing, find-a-tutor and sessions; **child page** (plan, week, subjects, courses, mocks, Olympiad with appeals, rewards), **class approvals**, **consents** (withdraw), **wellbeing** limits and bedtime, AI helper switch, **weekly report** email (once a week, `scripts/weekly-parent-report.php`) | — |
| 16 | 1.6 PWA, offline, Android | ◐ Mostly done | **Service worker** (static cache, learn pages network-first, offline page, cleared at sign-out), **signed offline content packs** (`/api/v1/content-packs`, ETag), **offline practice queue** in IndexedDB that syncs when back online (`/api/v1/sync/batches`, duplicates ignored) | Android wrapper (TWA) |
| 17 | 1.7 Classroom basics | ✅ Done | Teacher classes, join codes and class-code sign-in; **assignments** with automatic scores; **school home**, classes, staff invitations and removal, **CSV roster import** with printable picture passwords **IQSkool Academy default classes** (one per plan tier and level, taught by the IQSkool lead tutor) for every learner not taught by a school class or an eTutor educator; | — |
| 18 | L.1–L.4 Launch (closed beta → GA, 1 Jan 2027) | ☐ Not started | — | Hardening and pen test, closed beta, launch checklist, general availability |
| 19 | 2.1 ExamPrep | ◐ Mostly done | Public exam pages; **mocks** from reviewed questions; **CBT simulator** (navigator, flags, server deadline, autosave, resume, expiry); **mock report**; **ExamPrep console** (exams, item bank with item analysis, **blueprints**, national mocks, results); **class mocks** for teachers; **predicted score** (last three mocks, 3:2:1) | WAEC and JAMB mocks need High School content; essay feedback (needs 2.3) |
| 20 | 2.2 Realtime and MindGames v1 | ◐ Mostly done | Game and rating tables; MindGames reports; **chess against the computer** (server-side rules engine verified by perft, three levels, works without JavaScript and by keyboard), **10 checkmate puzzles** (each verified by the engine), **Q-Maths Quest** (5 worlds × 5 levels sized to the age band, stars unlock levels), rating against the computer; **weekly tournaments** (a Q-Maths sprint per age band, ranked by score and time) the **Olympiad is part of MindGames** (hub, landing page and learner menu); **Word Grid** (IQSkool’s own word board game: practice and a weekly Cup board) and the **Weekly Cup** (weekly tournament per age group: Q-Maths sprint, Word Grid, chess puzzles; gold, silver and bronze with bonus XP; closes nightly); **IQ-Word** (IQSkool’s own word board game against the computer: bonus squares, three levels, migrations 216–217); the hub in five sections (Chess, IQ-Word, IQ Ninja, League, Olympiad); Olympiad **annual and special competitions** (migration 218) | Realtime server, games between learners, live chess tournaments |
| 21 | 2.3 Self-hosted AI platform | ◐ Started | App side: **study helper** (Socratic hints, never answers; questions for 12–17 with a guardian's switch; safety check with escalation of disclosures; personal details removed; 30-day retention); `config/ai.php` (gateway, model catalogue with licences, prompt versions, eval gate); `/admin/ai`; AI feature switches (off) | GPU servers, vLLM, the gateway itself, safety classifier, retrieval, evals |
| 22 | 2.4 EdNet v1 | ✅ Done | 20 courses (82 modules, 246 quiz questions) with quizzes and **practicums**, signed certificates (emailed on completion), CPD log; **lesson plans**, **resource library** with contributions and **collections**; **planner**, **gradebook** (CSV), **report-card comments** drafted from progress and approved by the teacher, **worksheet builder** from reviewed questions, **growth** page; **eTutor**: registration links that onboard an educator's own students onto any plan (with a referral share), **direct eTutoring classes** (monthly price for a set number of live lessons, prepaid 1/3/6 months) and a **live classroom per month** (schedule up to the lessons promised, start, attendance, notes and homework, family Join button, monthly payouts for lessons delivered) | AI drafts arrive with 2.3 (the tools work without them) |
| 23 | 2.5 Schools at scale and bulk plans | ◐ Mostly done | **Seat invoices** paid by bank transfer (purchase orders, verified schools only), finance records transfers, **seats** given and freed; **school reports** (CSV), **data exports** (learners, classes, results, OneRoster), **data-processing agreement**; **Flutterwave** and **Stripe** adapters behind one payment dispatcher | School SSO |
| 24 | 2.6 App and partner API | ◐ Partly done | **App tokens** for adults; bearer auth with scopes and rate limit; problem+json errors; endpoints for notifications, school seats and quotes, content packs, offline sync, the Olympiad leaderboard and affiliate clicks; **signed outbound webhooks** (SSRF-safe, retried, `scripts/webhooks-deliver.php`); **developer portal** | Most other `/api/v1` endpoints, OpenAPI file, partner OAuth |
| 25 | 2.7 Resource Hub | ✅ Done | One-off purchases; **library** and **reader**; catalogue admin with reviews; author eBook drafts; **school library grants**; **affiliate partners** (live only after a privacy review), adult-only clicks, conversion import and signed postback, commission tracking | More books and licence keys as partners sign |
| 26 | 3.1 Olympiad | ◐ Mostly done | Daily challenge; contests with **secure mode**; **written problems** marked by **judges** on anonymised papers (marks averaged), **integrity flags**, results published by the head judge, **parent appeals** with re-marking; **school teams**; public **event pages** and **leaderboards** (first names only); results emailed to parents | Paid entries, seasons admin |
| 27 | 3.2 Code runner and TechKids Elite/Genius | ☐ Not started | — | Sandboxed runner; lessons for Elite and Genius courses |
| 28 | 3.3 Q-Code, word-tile game, Q-Lang | ◐ Mostly done | **Q-Code Quest** (11 original levels in three worlds, programs replayed on the server, each level tested solvable); **word tiles** (an original daily seven-letter game, reviewed child-safe word list); **Q-Lang** (English phonics and spelling, French, Yoruba, Igbo and Hausa decks — heritage decks awaiting native-speaker review) | More levels and decks, native-speaker audio and speaking practice (needs 2.3), play against friends (needs the realtime server) |
| 29 | 3.4 EdNet v2: appraisal and Ed-Connect | ✅ Done | Appraisal (framework, cycles, self-review, evidence, goals, observations with offline drafts, sign-off); **Ed-Connect**: profiles, communities (posts with links held for review), **mentoring** (CPD for both), **events** (CPD on attendance), **jobs** board with school vacancies | — |
| 30 | 3.5 Partner API and regional content | ◐ Started | **OneRoster 1.1** export, **developer portal**, **Stripe** for non-NGN card payments | LTI, other curricula, non-NGN price book |
| 31 | 3.6 Production areas | ☐ Not started | Docs written | Release, observability, privacy, billing and capacity checks recorded |
| 32 | 4.1 Tutor marketplace *(brought forward)* | ◐ Mostly done | Top 3/10/20% eligibility, listings, matching, 3/6-month bookings, monthly payouts, tutor StudyMate subjects with review and royalties, sessions (schedule, complete, cancel), week schedule, learner progress, ratings | Video sessions, payouts through Paystack Transfers, tutor KYC, reminders |
| 33 | 4.2–4.8 Ecosystem | ☐ Not started | — | Creator marketplace, CPD accreditation, eBook Hub, Multi-Student Hub, offline hub, learned recommendations, scale-outs |

**Plan rule (decided 19 Nov 2026):** on Free, the first topic of every StudyMate subject and Module 1 of every TechKids course are open as tasters. Paid plans open the rest (StudyMate from Pro; TechKids at the course's tier). Labs, activities and end-of-topic quizzes are added later to the same topics and modules.

---

## 3. Phase 0 — Foundation (weeks 1–8)

### Step 0.1 — Docs and repository bootstrap (week 1)

| | |
|---|---|
| **Prompts** | D01–D03, D29, D30 (doc guide); BZ01 (business guide) |
| **Do** | Write `docs/product-brief.md` from the fixed decisions (§1). Run `scaffold.py` (done 2026-11-18: 1,276 placeholder files) to create the full tree (ARCHITECTURE.md §17.1) and generate `docs/file-structure.md` and `docs/dev-stages.md`. Write `README.md` (what it is, quick start, demo logins, doc index). Move `index_ok2.php` and `nav.php` to `legacy/`. Start `docs/decisions/` with ADR-001 (PHP + MariaDB, no framework), ADR-002 (Paystack), ADR-003 (self-hosted AI). Install the prompt and reply log hooks |
| **Done when** | `python scaffold.py` creates the skeleton without overwriting files; README links every doc; ADRs 001–003 exist |

### Step 0.2 — Development environment and CI (weeks 1–2)

| | |
|---|---|
| **Do** | `infra/compose.yml`: Nginx, PHP-FPM 8.3 (pdo_mysql, redis, sodium, intl, opcache), MariaDB 11.8, Redis 7, Mailpit. `composer.json` with dev tools only (PHPUnit, PHPStan, PHP-CS-Fixer) plus PHPMailer. `.github/workflows/ci.yml` (OPERATIONS.md P2): `php -l`, PHPStan level 8, code style, architecture checks, migrations check, PHPUnit, `composer audit`, Playwright. `.env.example`, `config/*.php` reading environment variables |
| **Done when** | `docker compose up` serves a "hello" page at `http://localhost:8080`; CI is green on an empty test suite |

### Step 0.3 — Core includes (weeks 2–3)

| File | What it provides |
|---|---|
| `includes/bootstrap.php` | Strict types, config, error and exception handlers, request ID, security headers (strict CSP, HSTS, frame-ancestors), Redis session handler, autoload of `includes/` |
| `includes/db_functions.php` | PDO connection (primary + replica), `db_one()`, `db_all()`, `db_exec()`, `db_tx()`, UUIDv7 generator, `tenant_select()` / `tenant_update()` (DATABASE.md §6) |
| `includes/security_functions.php` | `e()` escaping, CSRF tokens, `require_post()`, rate limiting (Redis), signed links |
| `includes/auth_functions.php` (skeleton) | Session principal, `current_user()`, `require_role()` |
| `includes/authz_functions.php` (skeleton) | `can()` with role, relationship, entitlement and consent checks |
| `includes/events_functions.php` | `emit_event()` writing `sys_outbox` in the current transaction; listener registry |
| `includes/audit_functions.php` | `audit()` append-only |
| `includes/features_functions.php` | Feature switches with dependencies and early access (`sys_feature_switches`) |
| `includes/i18n_functions.php` | `t('key')` from `lang/<locale>/*.php`, number, currency (₦) and date formatting |
| `includes/validate_functions.php` | Rules-array validation shared by handlers and API |
| `scripts/check-architecture.php` | CI check: no SQL outside `includes/`, table prefixes, tenant helper on `org_id` tables |

**Done when:** unit tests cover every helper; the architecture check runs in CI.

### Step 0.4 — Foundation database (weeks 2–3)

| | |
|---|---|
| **Do** | Migrations 001–030 (see §11): `acc_`, `org_`, `prf_`, `cns_`, `cat_`, `bil_`, `sys_`, `aud_`. `scripts/db-migrate.php` (applies, records checksums, regenerates `schema.sql`, `install.sql`, `upgrade.sql`) and `scripts/db-seed.php`. Reference seeds: age bands, regions, frameworks (NG first), **price book with exact kobo amounts** (DATABASE.md §5.4). Demo seeds: one user per role, a household with 2 children, a school with 2 classes |
| **Done when** | Fresh install from `install.sql` works; seeds load; `docs/database.md` data dictionary generated |

### Step 0.5 — Design system and layouts (week 3)

| | |
|---|---|
| **Prompt** | F01 |
| **Do** | `public/assets/css/` tokens (brand pink `#DB2E9A` until the new identity), components (buttons, inputs, cards, tables, tabs, badges, alerts, modals, toasts, progress rings, steppers, empty states), four band themes, dark and high-contrast modes. `templates/header.php` (Products menu: StudyMate, TechKids, ExamPrep, Olympiad, MindGames, EdNet; Pricing; For parents/schools/teachers; Log in; Start free), `templates/footer.php`, `templates/dashboard-layout.php` (sidebar from a per-role menu array, top bar, breadcrumbs, flash messages), cookie notice. Staff gallery `/admin/ui` |
| **Done when** | Gallery shows every component in every band; axe reports no violations |

### Step 0.6 — Public website (weeks 3–6)

Build in this order (prompts F02–F25). Every page: server-rendered, design system only, no inline JS/CSS, feature test (200, title, sections, no warnings), mobile check at 360/768/1280 px, screenshot.

| # | URL | Content |
|---|---|---|
| 1 | `/` | Rebuild of the current landing page: hero, trust strip (real numbers only), six module cards, value pathways, how it works, audience blocks, **pricing preview (individual + bulk plans)**, testimonials (real only), FAQ (ages 5–18), call to action |
| 2–7 | `/studymate`, `/techkids`, `/examprep`, `/olympiad`, `/mindgames`, `/ednet` | One landing page per module: promise, age/audience, features, how it works, sample, outcomes, plans that include it, safety notes, FAQ |
| 8 | `/techkids/courses` | Course library by tier (Free/Pro/Elite/Genius) from the database, filters by age band |
| 9 | `/pricing` | Tabs: Individual learners (Pro ₦4,500, Elite ₦6,500, Genius ₦9,000; monthly / 6 / 12 months), Families (Family ₦7,500, Family Plus ₦12,500), Teachers (Teacher Pro ₦5,000), Schools (₦3,500 per learner per year + quote form). Prices read from `cat_prices` |
| 10 | `/how-it-works` | Journeys per audience |
| 11–13 | `/parents`, `/schools`, `/teachers` | Audience pages with forms (school demo request, teacher sign-up) |
| 14–15 | `/about`, `/careers` | Mission, team, partners; open roles |
| 16 | `/contact` | Sales form, support link, WhatsApp link, office hours |
| 17 | `/help`, `/help/article` | Help centre with search and categories |
| 18 | `/blog`, `/blog/post` | Blog with categories, RSS |
| 19 | `/legal/terms`, `/legal/privacy`, `/legal/cookies`, `/legal/children-privacy`, `/legal/refunds`, `/legal/acceptable-use` | Plain-language summary + full text, version and date |
| 20 | `/search` | Site search (MariaDB FULLTEXT) |
| 21 | `/status`, `/changelog` | Service status and release notes |
| 22 | `/404`, `/403`, `/419`, `/500`, `/503` | Branded error pages |
| 23 | `sitemap.xml`, `robots.txt`, structured data | SEO (F24) |

**Done when:** every public URL renders, passes accessibility and mobile checks, and appears in `docs/workflows.md` (sitemap); page-weight budget met (ARCHITECTURE.md §6.5).

### Step 0.7 — Authentication and consent (weeks 4–6)

| | |
|---|---|
| **Prompts** | B01, F20, D13 |
| **Pages** | `/register` (guardian, teacher, school, learner 13+), `/verify-email`, `/verify-phone` (OTP by SMS/WhatsApp), `/login` (password or email code), `/2fa`, `/forgot-password`, `/reset-password`, `/parent-consent`, `/children/add` (guardian creates child: first name, birth month/year, class), `/child-login` (profile picker + PIN or picture password on a trusted device), `/class-login` (class code + picture password), `/account/devices` (trust a device) |
| **Rules** | Under-13s never self-register; consent recorded with policy version and method; PIN lockout after 5 tries with guardian alert; 2FA required for staff and school admins; session ID rotated on sign-in |
| **Done when** | Feature tests for every path (success, wrong password, locked, expired code, no consent, wrong role) pass; audit entries written |

### Step 0.8 — Dashboard shells and account pages (weeks 6–7)

| | |
|---|---|
| **Prompts** | B02, B03 |
| **Pages** | Empty-state dashboards for every role: `/learn`, `/parent`, `/teach`, `/school`, `/tutor`, `/judge`, `/admin`. Account pages: `/account/profile`, `/account/security` (password, 2FA, sessions and devices), `/account/notifications`, `/account/billing`, `/account/privacy` (download data, delete request, consents), `/account/achievements` |
| **Done when** | Each role sees only its own menu; wrong-role access returns 403 (tested) |

### Step 0.9 — Billing and entitlements (weeks 6–8)

| | |
|---|---|
| **Prompts** | P5, B14, P18 (first part) |
| **Do** | `billing_functions.php`: checkout session from the price book (never from the browser), Paystack initialise + verify, `/webhooks/paystack` (signature check, store raw event, idempotent processing), subscriptions (monthly / 6 / 12 months), **plan rules**: per-learner Pro/Elite/Genius; Family = exactly up to 2 children, Family Plus = 3–5 children (enforced when adding children); entitlements written on activation and cached in Redis; double-entry ledger rows; invoices with VAT 7.5%; receipts by email; renewal reminders, dunning (day 1, 3, 7) and 7-day grace; cancel at period end; upgrade/downgrade with proration |
| **Pages** | `/checkout`, `/checkout/return`, `/account/billing` (plan, invoices, change plan, cancel), `/parent/billing` |
| **Done when** | Tests cover paid, failed, duplicate webhook, refund, renewal, Family child-limit; daily reconciliation script shows zero differences on staging |

### Step 0.10 — Admin basics, safeguarding and support (weeks 7–8)

| | |
|---|---|
| **Prompts** | B10 (first part), B12, B15, B17 |
| **Pages** | `/admin` overview, `/admin/users`, `/admin/orgs` (school verification), `/admin/catalog` (products and price book), `/admin/orders`, `/admin/refunds`, `/admin/features` (switches + early access), `/admin/audit`, `/admin/safeguarding` (reports queue with timers), `/admin/support` (tickets, customer lookup), `/admin/preview?role=` |
| **Done when** | Every admin action is audited; refunds need a reason; safeguarding queue shows SLA timers |

**Phase 0 exit gate (end of week 8):** a new parent can sign up, verify their phone, add two children, give consent, pay for Family (₦7,500) by bank transfer on staging, and both children see Pro-level entitlements. Security review (OWASP ASVS L2 checklist) passed. Demo for the client.

---

## 4. Phase 1 — MVP: StudyMate, TechKids, parents (weeks 9–20)

### Step 1.1 — Curriculum, content and the authoring studio (weeks 9–11)

| | |
|---|---|
| **Do** | Migrations for `cur_` and `cnt_`. `/admin/content/skills` (skill graph, prerequisites, NG-NERDC mapping), `/admin/content/lessons`, `/admin/content/items` (QTI-style editor with KaTeX, media upload), `/admin/content/labs`, review workflow (draft → peer review → expert review → published), content versions, licence field required. Seed: skill graph for Maths + English, Primary 1 – JSS 3 |
| **Content team in parallel** | 200+ lessons and 3,000+ items for MVP subjects (OPERATIONS.md P5) |
| **Done when** | An author can publish a lesson and 20 items through review; unlicensed items can't be published |

### Step 1.2 — StudyMate (weeks 10–15)

| | |
|---|---|
| **Prompt** | B09 (StudyMate), P4 |
| **Pages** | `/learn/studymate` (subjects and progress), `/learn/studymate/diagnostic` (adaptive placement), `/learn/studymate/roadmap`, `/learn/studymate/lesson?id=` (video with 240p option, read-aloud), `/learn/studymate/practice` (adaptive item, hint ladder, worked solution), `/learn/studymate/review` (spaced repetition), `/learn/studymate/labs` (simulations) |
| **Backend** | `studymate_functions.php`: diagnostic, roadmap generation from prerequisites, BKT mastery update, next-item selection, SRS scheduling, `skill.attempted` / `skill.mastered` events. JSON: `POST /api/v1/studymate/practice-sessions/{id}/answers` (autosave, idempotent) |
| **Done when** | A learner completes diagnostic → roadmap → 3 practice sessions; mastery changes are correct in unit tests; works on a 2 GB Android phone on 3G |

### Step 1.3 — TechKids (weeks 12–17)

| | |
|---|---|
| **Prompt** | B09 (TechKids), P4 |
| **Pages** | `/learn/techkids` (my courses, by plan tier), `/learn/techkids/course?slug=`, `/learn/techkids/lab?id=` (Blockly, Scratch embed, Pyodide Python, HTML/JS in a sandboxed iframe on `run.usercontent.iqskool.com`), `/learn/techkids/project?id=` (Kanban board, drag and drop), `/learn/techkids/portfolio` |
| **Backend** | `techkids_functions.php`: tier check (Pro/Elite/Genius tracks included in the matching plan), exercises with visible and hidden tests, lab-run records, project boards (optimistic locking), submissions, portfolio visibility (public needs guardian approval) |
| **Done when** | Learner finishes a Scratch and a Python exercise offline, submits a project, and the parent approves a portfolio item |

### Step 1.4 — Learner home, gamification and notifications (weeks 14–17)

| | |
|---|---|
| **Prompts** | B04, B13 |
| **Pages** | `/learn` (today's plan, continue, streak, badges; simplified for bands 1–2), `/learn/rewards`, `/learn/assignments`, `/notifications` |
| **Backend** | `gamification_functions.php` (XP and coin ledgers from events, streaks in learner time zone, badges, weekly leagues), `notify_functions.php` (in-app, email, SMS, WhatsApp templates, quiet hours, parent copies) |
| **Done when** | Rewards are idempotent (one award per event, tested); no notification goes directly to an under-13 outside the app |

### Step 1.5 — Parent dashboard and weekly report (weeks 15–18)

| | |
|---|---|
| **Prompt** | B05 |
| **Pages** | `/parent` (all children at a glance), `/parent/child?id=` (progress per module), `/parent/reports` (weekly report archive), `/parent/consent`, `/parent/wellbeing` (screen-time limits, bedtime, chat settings), `/parent/approvals` (portfolio, friends, events), `/parent/devices`, `/parent/billing` |
| **Backend** | Weekly report job (Sunday evening WAT) → WhatsApp/email with link; numbers checked against data before sending |
| **Done when** | Parent with 2 children sees correct progress; report sent to a test WhatsApp number |

### Step 1.6 — PWA, offline and Android wrapper (weeks 16–19)

| | |
|---|---|
| **Do** | Service worker (shell cache, versioned per release), offline content packs (next 7 days of the roadmap, signed), IndexedDB answer queue, `POST /api/v1/sync/batches` (dedupe by client ID), Lite mode (no autoplay, 240p, compressed images), installable manifest; Trusted Web Activity wrapper for the Play Store |
| **Done when** | A full practice session works in airplane mode and syncs without duplicates; Play Store internal test track approved |

### Step 1.7 — Classroom basics for pilot schools (weeks 17–20)

| | |
|---|---|
| **Prompts** | B06 (first part), B07 (first part) |
| **Pages** | `/teach` (teacher home), `/teach/classes`, `/teach/class?id=` (roster, join code, progress), `/teach/assignments` (assign a StudyMate unit or TechKids lab), `/school` (school home), `/school/classes`, `/school/teachers`, `/school/roster-import` (CSV) |
| **Done when** | A teacher creates a class, learners join by code with guardian approval, and the teacher sees results within 1 minute |

---

## 5. Launch — closed beta to general availability (weeks 17–22)

| Step | Weeks | Do | Done when |
|---|---|---|---|
| L.1 Hardening | 17–19 | Full regression; accessibility audit; **pen test**; load test at 3× expected peak; DR restore drill; privacy review (DPIA); content QA | No open Sev-1/Sev-2; pen-test highs fixed; restore within RPO/RTO |
| L.2 Closed beta | 17–20 | 500 learners, 5 pilot schools, onboarding calls, in-app feedback, weekly beta review, support and safeguarding processes live | D30 retention ≥ 25%; no Sev-1 safety incident |
| L.3 Launch readiness | 20 | OPERATIONS.md §6.3 launch checklist; status page; help centre; Paystack live; app listing approved; marketing claims checked (BZ35–BZ36) | Checklist 100% signed |
| **L.4 General availability (Nigeria)** | **Friday 1 January 2027** (moved forward from week 22, PL-067) | Public launch with the full NGN price book | Two weeks with SLOs met and payment success ≥ 95% |

---

## 6. Phase 2 — ExamPrep, MindGames, AI, EdNet v1, schools (weeks 21–34)

### Step 2.1 — ExamPrep (weeks 21–27)

| | |
|---|---|
| **Pages** | `/learn/examprep` (my exams, readiness), `/learn/examprep/mocks` (blueprints: JAMB UTME, WAEC, NECO, BECE, Common Entrance), `/learn/examprep/cbt?id=` (CBT simulator: server timer, navigator, flag for review, autosave, resume after disconnect), `/learn/examprep/report?id=` (section breakdown, gap analysis, "add to roadmap"), `/teach/mocks` (schedule a class mock) |
| **Backend** | `examprep_functions.php`: CBT state machine, server-time deadline with grace, frozen item order, grading, predicted score after ≥ 2 mocks, remediation into StudyMate |
| **Done when** | 1,000 simulated candidates complete a mock in a load test with p95 autosave < 250 ms; exam-season change freeze scheduled |

### Step 2.2 — Realtime server and MindGames v1 (weeks 25–31)

| | |
|---|---|
| **Pages** | `/play` (MindGames hub), `/play/chess` (vs AI levels, casual, rated), `/play/chess/game?id=`, `/play/chess/puzzles` (daily puzzle), `/play/qmaths` (maths arcade and duels), `/play/leagues`, `/play/tournaments` |
| **Backend** | `services/realtime/` PHP Workerman WebSocket server (room tickets, server-side move validation, clocks, reconnect/resume), `includes/games/chess_functions.php`, Glicko-2 ratings, matchmaking within age band, preset emotes only for under-13s, PGN storage, anti-cheat signals → review queue; Q-Maths updates StudyMate mastery |
| **Done when** | 500 concurrent games in a load test; illegal moves rejected by the server; no free-text channel exists for bands 1–2 |

### Step 2.3 — Self-hosted AI platform and AI tutor beta (weeks 23–31)

| | |
|---|---|
| **Prompts** | D19, P7 |
| **Do** | Provision GPU servers (`gpu-small`, `gpu-large`) in the isolated subnet with no internet egress; deploy vLLM with the chosen open-weight models (licence register approved); embedding server; safety classifier; `iqskool_ai` MariaDB with `VECTOR` index and embedded approved content; PHP AI gateway (quotas, input/output guards, RAG, metering to `ai_usage`, SSE streaming); prompt templates from PROMPT_LOG.md Part B; eval sets and CI eval gate |
| **Pages** | `/learn/studymate/helper` (Socratic tutor, 13+ beta, guardian-enabled), AI hints in practice (after pre-authored hints), `/parent/ai` (enable/disable, usage), `/admin/ai` (deployments, prompts, evals, safety review queue) |
| **Done when** | Eval gate passed (correctness, safety, no answer leaks, reading level, latency TTFT p95 < 1.5 s); AI disabled during CBT and contests (tested); egress block verified |

### Step 2.4 — EdNet v1 (weeks 25–32)

| | |
|---|---|
| **Pages** | `/teach/resources` (library by framework, class, subject, term, week), `/teach/resource?id=` (detail, download, **assign to class**), `/teach/collections`, `/teach/planner` (planner and timetable), `/teach/lesson-plans` (+ AI draft), `/teach/ai/worksheet`, `/teach/report-comments` (class batch drafts, edit, approve), `/teach/gradebook`, `/teach/cpd` (course catalogue), `/teach/cpd/course?slug=` (units, quizzes, practicum), `/teach/certificates`, `/teach/growth` (CPD hours, time saved), `/verify-certificate` (public) |
| **Backend** | `ednet_resources_`, `ednet_workspace_`, `ednet_cpd_`, `ednet_credentials_functions.php`; signed verifiable credentials; Teacher Pro entitlement (₦5,000/month) |
| **Content** | 500+ resources for Primary 1 – JSS 3 Maths and English; first 6 CPD courses including safeguarding and teaching coding |
| **Done when** | A teacher plans a lesson with AI, assigns a resource, drafts and approves report comments, completes a CPD course and verifies the certificate on the public page |
| **eTutor** (added 2 Dec 2026) | `/teach/etutor` (links, students, classes, earnings), `/teach/etutor/classroom` (month view per class), `/teach/etutor/lesson` (live lesson), `/etutor/join` (public), `/learn/etutoring`, `/parent/etutoring`, Finance → Payouts; `etutor_functions.php`; migrations 203–211; `scripts/etutor-payouts.php` (cron on the 1st). Done when: a family joins through a link, pays for a class place, joins a live lesson, and the educator is paid for the lessons delivered that month — `scripts/auth-smoke.php` §33 and `tests/E2E/etutor-class.spec.js` |

### Step 2.5 — Schools at scale and bulk plans (weeks 29–34)

| | |
|---|---|
| **Pages** | `/school` (adoption and outcomes), `/school/seats` (₦3,500 per learner per year, reassign seats), `/school/billing` (invoices, PO, bank transfer, per-term billing), `/school/reports`, `/school/data` (exports, data-processing agreement), `/parent/billing` upgrades between Family (2 children) and Family Plus (3–5), Teacher Pro checkout |
| **Backend** | Seat-based invoicing, Flutterwave + mobile money, school SSO (Google/Microsoft) |
| **Done when** | A 600-learner school is invoiced correctly (₦2,100,000 per year) and seats can be reassigned |

### Step 2.6 — App and partner API foundation (weeks 31–34)

| | |
|---|---|
| **Prompts** | A01–A05, A08 |
| **Do** | `api_*` helpers, app tokens (adults only), scopes, problem+json errors, rate limits per plan, idempotency, outbound signed webhooks, `docs/openapi.yaml` validated in CI |
| **Done when** | Every endpoint has a feature test validated against `openapi.yaml` |

### Step 2.7 — Resource Hub: library, reader, purchases and affiliates (weeks 31–34)

| | |
|---|---|
| **Spec** | [resource-hub.md](./resource-hub.md) |
| **Pages** | `/library` (my library), `/library/read` (EPUB/PDF reader with read-aloud, offline, progress), `/library/tool` (software and ed-tools with licence keys), `/parent/library` (approve and buy per child), `/admin/resource-hub` (catalogue, safety and privacy review), `/admin/affiliates` (partners, clicks, conversions) |
| **Backend** | `resourcehub_functions.php` (library grants, purchases via the price book, reader progress), `affiliate_functions.php` (adult-only click endpoint with token and hashed IP, conversion import, postback webhook, reconciliation) |
| **Content** | First IQSkool eWorkbooks per level and storybooks (D-14); first 3–5 affiliate partners after privacy review (D-15) |
| **Done when** | A guardian approves an eBook for a child, the child reads it offline and progress syncs; an adult's affiliate click is recorded and a test conversion reconciles; no affiliate link appears on any learner page (tested) |

**Phase 2 exit gate (end of week 34):** mock-score improvement measurable after 6–8 weeks; AI tutor beta stable within GPU budget; EdNet v1 used weekly by teachers in pilot schools.

---

## 7. Phase 3 — Olympiad, quests, EdNet v2, partners (weeks 35–52)

### Step 3.1 — Olympiad (weeks 35–43)

| | |
|---|---|
| **Pages** | `/olympiad` and `/olympiad/event?slug=` (public), `/learn/olympiad` (daily challenge, my contests), `/learn/olympiad/contest?id=` (live contest, secure exam mode), `/leaderboard` (display names only), `/school/olympiad` (teams, entries), `/judge` (assigned papers, marking, appeals), `/admin/olympiad` (seasons, contests, problem sets, integrity review), `/sponsor` (funded seats and prizes, phase 3 end) |
| **Backend** | `olympiad_functions.php`: registrations and entry fees, randomised variants, live leaderboard (Redis, frozen at the end), integrity flags → human review, Glicko-2 per subject, certificates with QR verification, informatics judging on the code runner |
| **Done when** | Season 1 runs end to end (OPERATIONS.md P14) with 10,000 simulated contestants in the load test |

### Step 3.2 — Code runner and TechKids Elite/Genius (weeks 37–42)

| | |
|---|---|
| **Do** | `services/code-runner/`: PHP worker + isolate sandboxes in gVisor containers, no network, CPU/memory/time limits; Elite and Genius tracks (Python data science, web, SQL, Unity concepts) included in the matching plans |
| **Done when** | Sandbox escape and resource-exhaustion tests pass; graded runs re-executed server-side |

### Step 3.3 — Q-Code Quest, word-tile game and Q-Lang (weeks 37–46)

| | |
|---|---|
| **Pages** | `/play/qcode` (worlds, levels, Blockly → Python/JS), `/play/words` (original word-tile game: vs AI, async, timed), `/play/qlang` (phonics, spelling, Yoruba, Igbo, Hausa, French decks, pronunciation practice), `/admin/quests` (level editor) |
| **Backend** | `includes/games/qcode_functions.php` (server replay), `wordtile_functions.php` (GADDAG, hidden tile bag, kid-safe lexicon), `qlang_functions.php`; native-speaker audio; consent-gated speech-to-text on the self-hosted AI platform |
| **Done when** | Stars only awarded after server replay; tile bag never reaches the client (tested); native audio for every heritage-language word |

### Step 3.4 — EdNet v2: appraisal and Ed-Connect (weeks 39–48)

| | |
|---|---|
| **Pages** | `/school/appraisal/frameworks`, `/school/appraisal/cycles`, `/school/appraisal/observe` (offline-capable observation form), `/school/staff-cpd`, `/teach/appraisal` (self-review, evidence, sign-off, appeal), `/teach/connect` (communities), `/teach/mentoring`, `/teach/events`, `/teach/jobs`, `/teach/profile` (verified profile) |
| **Backend** | Appraisal state machine (no automated scoring; AI evidence summary only), development goals linked to CPD, moderation of all community content (adults only), job board |
| **Done when** | 5 pilot schools complete an appraisal cycle (OPERATIONS.md P16); learner accounts can't open any Ed-Connect page (tested) |

### Step 3.5 — Partner API, integrations and regional content (weeks 43–50)

| | |
|---|---|
| **Prompts** | A06, A07, A09, A10, P20 (integrations) |
| **Do** | OneRoster roster import, LTI 1.3 launch, `/developers` portal, Ghana and Kenya curricula, UK KS2–KS3 packs, non-NGN prices (when D-02 is decided) with Stripe |
| **Done when** | A partner school syncs its roster through the API; diaspora checkout works in GBP/USD |

### Step 3.6 — Production areas (weeks 45–52)

| Prompt | Output |
|---|---|
| P15 | `docs/release-management.md`: environments, PR template, weekly release train, exam-season freezes, rehearsed rollback |
| P16 | `docs/observability.md` + `docs/runbooks/`: SLOs, alerts, on-call, mock incident |
| P17 | `docs/privacy-engineering.md`: data inventory from schema, retention jobs, export/delete tested |
| P18 | `docs/billing.md`: term renewals and reminders, reconciliation, MRR report signed off by Finance |
| P19 | `docs/tracking-plan.md`: events, KPI dashboards, experiments table |
| P20 | `docs/cost-and-capacity.md`: load tests, Web Vitals, cost per active learner (hosting, GPU, messaging, payments) |

**Phase 3 exit gate (week 52):** Olympiad season 1 completed with integrity review; ≥ 5 schools completed an EdNet appraisal cycle; all P15–P20 "Done when" checks recorded.

---

## 8. Phase 4 — Ecosystem (year 2)

In priority order, each as its own step with the same structure:

1. **Ed-Connect tutor marketplace:** `/tutor` (listing, schedule, sessions, payouts), `/parent/tutors` (find and book), video sessions recorded with consent, verification pipeline (OPERATIONS.md P17).
2. **Resource creator marketplace:** `/creator` (drafts, review status, sales), payouts.
3. **CPD accreditation** for EdNet courses (decision D-11).
4. **eBook Hub:** reader with read-aloud, eWorkbooks, flashcards, offline downloads.
5. **Multi-Student Hub** for tutors and clubs.
6. **Classroom offline hub** (local cache box for schools).
7. **Learned recommendation models** (DKT) trained in-house.
8. **Scale-outs:** dedicated realtime and CBT servers, columnar analytics store, regional database clusters when triggers in DATABASE.md §12 are met.

---

## 9. Complete page inventory

Every page is one PHP file in `public/` (path = URL). **Phase** = when it ships; **Step** = where it's built.

### 9.1 Public and auth

| URL | Role | Phase | Step |
|---|---|---|---|
| `/` | Everyone | 0 | 0.6 |
| `/studymate`, `/techkids`, `/techkids/courses`, `/examprep`, `/olympiad`, `/mindgames`, `/ednet` | Everyone | 0 | 0.6 |
| `/pricing`, `/how-it-works`, `/parents`, `/schools`, `/teachers` | Everyone | 0 | 0.6 |
| `/about`, `/careers`, `/contact`, `/help`, `/help/article`, `/blog`, `/blog/post` | Everyone | 0 | 0.6 |
| `/legal/*` (terms, privacy, cookies, children-privacy, refunds, acceptable-use) | Everyone | 0 | 0.6 |
| `/search`, `/status`, `/changelog`, error pages, `sitemap.xml`, `robots.txt` | Everyone | 0 | 0.6 |
| `/register`, `/verify-email`, `/verify-phone`, `/login`, `/2fa`, `/forgot-password`, `/reset-password` | Adults, learners 13+ | 0 | 0.7 |
| `/parent-consent`, `/children/add`, `/child-login`, `/class-login` | Guardians, learners | 0 | 0.7 |
| `/checkout`, `/checkout/return` | Payers | 0 | 0.9 |
| `/verify-certificate` | Everyone | 2 | 2.4 |
| `/resource-hub`, `/resource-hub/item` | Everyone | 0 | 0.6 ✅ |
| `/library`, `/library/read`, `/library/tool` | Learners and adults | 2 | 2.7 |
| `/olympiad/event`, `/leaderboard` | Everyone | 3 | 3.1 |
| `/developers` | Everyone | 3 | 3.5 |

### 9.2 Account (all signed-in adults)

`/account/profile`, `/account/security`, `/account/devices`, `/account/notifications`, `/account/billing`, `/account/privacy`, `/account/achievements`, `/account/api-tokens` (phase 2) — Step 0.8 / 2.6.

### 9.3 Learner (`/learn`, `/play`)

| URL | Phase | Step |
|---|---|---|
| `/learn`, `/learn/rewards`, `/learn/assignments`, `/notifications` | 1 | 1.4 |
| `/learn/studymate`, `/diagnostic`, `/roadmap`, `/lesson`, `/practice`, `/review`, `/labs` | 1 | 1.2 |
| `/learn/studymate/helper` (AI tutor) | 2 | 2.3 |
| `/learn/techkids`, `/course`, `/lab`, `/project`, `/portfolio` | 1 | 1.3 |
| `/learn/examprep`, `/mocks`, `/cbt`, `/report` | 2 | 2.1 |
| `/play`, `/play/chess`, `/play/chess/game`, `/play/chess/puzzles`, `/play/qmaths`, `/play/leagues`, `/play/tournaments` | 2 | 2.2 |
| `/learn/olympiad`, `/learn/olympiad/contest` | 3 | 3.1 |
| `/play/qcode`, `/play/words`, `/play/qlang` | 3 | 3.3 |

### 9.4 Parent (`/parent`)

`/parent`, `/parent/child`, `/parent/reports`, `/parent/consent`, `/parent/wellbeing`, `/parent/approvals`, `/parent/devices`, `/parent/billing` (phase 1, step 1.5) · `/parent/ai` (phase 2, step 2.3) · `/parent/tutors` (phase 4).

### 9.5 Teacher and EdNet (`/teach`)

| URL | Phase | Step |
|---|---|---|
| `/teach`, `/teach/classes`, `/teach/class`, `/teach/assignments` | 1 | 1.7 |
| `/teach/mocks` | 2 | 2.1 |
| `/teach/resources`, `/teach/resource`, `/teach/collections`, `/teach/planner`, `/teach/lesson-plans`, `/teach/ai/worksheet`, `/teach/report-comments`, `/teach/gradebook`, `/teach/cpd`, `/teach/cpd/course`, `/teach/certificates`, `/teach/growth` | 2 | 2.4 |
| `/teach/appraisal`, `/teach/connect`, `/teach/mentoring`, `/teach/events`, `/teach/jobs`, `/teach/profile` | 3 | 3.4 |

### 9.6 School (`/school`)

| URL | Phase | Step |
|---|---|---|
| `/school`, `/school/classes`, `/school/teachers`, `/school/roster-import` | 1 | 1.7 |
| `/school/seats`, `/school/billing`, `/school/reports`, `/school/data` | 2 | 2.5 |
| `/school/olympiad` | 3 | 3.1 |
| `/school/appraisal/frameworks`, `/school/appraisal/cycles`, `/school/appraisal/observe`, `/school/staff-cpd` | 3 | 3.4 |

### 9.7 Other roles

| URL | Role | Phase |
|---|---|---|
| `/judge`, `/judge/papers`, `/judge/marking`, `/judge/appeals` | Olympiad judge | 3 |
| `/sponsor` | Sponsor | 3 |
| `/tutor`, `/tutor/listing`, `/tutor/schedule`, `/tutor/sessions`, `/tutor/payouts` | Tutor | 4 |
| `/creator` | Content creator | 4 |

### 9.8 Admin (`/admin`, staff only)

| URL | Phase | Step |
|---|---|---|
| `/admin`, `/admin/users`, `/admin/orgs`, `/admin/catalog`, `/admin/orders`, `/admin/refunds`, `/admin/features`, `/admin/audit`, `/admin/safeguarding`, `/admin/support`, `/admin/preview`, `/admin/ui` | 0 | 0.5, 0.10 |
| `/admin/content/skills`, `/admin/content/lessons`, `/admin/content/items`, `/admin/content/labs`, `/admin/content/courses` | 1 | 1.1 |
| `/admin/broadcasts`, `/admin/data-requests`, `/admin/demo-pipeline` | 1 | L.1 |
| `/admin/ai`, `/admin/exams` (blueprints), `/admin/games` (puzzles, tournaments), `/admin/ednet` (courses, credentials, resources review) | 2 | 2.1–2.4 |
| `/admin/olympiad`, `/admin/quests`, `/admin/moderation` (Ed-Connect) | 3 | 3.1–3.4 |

---

## 10. API endpoint build order

Full specifications are in [API.md](./API.md) §8. All endpoints are PHP files under `public/api/v1/`.

| Order | Group | Phase / step |
|---|---|---|
| 1 | Auth, `/me`, learners, consents, devices | 0 / 0.7–0.8 |
| 2 | Catalogue, checkout sessions, subscriptions, entitlements, `/webhooks/paystack` | 0 / 0.9 |
| 3 | StudyMate (diagnostic, practice answers, roadmap steps), sync batches, content packs | 1 / 1.2, 1.6 |
| 4 | TechKids (runs, submissions, project board, portfolio) | 1 / 1.3 |
| 5 | Home feed, rewards, notifications, SSE stream | 1 / 1.4 |
| 6 | Classes, join codes, assignments | 1 / 1.7 |
| 7 | ExamPrep CBT (start, autosave, submit, report) | 2 / 2.1 |
| 8 | MindGames (matchmaking tickets, room tickets, games, puzzles) + WebSocket protocol | 2 / 2.2 |
| 9 | AI feature endpoints + internal AI gateway | 2 / 2.3 |
| 10 | EdNet resources, workspace, CPD, credentials, public credential verification | 2 / 2.4 |
| 11 | School seats, invoices, `/webhooks/flutterwave` | 2 / 2.5 |
| 11b | Resource Hub items, library, reading progress, affiliate click, licence keys, `/webhooks/affiliate-postback` | 2 / 2.7 |
| 12 | App tokens, outbound webhooks, OpenAPI file | 2 / 2.6 |
| 13 | Olympiad (contests, registrations, submissions, leaderboard, certificates) | 3 / 3.1 |
| 14 | Quests, word game, Q-Lang | 3 / 3.3 |
| 15 | EdNet appraisal, Ed-Connect | 3 / 3.4 |
| 16 | Partner API (OneRoster, results, LTI), `/webhooks/stripe` | 3 / 3.5 |
| 17 | Tutor marketplace bookings and payouts | 4 |

---

## 11. Database migration order

Plain SQL files in `database/migrations/`, applied by `scripts/db-migrate.php`. Table designs are in [DATABASE.md](./DATABASE.md) §5.

| Range | Tables | Step |
|---|---|---|
| 001–005 | `sys_migrations`, `sys_outbox`, `sys_inbox_dedup`, `sys_idempotency_keys`, `sys_feature_switches`, `aud_audit_log` | 0.4 |
| 006–012 | `acc_users`, `acc_credentials`, `acc_oauth_identities`, `acc_learner_logins`, `acc_devices`, `acc_otp_challenges`, `acc_mfa_factors` | 0.4 |
| 013–018 | `org_*`, `prf_*` | 0.4 |
| 019–021 | `cns_*` | 0.4 |
| 022–030 | `cat_*`, `bil_*` (incl. `bil_ledger_entries`, `bil_entitlements`) + price-book seed | 0.4, 0.9 |
| 031–040 | `cur_*`, `cnt_*` | 1.1 |
| 041–047 | `sm_*` (incl. partitioned `sm_attempts`) | 1.2 |
| 048–055 | `tk_*` | 1.3 |
| 056–060 | `gm_*`, `ntf_*` | 1.4 |
| 061–064 | `cls_*`, `org_join_codes` extensions | 1.7 |
| 065–067 | `an_learning_events`, summary tables | 1.4 |
| 068–072 | `ep_*` | 2.1 |
| 073–080 | `mg_*` (chess, puzzles, tournaments, ratings) | 2.2 |
| 081–084 | `ai_*` (main DB) + `iqskool_ai` database (`rag_*`) | 2.3 |
| 085–095 | `en_educator_profiles`, `en_resources`, `en_collections`, `en_lesson_plans`, `en_report_comments`, `en_cpd_*`, `en_credential*`, `en_time_saved_log` | 2.4 |
| 096–100 | `acc_api_tokens`, webhook subscriptions | 2.6 |
| 101–110 | `ol_*` | 3.1 |
| 111–115 | `mg_quest_*`, `mg_word_lists` | 3.3 |
| 116–125 | `en_appraisal*`, `en_observations`, `en_development_goals`, `en_communities`, `en_posts`, `en_mentorships`, `en_events`, `en_job_posts`, `en_applications` | 3.4 |
| 126+ (placeholders 152–162) | `en_tutors`, `en_bookings`, `en_payouts`, marketplace tables | 4 |
| 163–170 ✅ | `rs_*` Resource Hub tables (written early so the public catalogue works) | 0.6 / 2.7 |

---

## 12. Background jobs and cron

All are PHP CLI scripts in `scripts/` or `services/workers/`, run by cron or Supervisor, and listed in `docs/deployment.md`.

| Job | Schedule | From step |
|---|---|---|
| Outbox relay (events → listeners) | Continuous (Supervisor) | 0.3 |
| Email / SMS / WhatsApp sender with retries | Continuous | 0.9 |
| Renewal reminders before each term ends (no auto-renewal) | Hourly | 0.9 |
| Payment reconciliation | Daily 02:00 WAT | 0.9 |
| Partition maintenance (add next month, archive old) | Monthly | 1.2 |
| SRS due-review refresh and streak rollover | Daily 00:05 learner time zone | 1.2, 1.4 |
| Weekly parent report | Sundays 18:00 WAT | 1.5 |
| Content pack builder | On publish + nightly | 1.6 |
| Analytics summaries and item statistics | Nightly 03:00 WAT (replica) | 1.4 |
| Leaderboard snapshot | Every 10 minutes | 2.2 |
| AI batch jobs (report comments, re-embedding, content drafts) | Nightly on `gpu-batch` | 2.3 |
| Data retention and anonymisation | Daily | 0.4 (P17 in 3.6) |
| Backups (`mariabackup`) + monthly restore test | Nightly / monthly | 0.2 |
| Credential expiry reminders | Daily | 2.4 |

---

## 13. Definition of done for every step

A step is done only when all of these are true ([a0_saas_dev.md §9.3](./a0_saas_dev.md)):

- [ ] Every page in the step renders for the right roles and returns 403/404 for others (feature tests).
- [ ] Unit tests for every new function; feature tests for every page, handler and endpoint; full suite green.
- [ ] PHPStan level 8, code style and architecture checks pass; no SQL outside `includes/`.
- [ ] Escaping, CSRF, rate limits and access checks on every new action.
- [ ] Safeguarding checklist passed for anything a learner can see (age band rules, no free chat under 13).
- [ ] Accessibility (labels, contrast, keyboard, screen reader) and mobile checks at 360 px.
- [ ] Migration numbered, never editing an applied one; install/upgrade SQL regenerated; seeds split.
- [ ] Prices shown come from the price book (no hard-coded amounts).
- [ ] Any AI feature uses only the self-hosted gateway and passed its eval set.
- [ ] Docs updated in the same commit (README, user guide, workflows, QA rows, this timeline's status).
- [ ] Screenshots of new screens; end-to-end run of the touched workflow; changelog entry; feature switch set.

---

## 14. Weekly operating rhythm during the build

| When | What |
|---|---|
| Monday | Plan the week's steps from this file; check the previous step's Done when |
| Daily | Stand-up; CI must stay green; review safety and payment alerts once live |
| Friday | Demo to the client (fortnightly sprint review); update the status column below; log prompts in PROMPT_LOG.md |
| Monthly | Steering committee: scope, budget (including GPU), risks, decisions D-01 to D-13 |

### Status tracker

The status of every step, in build order, is in [§2b](#2b-build-status-step-by-step-updated-2-dec-2026). Update it in the same pull request that finishes a step.
