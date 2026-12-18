# IQSkool — SaaS Review and Project Rating

> Owner: Lead Product Developer · Last reviewed: 2026-11-19 · Status: Current
> Purpose: an honest product and market review, and a readiness rating by layer, updated at each phase gate. The former project-rating.md is merged in (§6). What is built step by step: [a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026); open non-engineering items: [remaining-work.md](./remaining-work.md).

## 1. Built vs proven (19 Nov 2026)

| Layer | Built | Proven |
|---|---|---|
| Strategy and requirements | Complete docs, 20 ADRs, open decisions listed | Not yet validated with paying customers |
| Architecture and data | PHP 8.3 + MariaDB 11.8 modular monolith; 101 migrations; `can()` authorisation; CI with module rules | Not load-tested |
| Code | Public site; sign-in (email, Google/Facebook/LinkedIn, child PIN/picture); 14 role dashboards; Paystack checkout for prepaid terms; reports; EdNet appraisal and 20 courses; tutor marketplace with sessions; StudyMate and TechKids learner core | Tested end to end in CI (153 journey checks, 566 unit tests) and on Apache and Nginx; nothing in production |
| Content | All 38 StudyMate subjects full, each with at least 24 topics (916 topics, 4,580 practice items; Elementary in three class groups of 8 topics per subject), all 23 TechKids courses (513 quiz items), all 20 EdNet courses (82 modules, 246 quiz items) | Not yet reviewed by subject experts or used by learners |
| Operations | Processes, runbooks, checklists written; CI live | Not rehearsed |
| Market | Price book set; channels planned | No pilots yet |

## 2. Strengths

- Clear, differentiated scope: learning, exams, games, competition and teacher growth in one safe account.
- Built for local realities: curricula, ₦ pricing, bank transfer/USSD, offline, low-end phones.
- Strong safety and privacy design for children; self-hosted AI keeps data in-house.
- Simple, affordable technology (plain PHP + MariaDB) that a small team can run.

## 3. Weaknesses and risks

- **Scope:** six modules is a lot; the phased plan must be held firmly.
- **Content** is the critical path, not code.
- **Self-hosted AI** adds GPU cost and ML skills; keep AI behind the eval gate and quotas.
- **Willingness to pay** in B2C is unproven; schools are the safer channel.
- **Brand** is new (rename to IQSkool); trademark and logo pending.

## 4. Market view

Large, young, mobile-first population; strong demand for exam success; growing interest in coding; parents pay for tutoring today. Competition is fragmented (exam-prep apps, global coding apps, chess apps, paper olympiads). Schools want parent-visible results and simple pricing.

## 5. Recommendation

Hold the step order in a0_dev.md: finish phase 0 (admin, safeguarding and support; refunds and reconciliation), then the StudyMate and TechKids MVP. Secure pilot schools and subject-expert review in parallel; measure activation, mastery gains and willingness to pay in the closed beta before scaling marketing spend.

## 6. Readiness rating by layer

Scale: 0 not started · 1 planned · 2 designed · 3 built · 4 tested · 5 proven in production.

| Layer | Today | Standard project at launch | Exceptional project at launch | Next action |
|---|---|---|---|---|
| Product definition | 3 | 3 | 4 | Validate with pilot schools |
| Architecture | 4 | 3 | 4 | Load test before the beta |
| Frontend | 3 | 4 | 5 | Band themes; accessibility audit (step 0.5) |
| Backend | 3 | 4 | 5 | Admin, safeguarding, support (0.10); StudyMate and TechKids depth (1.2–1.3) |
| Database | 4 | 4 | 5 | Generated data dictionary |
| API | 2 | 3 | 4 | Step 2.6 |
| AI (self-hosted) | 2 | — | 4 | Phase 2 |
| Security | 3 | 4 | 5 | Pen test before GA |
| Child safety | 3 | 4 | 5 | DSL appointed; safeguarding queue (0.10) |
| Content | 2 | 4 | 5 | Expert review; MVP subjects completed |
| Operations | 2 | 4 | 5 | Staging, on-call, restore tests |
| Business and go-to-market | 2 | 3 | 4 | Pilot contracts |
| Documentation | 4 | 3 | 4 | Keep in sync with code (one canonical doc per topic) |

**Overall today: 2.8 / 5 — "core built and tested, not yet proven".** Target at GA: ≥ 4 on every launch-critical layer (frontend, backend, database, security, safety, content, operations).

**Launch phases:** closed beta (weeks 17–20) → GA Nigeria (1 January 2027) → phase 2 and 3 expansions per [a0_dev.md](./a0_dev.md).
