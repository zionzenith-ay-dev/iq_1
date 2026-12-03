# IQSkool — Efficiency and QA review: duplicates, overlaps and what to merge

> Owner: Lead product developer · Last reviewed: 2026-12-02 · Status: Current (review again at the end of every phase)
> Purpose: list every place where files, docs or features repeat or overlap, decide whether to **merge**, **rework**,
> **generate** or **keep**, and record the QA checks that keep the codebase lean. Built in step 0.8 — see [a0_dev.md](a0_dev.md).

## 1. How to read this

| Action | Meaning |
|---|---|
| **Merge** | Two things do the same job. Keep one, delete or redirect the other. |
| **Rework** | They overlap but both are needed. Give each a clear scope and link between them. |
| **Generate** | The same data is typed in several places. Keep one source and generate the rest. |
| **Keep** | Looks like a duplicate, but isn't. Reason given. |

Priority: **P1** = do in the current phase (it causes bugs or wrong numbers), **P2** = do before launch (19 Apr 2027),
**P3** = nice to have. Status: ✅ done in this change · ◐ partly done · ☐ to do.

## 2. Done in this change (quick wins)

| ID | What changed | Why |
|---|---|---|
| C-01 ✅ | `/admin/content/*`, `/admin/exams`, `/admin/games`, `/admin/olympiad`, `/admin/quests` moved to the role dashboards `/author/*`, `/exam-manager/*`, `/game-manager/*` | Staff with one job get one focused dashboard; admin no longer duplicates every team's tools |
| C-02 ✅ | `/creator` merged into `/author` | Same audience (content authors), two URLs |
| C-03 ✅ | `/parent/library` merged into `/library` (the page knows the viewer's role) | Same feature, two pages |
| C-04 ✅ | `/admin/safeguarding`, `/admin/moderation` → `/safeguarding/*`; `/admin/support` → `/support/*`; `/admin/orders`, `/admin/refunds`, `/admin/affiliates` → `/finance/*` | One dashboard per staff team, least privilege |
| C-05 ✅ | `templates/menus.php` deleted; every sidebar, page purpose and access rule now comes from `config/dashboards.json` (read by PHP and by `scaffold.py`) | Menus, page lists and role rules were typed in three places |
| C-06 ✅ | 134 one-per-page placeholder tests for dashboard pages replaced by one data-driven test `tests/Feature/DashboardPagesTest.php` | 134 files that only said "incomplete"; the new test checks every page, icon and role |
| C-07 ✅ | One-off generators moved from a temporary folder into `scripts/dev/generators/` with a README | Nobody could see how 60+ files were produced |
| C-08 ✅ | `.icon` style defined once (`components.css`); dashboard CSS reuses it | Same rule in two stylesheets |
| C-09 ✅ | `form_fail()` never stores passwords, codes or tokens for re-display | One fix instead of a rule in every handler |

## 3. Documentation overlaps

| ID | Files | Overlap | Action | Pri | Status |
|---|---|---|---|---|---|
| D-01 | `ARCHITECTURE.md` (1,100 lines) · `system-design.md` | Both describe the components, data flow and scaling | **Rework**: ARCHITECTURE is canonical. Cut system-design to a one-page diagram + links to ARCHITECTURE sections — **Done 19 Nov:** system-design.md is a one-page overview (targets, request flow, where each topic lives); stale money flow and course count removed | P2 | ✅ |
| D-02 | `DATABASE.md` §5 DDL · `database/migrations/*` · `database/schema.sql` | Table definitions typed twice; they drift (e.g. migrations 171–178 are only in an addendum, not in §5) | **Generate**: keep the design notes in DATABASE.md, replace DDL listings with the generated data dictionary (`scripts/db-docs.php`, step 0.4) — **Done 19 Nov:** `scripts/db-docs.php` generates docs/data-dictionary.md (91 built tables) and CI checks it after a fresh migrate; DATABASE.md §5 is labelled design intent, the dictionary is the built truth | P1 | ✅ |
| D-03 | `OPERATIONS.md` · `devops-guide.md` · `devops-roadmap.md` · `deployment.md` · `cicd-guide.md` · `release-management.md` · `observability.md` · `runbooks/` | Deploy steps, release gates and monitoring repeated | **Merge** devops-guide + devops-roadmap into one `devops-guide.md`. **Rework** OPERATIONS as the overview that links to each deep-dive (no copied steps) — **Done 19 Nov:** devops-roadmap merged into devops-guide §8; cicd-guide merged into release-management §0 (live vs planned CI checks); OPERATIONS §6.3 links to the checklists | P2 | ✅ |
| D-04 | `launch-checklist.md` · `OPERATIONS.md` §6.3 · `release-management.md` checklist · `qa-guide.md` release gates | Four go-live checklists | **Merge** into `launch-checklist.md` (launch) and `release-management.md` (every release); the others link — **Done 19 Nov:** one go-live list (launch-checklist.md, OPERATIONS items merged in) and one per-release list (release-management.md §8, moved from qa-guide §8) | P1 | ✅ |
| D-05 | `remaining-work.md` · `a0_dev.md` status tracker · `changelog.md` | What is done / left is tracked twice | **Generate** remaining-work from the a0_dev tracker (or delete it and link the tracker) — **Done 19 Nov:** engineering status only in a0_dev.md §2b; remaining-work.md now lists non-engineering items only | P2 | ✅ |
| D-06 | ADR table in `ARCHITECTURE.md` · `docs/decisions/` (only ADR-000…003 as files) | ADR-004…018 exist only inside ARCHITECTURE | **Merge**: one file per ADR in `decisions/`, ARCHITECTURE keeps a linked index — **Done 19 Nov:** ADR-004–020 written as files; ARCHITECTURE §19 is a linked index; numbering conflict fixed (see D-21) | P2 | ✅ |
| D-07 | Pricing in README, CLIENT_REQUIREMENTS, billing, business-plan, product-brief, a0_dev, API, ARCHITECTURE, `lang/en/marketing.php`, `lang/en/help.php`, `scaffold.py`, `price_book.sql` | ₦ amounts typed in 12+ places; one change means 12 edits | **Generate**: `price_book.sql` is the only source. Pages already read it. Docs keep one table in `billing.md`; others link to it. Help/marketing copy uses `{price}` placeholders filled from the price book — **Done 19 Nov:** ARCHITECTURE and product-brief price tables replaced by links to billing.md; docs that still quote prices are checked against price_book.sql by tests/Unit/DocsConsistencyTest.php | P1 | ✅ |
| D-08 | TechKids course list in `scaffold.py`, `tk_courses.sql`, `content/techkids/`, README, marketing copy, CLIENT_REQUIREMENTS, a0_dev | 23 courses typed in 7 places | **Generate**: `tk_courses.sql` is the source; scaffold and docs read or link to it — **Done 19 Nov:** ARCHITECTURE course table replaced by a link to tk_courses.sql; course counts in docs checked by DocsConsistencyTest. scaffold.py still holds its own list | P2 | ◐ |
| D-09 | Safeguarding rules in ARCHITECTURE, CLIENT_REQUIREMENTS, `safeguarding-and-child-safety.md`, `security.md`, `content-guide.md`, `resource-hub.md` | Same rules worded differently (risk of contradiction) | **Rework**: rules live in the safeguarding doc with IDs (SG-01…); other docs quote the ID — **Done 19 Nov:** rule index SG-01–SG-14 in the safeguarding doc; ARCHITECTURE §12 and security.md quote the IDs. Other docs switch to IDs when next edited | P1 | ◐ |
| D-10 | `workflows.md` · `value-pathways.md` · `page-features.md` (generated) · `user-guide.md` · `lang/en/help.php` articles | User journeys described 5 ways | **Rework**: workflows = system flows; value-pathways = business view; user-guide becomes the help-centre source (help articles generated from it) | P2 | ☐ |
| D-11 | `dashboards.csv`, `dashboards-backend.csv` (generated) · `config/dashboards.json` · `roles.md` matrix | Role → page lists in three places | **Generate** the role matrix in roles.md and both CSVs from `dashboards.json` (scaffold already reads it) | P2 | ◐ |
| D-12 | `auth-guide.md` · `security.md` · `API.md` §3 · ARCHITECTURE auth section | Sign-in rules repeated | **Rework**: auth-guide is canonical for flows; security.md for controls; others link — **Done 19 Nov:** auth-guide canonical for flows, security.md for controls; API.md §3 points to both and its stale rows (Apple sign-in, staff SSO) were corrected | P2 | ✅ |
| D-13 | `cpanel-guide.md` · `cpanel-vps-setup-guide.md` · `deployment.md` | Server setup steps overlap | **Merge** the two cPanel guides; deployment.md links — **Done 19 Nov:** one hosting-guide.md (single VPS + cPanel); deployment.md links; the obsolete .htaccess snippet replaced by the shipped public/.htaccess | P3 | ✅ |
| D-14 | `PROMPT_LOG.md` · `prompt-feedback.md` | Prompts vs final replies | **Keep** (the doc guide asks for both). Each entry links to its pair | — | ✅ |
| D-15 | `tdd-guide.md` · `qa-guide.md` | Test levels described twice | **Rework**: tdd-guide = how to write tests; qa-guide = what is checked before release — **Done 19 Nov:** tdd-guide = how to write tests (test types updated to what runs in CI); qa-guide = what is checked; environments link to devops-guide | P3 | ✅ |
| D-16 | `business-plan.md` · `new-saas-business-guide.md` worked example (now `a0_saas_biz.md`) · `business/README.md` · `ceo-roadmap.md` | Revenue and roadmap numbers repeated | **Rework**: business-plan owns numbers; the guide stays generic — **Done 19 Nov:** business-plan.md owns the numbers; bipnov-vs-iqskool and ceo-roadmap cite it; business/README is an index | P3 | ✅ |
| D-18 | `saas-review.md` · `project-rating.md` | Both rated readiness; both still said "placeholder tree only" | **Merge** into saas-review.md (review + rating, updated to the built state) — **Done 19 Nov** | P2 | ✅ |
| D-19 | `ARCHITECTURE.md` §18 delivery roadmap · `a0_dev.md` | A second, coarser build plan | **Link**: §18 points to a0_dev.md — **Done 19 Nov** | P2 | ✅ |
| D-20 | `billing.md` §2–3 · OPERATIONS · ARCHITECTURE · system-design · workflows · qa-guide · a0_dev | Described auto-renewal, dunning and grace periods, contradicting the prepaid terms that were built | **Fix**: prepaid terms with reminders everywhere (ADR-020) — **Done 19 Nov** | P1 | ✅ |
| D-21 | ADR files 002–003 · ARCHITECTURE ADR table | Same numbers, different decisions (002 payments vs modular monolith; 003 AI vs tenancy) | **Fix**: files keep their numbers; the rest renumbered 004–018 once, plus 019–020 — **Done 19 Nov** | P1 | ✅ |
| D-22 | `build-guide.md` §5 · `local-setup.md` | Local setup steps in two places | **Link**: build-guide points to local-setup — **Done 19 Nov** | P3 | ✅ |
| D-23 | `new-saas-doc-guide.md` · `new-saas-business-guide.md` · canonical docs | The guides restated specs and numbers (prices, ARR targets, file names) that had drifted from the built system | **Rework**: renamed to a0_saas_dev.md and a0_saas_biz.md; they link to the canonical docs and the price book instead of copying — **Done 19 Nov** | P1 | ✅ |
| D-17 | README "Project structure" · `file-structure.md` (generated) · `build-guide.md` | Folder lists | **Keep**: README is a 10-line summary, file-structure is the full generated tree | — | ✅ |

## 4. Code and feature overlaps

| ID | Files / URLs | Overlap | Action | Pri | Status |
|---|---|---|---|---|---|
| F-01 | `includes/auth_functions.php` · `authz_functions.php` · `consent_functions.php` · `org_functions.php` · `profile_functions.php` (placeholders) | `require_login()`, `require_role()`, guardian consent, org creation and age bands now live in auth_functions | **Rework** when those files are built: move consent → consent_functions, org/membership → org_functions, `auth_band()` → profile_functions, keep `require_*` in authz. Don't write a second version | P1 | ☐ |
| F-02 | `$_SESSION['role']` · `$_SESSION['active_role']` | Two keys for "current role" (Resource Hub reads the old one) | **Merge**: read `current_user()['active_role']` everywhere; drop `role` | P1 | ◐ (kept in sync by `dashboard_session_role()`) |
| F-03 | Handlers `contact-submit`, `school-demo-request`, `school-quote-request` | All create a ticket with the same checks | **Merge** into one `lead-submit` handler with a `kind` field (all call `site_create_ticket()`). `newsletter-subscribe` stays separate: a newsletter sign-up is not a ticket (own table, double opt-in, adults only) | P2 | ☐ |
| F-04 | `public/handlers/*` · `public/api/v1/*` | Same actions for web forms and the JSON API | **Keep** both, but neither may hold logic: both call the same `includes/*_functions.php` (already a build rule — check in review) | — | ◐ |
| F-05 | `templates/partials/field.php` · `form-field.php` (placeholder) | Same form field | **Merge**: delete `form-field.php`, keep `field.php` | P2 | ☐ |
| F-06 | Partials `card`, `module-card`, `course-card`, `resource-card`, `level-card`, `price-card`, `button` (placeholder) | Six card variants | **Rework**: one `card` partial with variants when the placeholders are built; keep price-card (different structure) | P3 | ☐ |
| F-07 | `partials/empty-state.php` · empty panel in `partials/dashboard-placeholder.php` | Same empty state | **Merge** when empty-state is reused in real dashboard pages | P3 | ☐ |
| F-08 | `/teach/resources` (EdNet teacher resources) · `/library` · Resource Hub | Three "resources" | **Rework** naming: *EdNet resources* = teacher-made, free, shared; *Resource Hub* = catalogue (own + affiliate); *Library* = what this account can open. Show EdNet resources inside `/library` for teachers in step 2.7 | P2 | ☐ |
| F-09 | Public `/teachers` · `/ednet`; `/parents` · `/how-it-works` | Marketing pages with similar copy | **Rework** copy: `/ednet` = product, `/teachers` = audience page (sign-up). Same for parents | P3 | ☐ |
| F-10 | Rate-limit numbers in handlers (`forgot-password` 5/h, `verify-email` 5/h, `two-factor` 5/5 min) · `config/auth.php` | Limits split between code and config | **Merge** all limits into `config/auth.php` | P2 | ☐ |
| F-11 | `site_public_urls()` · `sitemap.xml.php` · `smoke-test.php` · `scaffold.py` PAGES | Public URL lists | **Generate**: smoke test and sitemap already use `site_public_urls()`; next, have scaffold export public URLs to a JSON the function reads | P3 | ◐ |
| F-12 | Scaffold `STEPS` table · `a0_dev.md` steps | Step names and dates typed twice | **Generate** one from the other | P3 | ☐ |
| F-13 | 64 remaining one-per-page placeholder tests (public, auth, checkout) + 56 one-per-include unit tests | Same pattern C-06 removed for dashboards | **Rework**: replace with data-driven tests per area as each step is built; don't add new per-file placeholders | P2 | ◐ |
| F-14 | 78 empty locale files (`lang/{pcm,yo,ig,ha,fr,sw}/*.php`) | Files that only say "placeholder" | **Rework**: create a locale's files when translation starts (step 3.5); `t()` already falls back to English | P3 | ☐ |
| F-15 | 108 placeholder migrations with reserved numbers | Numbers reserved for future tables | **Keep**: numbers are reserved so phase plans stay readable; new changes always take the next free number (now 179). Never renumber | — | ✅ |
| F-16 | `scripts/smoke-test.php` · `scripts/auth-smoke.php` · `tests/E2E/*.spec.js` (placeholders) | Three end-to-end layers | **Keep** the two PHP smoke scripts as fast checks (no Node needed); Playwright specs cover browser-only behaviour (JS, offline, accessibility) | — | ✅ |
| F-17 | Email: `templates/emails/otp.php` (placeholder) · `verify-email.php` | Phone OTP vs email link | **Keep** (different channel, step 0.7 phone). Reuse `mail_html_layout()` for every email | — | ✅ |
| F-18 | `.brand` styles in `marketing.css` and `dashboard.css` | Same component | **Merge** into `components.css` | P3 | ☐ |

### Added 18 Nov 2026 (child login, reports, appraisal, courses)

| ID | Files | Overlap | Action | Pri | Status |
|---|---|---|---|---|---|
| F-19 | `scripts/auth-smoke.php` covers sign-in **and** reports, courses, appraisal | One script now tests several modules | **Rework**: split into `scripts/smoke/*.php` per module with a shared HTTP helper when it passes ~150 checks | P3 | ☐ |
| F-20 | Course text in `content/ednet/cpd/*/course.json` · `ednet_cpd_courses.sql` · `scripts/dev/generators/cpd/c*.py` | Course list in three places | **Generate**: JSON is the source; the seed is generated from it; the generator files are reference only | P2 | ◐ |
| F-21 | `profile_functions.php` (child profiles) · `auth_functions.php` (`auth_band`, learner registration) | Learner profile creation in two places | **Merge** learner-profile inserts into one `profile_create()` | P2 | ☐ |
| F-22 | Certificates: `en_credentials` (EdNet, signed) · `ol_results.certificate_code` (Olympiad, unsigned) | Two certificate systems | **Merge**: issue Olympiad certificates through `cred_issue()` when step 3.1 publishes results | P2 | ☐ |
| F-23 | `/parent/reports` (on demand) · planned weekly report email (`weekly-parent-report.php`) | Same data, two outputs | **Keep** both, built from `report_build()` only | — | ◐ |
| F-24 | `svg_*_chart()` in `view_functions.php` · placeholder `public/assets/js/charts.js` | Two chart approaches | **Keep** server-side SVG (no JS, CSP-safe); delete `charts.js` unless an interactive chart is needed | P3 | ☐ |

### Added 18 Nov 2026 (billing and marketplace)

| ID | Files | Overlap | Action | Pri | Status |
|---|---|---|---|---|---|
| F-25 | Price book rows (plans, courses) · `billing_term_amount()` for Resource Hub items | Two ways to price a term | **Merge**: create `cat_products` rows for priced Resource Hub items (kind `resource`) so every price is in the price book | P2 | ☐ |
| F-26 | `price_book.sql` appended by hand · `scripts/dev/generators/gen_seeds.py` | Generator no longer matches the seed | **Keep** the seed as the source; delete the price-book part of the generator | P3 | ☐ |
| F-27 | `bil_entitlements` (plans, courses, resources) · `rs_library_items.expires_at` · `en_cpd_enrollments` | Access stored in three places for resources and courses | **Rework**: entitlements decide access; library and enrolment rows hold progress only | P2 | ◐ |
| F-28 | Placeholder `includes/ednet_marketplace_functions.php` · new `marketplace_functions.php` | Same feature | **Merged** (placeholder removed) | — | ✅ |
| F-29 | `en_appraisals` used for school appraisal **and** marketplace ranking | One record, two purposes | **Keep**, but document that marketplace uses only signed-off, non-self appraisals | — | ✅ |

### Added 2 Dec 2026 (eTutor, IQSkool Academy classes, MindGames and the Olympiad)

| ID | Files / URLs | Overlap | Action | Pri | Status |
|---|---|---|---|---|---|
| F-30 | eTutor students (`en_etutor_students`) · school classes (`cls_classes`) · default classes | Three ways a learner "has a teacher" | **One rule**: a learner is in an IQSkool Academy class only when no school class or eTutor educator teaches them (`class_default_sync()`). Academy classes are ordinary `cls_classes` rows, so the lead tutor uses the same class, assignment and progress tools; there are no new pages | — | ✅ |
| F-31 | Learner home "Upcoming live sessions" (tutoring) · `/learn/etutoring` (class lessons) | Two lists of live lessons | **Merged**: the learner home lists tutoring sessions and eTutor lessons together, with one join rule (under-13s join with a parent, SG-05). `/learn/etutoring` stays for class details and homework | — | ✅ |
| F-32 | Tutor marketplace bookings (`en_bookings`, `/parent/tutors`) · direct eTutoring classes (`en_etutor_offers`) | Two kinds of paid live teaching | **Keep both**: the marketplace matches a top-appraised tutor one-to-one for an exam; eTutor is an educator's own students and group classes. They share the time helpers (`tutoring_local*()`, `TUTORING_MINUTES`), checkout, ledger and `en_payouts`. Merge the two payout views into one earnings page when payout transfers arrive (BL-21) | P3 | ◐ |
| F-33 | Olympiad as a separate module (`site_modules()`, header, footer, home cards, learner menu) · MindGames | The same audience and skills shown as two products | **Merged**: the Olympiad is part of MindGames. MindGames' landing page has an Olympiad section; `/olympiad` shows "MindGames ›"; in the learner menu the MindGames group starts with the hub, then the Olympiad; the `/play` hub leads with the Olympiad. The URLs stay the same | — | ✅ |
| F-34 | `/play` hub said "Coming with step 3.3" for games that are built | Stale copy | **Fixed**: the hub links every built game | — | ✅ |
| F-35 | Word tiles (`wordtile_functions.php`) · Word Grid (`wordgrid_functions.php`) · the old Tournaments page | Two word games, and a tournament page that held only the sprint | **Reuse:** Word Grid uses the same reviewed word list (`wt_words()`). **Merged:** the Tournaments page is now the Weekly Cup, which counts the sprint, the Word Grid cup board and chess puzzles together, with no separate page per event | — | ✅ |
| F-36 | Placement test · class-group gap check · subject roadmap | A gap check could have been a separate test, results page and plan | **Reused:** the gap check is the placement test with a class group; it uses the same page, handler, marking and roadmap builder. Only the choice of questions and the roadmap's starting point change, plus one roadmap column (`stage`) | — | ✅ |


## 5. QA checks (run before every push)

| Check | Command | Expected | Result (18 Nov 2026) |
|---|---|---|---|
| PHP syntax | `composer lint` | no output | ✅ |
| File plan matches the tree | `python3 scaffold.py --check` | `N/N planned files present` | ✅ 1312/1312 |
| No stale placeholders | `python3 scaffold.py --orphans` | empty | ✅ |
| Unit + feature tests | `composer test` | no failures | ✅ 479 tests: 337 pass, 142 incomplete placeholders, 0 failures |
| Public pages, dashboards need sign-in | `composer smoke` (site running) | `All checks passed` | ✅ 74 URLs + 166 dashboard entries |
| Sign-in, child login, consent, 2FA, reset, roles, social, reports, courses, appraisal, billing, marketplace | `composer smoke:auth` (site + demo data) | `All auth checks passed.` | ✅ 124 checks |
| Migrations apply on a clean database | `make fresh` or `composer migrate` on an empty DB | no errors | ✅ 178 files → 70 applied, 108 placeholders skipped |

### Review checklist for every pull request

1. Is this already done somewhere? Search `includes/` before writing a function and `docs/` before writing a section.
2. One source per fact: prices → price book; dashboards → `config/dashboards.json`; courses → `tk_courses.sql`; steps → `a0_dev.md`.
3. No logic in pages or handlers — only calls to `includes/*_functions.php`.
4. New user-facing text goes in `lang/en/`; no copy in PHP.
5. Docs: update the canonical doc and link from others; don't paste the same paragraph twice.
6. New placeholder files only through `scaffold.py`, and remove orphans with `--orphans` when a plan changes.

## 6. Next review

At the end of phase 0 (step 0.10): close every P1 above, then re-run the searches below and add new findings.

```bash
grep -rn "4,500\|450000" --include=*.md --include=*.php . | grep -v vendor
```

```bash
python3 scaffold.py --orphans
```
