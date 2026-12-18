# IQSkool — Operations Stages and Pipeline Guide

> Owner: Head of Operations · Last reviewed: 2026-11-19 · Status: Current
> Purpose: how IQSkool runs as a business — every kind of work through a defined pipeline (P1–P20), incidents, support and seasonal playbooks. Related: [observability.md](./observability.md) · [runbooks/README.md](./runbooks/README.md) · [a0_saas_biz.md](./a0_saas_biz.md)

> Companion to [CLIENT_REQUIREMENTS.md](./CLIENT_REQUIREMENTS.md) (requirements OR-01 to OR-07) and [ARCHITECTURE.md](./ARCHITECTURE.md) · dev timeline: [a0_dev.md](./a0_dev.md).
> **Purpose:** how IQSkool is taken from idea to a running, growing, safe SaaS business, and how every kind of work flows through a defined pipeline.
> **Version:** 1.0 · **Date:** 2026-11-17

---

## Contents

1. [Operating model at a glance](#1-operating-model-at-a-glance)
2. [The SaaS lifecycle: 11 stages](#2-the-saas-lifecycle-11-stages)
3. [Operational functions (the "Ops" disciplines)](#3-operational-functions)
4. [Complete pipeline guide](#4-complete-pipeline-guide)
   - P1 Product · P2 Code CI/CD · P3 Mobile release · P4 Database migration · P5 Content · P6 AI model (MLOps) · P7 Data and analytics · P8 Customer lifecycle (B2C) · P9 School sales (B2B) · P10 Order-to-cash · P11 Support · P12 Incident · P13 Safeguarding · P14 Olympiad and events · P15 EdNet course and certification · P16 EdNet appraisal cycle · P17 EdNet tutor and educator verification
5. [Environments, branching and release calendar](#5-environments-branching-and-release-calendar)
6. [Runbooks and checklists](#6-runbooks-and-checklists)
7. [Operating cadence](#7-operating-cadence)
8. [KPI dashboards](#8-kpi-dashboards)
9. [Ops tooling stack](#9-ops-tooling-stack)

---

## 1. Operating model at a glance

```mermaid
flowchart LR
  S1[1 Discovery] --> S2[2 Plan & Design] --> S3[3 Foundation Build] --> S4[4 MVP Build] --> S5[5 Test & Harden]
  S5 --> S6[6 Closed Beta] --> S7[7 Launch] --> S8[8 Operate]
  S8 --> S9[9 Grow & Optimise] --> S10[10 Scale & Expand]
  S10 -.new module / market.-> S1
  S8 -.retire feature.-> S11[11 Sustain / Sunset]
```

Three rules hold across all stages:
1. **Every piece of work enters through a pipeline** (§4). Nothing reaches production, learners or parents by a side door.
2. **Every stage has an exit gate** with named evidence and a named approver.
3. **Child safety and privacy are checked at every gate.** They aren't a separate phase.

---

## 2. The SaaS lifecycle: 11 stages

### Stage 1 — Discovery and validation (month 0–1)

| | |
|---|---|
| **Goal** | Confirm the problem, customers, pricing and content scope before building |
| **Activities** | 20+ parent interviews (NG + diaspora), 10 teacher/school interviews, 10 learner co-design sessions (with consent); competitor teardown; pricing survey (Van Westendorp); curriculum audit (NERDC Primary 1 – JSS 3 Maths + English); content licensing outreach; legal scan (NDPA, GDPR, COPPA, trademarks) |
| **Outputs** | Validated personas, priced plans, MVP scope, content plan, DPIA draft, signed CLIENT_REQUIREMENTS.md |
| **Owners** | Lead Product Developer (A), Curriculum lead, DPO |
| **Exit gate** | Client sign-off; ≥ 5 schools agree to pilot; top 3 parent problems confirmed |

### Stage 2 — Plan and design (month 1–2)

| | |
|---|---|
| **Goal** | Turn requirements into designs, backlog and architecture decisions |
| **Activities** | User journeys per age band; wireframes → high-fidelity designs; design system v1; ADRs accepted; backlog with estimates; release plan; analytics event plan; threat model; test strategy |
| **Outputs** | Figma designs, design-system component gallery (`/admin/ui`) skeleton, prioritised backlog, ADRs, threat model, tracking plan |
| **Exit gate** | Usability test with 10 children across bands (≥ 80% task success); architecture review passed |

### Stage 3 — Foundation build (month 0–2, in parallel with Stage 2)

| | |
|---|---|
| **Goal** | Build the platform that every module depends on |
| **Activities** | Repository structure (`scaffold.py`), CI/CD (P2), Terraform + Ansible infrastructure, observability; identity, households, consent, catalogue/price book, checkout, entitlements; marketing site in Next.js |
| **Exit gate** | End-to-end flow in staging: sign up → add child → consent → pay → see entitlements; security review passed |

### Stage 4 — MVP build (month 2–5)

| | |
|---|---|
| **Goal** | Deliver StudyMate + TechKids MVP and the Android app |
| **Activities** | Two-week sprints, client demo every sprint; content production in parallel (P5); load tests on key paths |
| **Exit gate** | All "Must" FRs for phase 1 pass acceptance criteria; performance budgets met on real low-end devices |

### Stage 5 — Test and harden (overlaps month 4–5)

| | |
|---|---|
| **Activities** | Full regression; accessibility audit; pen test; privacy review; load and soak tests (exam-season profile); chaos tests (DB failover, Redis loss, provider outage); DR restore drill; content QA pass |
| **Exit gate** | No open Sev-1/Sev-2 bugs; pen test highs fixed; DR drill within RPO/RTO |

### Stage 6 — Closed beta (month 4–5)

| | |
|---|---|
| **Goal** | Prove learning value and stability with real users |
| **Activities** | 500 learners + 5 pilot schools; onboarding calls; in-app feedback; weekly beta review; support process live (P11); safeguarding process live (P13) |
| **Exit gate** | D30 retention ≥ 25%; ≥ 60% of active learners gain mastery; NPS (parents) ≥ 30; no Sev-1 safety incident |

### Stage 7 — Launch (month 5)

| | |
|---|---|
| **Sequence** | Public beta (soft launch, NG only) → general availability (GA) |
| **Activities** | Launch checklist (§6.3); payments live; status page; help centre; marketing campaign; press kit; school onboarding kits; app store listing |
| **Exit gate** | 2 weeks of GA with SLOs met and payment success ≥ 95% |

### Stage 8 — Operate (continuous)

| | |
|---|---|
| **Goal** | Keep the service reliable, safe, supported and compliant every day |
| **Activities** | On-call; incident management (P12); support (P11); safeguarding (P13); content updates (P5); weekly releases (P2/P3); cost monitoring (FinOps); daily data checks (P7) |
| **KPIs** | SLOs, ticket SLAs, safety SLAs, crash-free rate, payment success, GPU utilisation |

### Stage 9 — Grow and optimise (month 6+)

| | |
|---|---|
| **Activities** | Funnel experiments (P8); pricing and packaging tests; referral programme; school sales (P9); lifecycle messaging; feature adoption analysis; AI tutor quality improvements (P6) |
| **KPIs** | Activation rate, free → paid conversion, churn, LTV/CAC, school seats |

### Stage 10 — Scale and expand (month 8+)

| | |
|---|---|
| **Activities** | New modules (ExamPrep, MindGames, Olympiad); new countries (Ghana, Kenya, UK diaspora curriculum packs); new languages; extracting services when load requires it; regional data hosting; partner API |
| **Gate per expansion** | Content ready + local payments + local legal review + localised support + market-specific launch checklist |

### Stage 11 — Sustain or sunset (continuous)

| | |
|---|---|
| **Goal** | Retire what doesn't work, without hurting learners |
| **Rules** | Features with < 5% adoption after 2 quarters are reviewed; retirement needs 60 days' notice to users, data export, and migration of progress to a replacement; API sunsets follow API.md §13 |

---

## 3. Operational functions

| # | Function | Mission | Key responsibilities | Cadence | Primary KPIs |
|---|---|---|---|---|---|
| 1 | **DevOps / SRE** | Keep the platform fast and up | CI/CD, infrastructure as code, on-call, capacity, DR | Daily checks, weekly reliability review | SLO attainment, MTTR, change failure rate, deploy frequency |
| 2 | **SecOps** | Keep data and systems secure | Vulnerability management, access reviews, secrets, WAF, pen tests, security incidents | Weekly vuln triage, quarterly access review | Critical vulns open > 7 days (target 0), MFA coverage 100% |
| 3 | **DataOps** | Trustworthy data | Event tracking, the analytics tables in MariaDB (on a replica), data quality, dashboards, retention jobs | Daily data-quality checks | Pipeline freshness < 15 min, data-quality test pass rate |
| 4 | **MLOps** (self-hosted AI) | Safe, useful, affordable AI | Model serving, GPU capacity, evals, fine-tuning, prompt registry, AI safety review | Daily GPU review, per-change eval gate | Helpfulness ≥ 80%, safety violations, TTFT p95, GPU cost/learner |
| 5 | **ContentOps** | Accurate, licensed, localised content | Authoring, review, localisation, media, item calibration, content packs | Weekly content release | Items published, error reports per 1,000 items, review cycle time |
| 6 | **RevOps / Billing Ops** | Get paid correctly | Price book, payment providers, renewal reminders, refunds, invoices, reconciliation, tax | Daily reconciliation, monthly close | Payment success, involuntary churn, DSO for schools |
| 7 | **Customer Success** | Help schools and families get value | School onboarding, teacher training, health scores, renewals, impact reports | Termly school reviews | Seat utilisation, renewal rate, NPS |
| 8 | **Support** | Solve problems fast | Help centre, tickets, chat, WhatsApp support, bug triage | Daily queue review | First response time, resolution time, CSAT |
| 9 | **Trust & Safety** | Protect children | Moderation, safeguarding cases, reporting tools, policy, law-enforcement liaison | Daily queue, monthly policy review | Reports triaged within SLA, repeat offences |
| 10 | **Events Ops** | Fair, exciting competitions | Olympiad seasons, chess tournaments, integrity review, certificates, prizes | Per event | Participation, integrity cases resolved, NPS |
| 11 | **School Ops** | Smooth B2B delivery | Rosters, seat licences, invoices, school SSO, data-sharing agreements | Start of each term | Time-to-first-assignment, roster errors |
| 12 | **FinOps** | Spend wisely | Cloud and GPU cost tracking, reserved capacity, cost per learner, budgets and alerts | Weekly cost review | Infra cost per active learner, GPU utilisation ≥ 60% |
| 13 | **Educator Programmes Ops** (EdNet) | Grow and certify educators | CPD course catalogue and cohorts, facilitators, certification exams and credential issuing/revocation, accreditation with teacher bodies, appraisal framework templates and school appraisal support, Ed-Connect community management, tutor verification | Weekly cohort review; termly appraisal support window | Course completion rate, certificates issued, appraisal cycles completed, educator NPS, verification turnaround |

**Compliance** (DPO) runs across all functions: DPIAs for new features, records of processing, data subject requests, breach response and regulator contact.

---

## 4. Complete pipeline guide

### P1 — Product pipeline (idea → measured outcome)

```mermaid
flowchart LR
  A[Idea / feedback / data insight] --> B[Triage<br/>weekly product review]
  B --> C[Discovery<br/>problem, evidence, sizing]
  C --> D[Spec<br/>PRD + acceptance criteria + tracking plan]
  D --> E[Design<br/>flows, UI, band variants, safety review]
  E --> F[Ready for dev<br/>estimated, DoR met]
  F --> G[Build<br/>P2 / P3 / P5]
  G --> H[Release behind flag<br/>canary / A-B]
  H --> I[Measure<br/>KPI vs hypothesis]
  I --> J{Keep, iterate or remove}
```

| Step | Gate / artefact |
|---|---|
| Triage | Scored with RICE; tagged by module and persona |
| Discovery | Problem statement, evidence, success metric |
| Spec | PRD with acceptance criteria; **privacy and safety checklist**; analytics events |
| Definition of Ready | Designs final, dependencies clear, estimate agreed, test cases drafted |
| Measure | Experiment readout within 2–4 weeks of full rollout |

### P2 — Code CI/CD pipeline

```mermaid
flowchart LR
  PR[Pull request] --> L[php -l + PHPStan + code style]
  L --> U[PHPUnit unit + feature tests]
  U --> B[Table-prefix, SQL-placement and migration checks]
  B --> SEC[SAST + dependency + secret scan]
  SEC --> API[OpenAPI diff gate]
  API --> BLD[Build release artifact + Docker image + SBOM]
  BLD --> PRE[Preview env per PR]
  PRE --> E2E[Playwright E2E + Lighthouse budgets]
  E2E --> REV[Code review x1-2 + approval]
  REV --> MAIN[Merge to main]
  MAIN --> STG[Deploy staging + migrations P4]
  STG --> SMK[Smoke + contract tests]
  SMK --> CAN[Production: deploy to 1 app server]
  CAN --> MON{Errors and SLOs OK?}
  MON -- yes --> FULL[All app servers]
  MON -- no --> RB[Switch current symlink back]
```

| Stage | Tooling | Blocking? |
|---|---|---|
| Syntax, static analysis, style | `php -l` (blocking now), **PHPStan** (`phpstan.neon`, level 3 → 8 step by step), **PHP-CS-Fixer** (`.php-cs-fixer.dist.php`) | `php -l` yes; PHPStan and style report-only until the first baseline is clean |
| Browser journeys | **Playwright** (`tests/E2E`, `playwright.config.js`; desktop and phone) and **axe-core** (`scripts/a11y-check.js`) | Yes |
| Unit and feature tests | **PHPUnit** (unit tests per function; feature tests over real HTTP against a fresh MariaDB per run) | Yes |
| Module rules | Small PHP scripts: SQL only in `includes/`, table prefixes respected, tenant helper used, migrations unchanged | Yes |
| Security scans | Semgrep (PHP rules), `composer audit`, gitleaks, Trivy (images) | Yes for high/critical |
| API contract | OpenAPI lint (Redocly CLI) + breaking-change diff (oasdiff) + response validation in feature tests | Yes |
| Build | Release tarball (code + `composer install --no-dev`) and Docker image; SBOM (Syft) | Yes |
| Preview environment | Docker Compose stack per PR (PHP-FPM, Nginx, MariaDB, Redis) with seeded demo data | — |
| E2E + performance | Playwright (`--trace off` by default) on money, CBT and game journeys; Lighthouse CI; page-weight check | Yes |
| Review | CODEOWNERS; 2 approvals for auth, billing, consent, safeguarding and data deletion | Yes |
| Deploy | Ansible/CI: upload release to `releases/<version>`, run migrations, switch the `current` symlink, reload PHP-FPM; feature switches in `sys_feature_switches` | — |
| Progressive delivery | One app server first, then all; feature switches for gradual exposure; instant rollback by symlink | Yes |

Sample GitHub Actions workflow (`.github/workflows/ci.yml`):

```yaml
name: ci
on:
  pull_request:
  push:
    branches: [main]

jobs:
  verify:
    runs-on: ubuntu-latest
    services:
      mariadb:
        image: mariadb:11.8
        env: { MARIADB_ROOT_PASSWORD: ci, MARIADB_DATABASE: iqskool_test }
        ports: ["3306:3306"]
      redis:
        image: redis:7
        ports: ["6379:6379"]
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with: { php-version: '8.3', extensions: pdo_mysql, redis, sodium, intl, tools: composer }
      - run: composer install --no-interaction --prefer-dist
      - run: find . -name '*.php' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l
      - run: vendor/bin/phpstan analyse --level=8
      - run: vendor/bin/php-cs-fixer fix --dry-run --diff
      - run: php scripts/check-architecture.php     # SQL only in includes/, prefixes, tenant helper
      - run: php scripts/db-migrate.php --check      # applied migrations unchanged
      - run: php scripts/db-migrate.php && php scripts/db-seed.php --demo
      - run: vendor/bin/phpunit
      - run: composer audit
      - run: php scripts/docs-drift.php              # generated docs up to date

  e2e:
    needs: verify
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - run: docker compose -f infra/compose.ci.yml up -d --wait
      - run: docker compose exec -T app php scripts/db-migrate.php && docker compose exec -T app php scripts/db-seed.php --demo
      - run: npx playwright test --trace off
      - run: npx @lhci/cli autorun

  deploy-staging:
    if: github.ref == 'refs/heads/main'
    needs: [verify, e2e]
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - run: make release                         # tarball + SBOM
      - run: make deploy ENV=staging              # Ansible: upload, migrate (expand-only), switch symlink, reload php-fpm
      - run: make smoke ENV=staging
      # production promotion is a separate, approved workflow (weekly release train)
```

**DORA targets:** deploy to production at least daily (web/API); lead time < 2 days; change failure rate < 15%; MTTR < 1 hour.

### P3 — PWA and Android (TWA) release pipeline

| Step | Detail |
|---|---|
| PWA | Ships with every web release; the service worker version bumps on each release and refreshes cached pages and assets |
| Device lab | Automated smoke tests on low-end Android profiles (2 GB RAM, Android 9–14) plus manual checks on 3–5 physical devices |
| TWA wrapper | Built only when the wrapper changes (icon, splash, permissions, Digital Asset Links); Play Store staged rollout 5% → 20% → 50% → 100% |
| Gates | Crash-free ≥ 99.5% and ANR rate below the Play threshold before each rollout step; offline pack sync tested on 2G/3G profiles |
| Compatibility | The web app serves all wrapper versions; a minimum wrapper version can be enforced only for security |

### P4 — Database migration pipeline

1. Migration written as a numbered plain-SQL file in `database/migrations/` and reviewed with the feature PR; `scripts/db-migrate.php` regenerates `schema.sql`, `install.sql` and `upgrade.sql`.
2. CI runs it on a production-size anonymised snapshot and reports lock time and duration (prefer `ALGORITHM=INSTANT` / `INPLACE, LOCK=NONE`).
3. **Expand** (additive) migrations deploy before the app; **contract** (removing) migrations deploy at least one release later.
4. Backfills run as throttled background jobs, never inside the migration.
5. Rollback plan documented for every migration; binlog position noted (point-in-time recovery) before risky changes. Applied migrations are never edited.

### P5 — Content pipeline

```mermaid
flowchart LR
  P[Content plan<br/>skill graph gaps] --> A[Author draft<br/>+ optional AI batch draft]
  A --> R1[Peer review]
  R1 --> R2[Subject-expert review]
  R2 --> L[Localisation<br/>+ native-speaker audio]
  L --> QA[Content QA<br/>render, accessibility, licence check]
  QA --> PUB[Publish versioned]
  PUB --> PACK[Build offline packs]
  PUB --> CAL[Live calibration<br/>IRT stats from P7]
  CAL --> FIX[Flag weak items → revise]
```

| Gate | Rule |
|---|---|
| Licence | Every item and asset records `source` and `licence`; unlicensed content can't be published |
| AI-drafted content | Always human-reviewed by two people; marked as AI-assisted in the audit trail |
| Cultural review | Names, contexts, currencies and images reviewed for relevance and bias |
| Accessibility | Alt text, captions, read-aloud script |
| Calibration | Items with poor discrimination or > 3 error reports are pulled for revision |

Weekly content release; emergency correction within 24 h for wrong answers.

### P6 — AI model pipeline (MLOps, self-hosted)

```mermaid
flowchart LR
  C[Candidate model / adapter / prompt change] --> LIC[Licence check<br/>commercial use allowed]
  LIC --> FT[Fine-tune LoRA / DPO<br/>isolated training pool]
  FT --> EV[Eval gate<br/>correctness, safety, answer-leak,<br/>reading level, African languages, latency]
  EV --> RT[Red team review]
  RT --> REG[Register in model registry<br/>model card + approval]
  REG --> SH[Shadow traffic<br/>no user impact]
  SH --> CAN[Canary 5% → 50% → 100%]
  CAN --> MON[Monitor: helpfulness, safety flags,<br/>TTFT, GPU cost]
  MON -->|regression| RB[Roll back to previous deployment]
```

| Stage | Exit criteria |
|---|---|
| Licence check | Licence recorded in the register; legal approval for new licence types |
| Eval gate | Equal or better than the current deployment on all eval sets; zero critical safety failures |
| Red team | Child-safety scenarios, jailbreaks, personal-data extraction |
| Shadow | 48 h of mirrored traffic without safety regressions |
| Canary | Helpfulness and safety metrics stable; TTFT p95 < 1.5 s |

Prompt templates follow the same pipeline (versioned in the prompt registry; see [PROMPT_LOG.md](./PROMPT_LOG.md) Part B).

### P7 — Data and analytics pipeline

```mermaid
flowchart LR
  APP[Pages and handlers emit xAPI-style events] --> ING[POST /api/v1/events + server-side events]
  OUT[sys_outbox → PHP listeners] --> ING
  ING --> VAL[Validation against tracking plan<br/>+ PII check]
  VAL --> CH[(an_learning_events<br/>partitioned MariaDB table)]
  CH --> MV[Nightly PHP summary jobs on a replica]
  MV --> DASH[Dashboards: product, school, parent, ops]
  MV --> ML[Training data: BKT/IRT/recommendations]
  VAL -->|invalid| DLQ[Dead-letter queue + alert]
```

- Tracking plan is the contract; unknown events are rejected.
- Daily data-quality tests (row counts, nulls, freshness, duplicates).
- Analytics use pseudonymous learner IDs only; no names or contact details.

### P8 — Customer lifecycle pipeline (B2C)

| Stage | Goal | Key actions | Metric |
|---|---|---|---|
| Awareness | Reach parents | WhatsApp communities, school partnerships, free Olympiad qualifiers, SEO, referrals | Reach, visits |
| Acquisition | Sign up | Simple phone-OTP signup; free plan | Signup conversion |
| Activation | First "aha" in 24 h | Add child → diagnostic → first mastery win → first parent report | Activation rate (target ≥ 50%) |
| Engagement | Daily habit | Streaks, roadmap, quests, reminders within quiet hours | WAU/MAU, active days |
| Conversion | Upgrade to paid | Value moments (locked course, AI quota, mock report) → offer; per-term pricing | Free → paid ≥ 5% |
| Retention | Stay subscribed | Weekly report, term-start campaigns, exam countdowns | Monthly churn ≤ 6% |
| Expansion | Add children / higher tier | Family plan, Elite/Genius upsell | Net revenue retention |
| Advocacy | Refer others | Referral rewards, success stories (with consent) | Referral share of signups |
| Win-back | Recover churned | Exam-season offers, new module launches | Reactivation rate |

### P9 — School sales pipeline (B2B)

| Stage | Exit criteria | Owner |
|---|---|---|
| Lead | School identified (inbound, Olympiad participation, referral) | Sales |
| Qualified | Decision maker, budget cycle, learner count known | Sales |
| Demo | Proprietor and lead teacher have seen the product | Sales + CS |
| Pilot (4–8 weeks, free or discounted) | Success criteria agreed in writing; teachers trained | CS |
| Proposal | Seat count, price, data-sharing agreement | Sales |
| Contract | Signed order + DPA; PO / invoice issued | Sales + Finance |
| Onboarding | Roster imported, classes created, first assignments in week 1 | School Ops |
| Adoption | ≥ 70% seat utilisation by week 4 | CS |
| Renewal / expansion | Termly impact report; renewal 60 days before expiry | CS |

### P10 — Order-to-cash pipeline

1. **Checkout session** created server-side (price from the price book, never from the client).
2. Customer pays via Paystack / Flutterwave / Stripe (card, transfer, USSD, mobile money).
3. **Webhook** received → stored raw → verified with the provider's API.
4. Subscription activated → entitlements written → cache invalidated → receipt sent.
5. Renewal: everything is prepaid per term with no auto-renewal ([billing.md §2–3](./billing.md)) → reminders 14 and 3 days before the end date (schools: next-term invoice 30 days before) → at the end date access returns to Free (progress kept).
6. **Daily reconciliation** of provider settlements against payments; mismatches create finance tickets.
7. Refunds: self-serve within 7 days of first payment; otherwise via support with approval.
8. Monthly close: revenue recognition, VAT returns, school AR ageing.

### P11 — Support pipeline

| Tier | Who | Scope | SLA (first response) |
|---|---|---|---|
| Tier 0 | Help centre, in-app guides, WhatsApp FAQ bot (rule-based or self-hosted AI, adults only) | How-to, billing basics | Instant |
| Tier 1 | Support agents | Account, billing, content errors | ≤ 8 business hours (≤ 2 h for schools) |
| Tier 2 | Product specialists / CS | Complex issues, school setup | ≤ 1 business day |
| Tier 3 | Engineering on-call | Bugs, incidents | Per incident severity |

Support only talks to **adults** (guardians, teachers). Learner-reported problems go through an in-app report that notifies the guardian or teacher. Bugs are logged with reproduction steps, device and network type, then linked to the P1 backlog.

### P12 — Incident pipeline

| Severity | Definition | Response | Comms |
|---|---|---|---|
| **Sev-1** | Outage of login, learning or payments for many users; data breach; child-safety emergency | Page on-call within 5 min; incident commander; war room | Status page within 15 min; updates every 30 min |
| **Sev-2** | Major feature degraded (e.g. CBT saving slow, AI tutor down) | Response within 30 min | Status page if user-visible |
| **Sev-3** | Minor bug with workaround | Next business day | Release notes |
| **Sev-4** | Cosmetic | Backlog | — |

Flow: detect (alert / report) → triage and assign severity → mitigate (rollback, feature flag off, scale up) → resolve → communicate → **blameless post-mortem within 5 business days** with action items tracked to completion. Data breaches also trigger the DPO breach process (NDPC notification within 72 h where required).

### P13 — Safeguarding pipeline

```mermaid
flowchart LR
  SIG[Signal: report button, moderation flag,<br/>AI safety escalation, teacher/parent report] --> TRI[Trust & Safety triage]
  TRI -->|immediate risk| DSL[Designated Safeguarding Lead<br/>within 1 hour]
  TRI -->|policy breach| ACT[Action: remove content, warn, restrict, block]
  DSL --> EXT[Contact guardian / school / authorities as required]
  ACT --> LOG[Case record + evidence preserved]
  DSL --> LOG
  LOG --> REV[Monthly review: trends, policy updates]
```

| Signal type | SLA |
|---|---|
| Possible risk of harm to a child | DSL review within **1 hour**, 24/7 |
| Inappropriate content or behaviour | Triage within **4 hours** |
| Other reports | Within **24 hours** |

All Trust & Safety staff are background-checked and trained; their access to case data is logged.

### P14 — Olympiad and events pipeline

| Phase | Timing | Activities |
|---|---|---|
| Plan | T−8 weeks | Season calendar (avoid exam windows), divisions, rules, prizes, partners |
| Content | T−6 weeks | Problem setting, double review, difficulty testing, variants per candidate |
| Registration | T−4 to T−1 weeks | Learner and school-team sign-up; guardian consent for proctored finals |
| Readiness | T−3 days | Load test at 2× expected contestants; pre-warm rooms; staffed war room plan |
| Contest day | T | Live monitoring; support desk; frozen leaderboard near the end |
| Integrity review | T+1 to T+5 days | Review flags; decisions recorded; appeals window |
| Results | T+7 days | Publish results; certificates; ratings update; school reports |
| Retro | T+14 days | Participation, incidents, integrity stats, NPS → next season |

### P15 — EdNet course and certification pipeline

| Step | Detail | Gate |
|---|---|---|
| 1. Needs analysis | From appraisal development goals, school requests, educator surveys, accreditation requirements | Course brief approved by Educator Programmes lead |
| 2. Design | Learning outcomes, units, practicum task, assessment blueprint, CPD hours | Instructional design review |
| 3. Build | Content via the content pipeline (P5); videos with captions; offline version | Content QA + licence check |
| 4. Accreditation (optional) | Submit to teacher-registration / CPD body where applicable | Only claim points once granted |
| 5. Pilot | Cohort of 20–50 educators; collect feedback and completion data | Completion ≥ 60%, satisfaction ≥ 4/5 |
| 6. Launch | Publish to catalogue; school assignment enabled | Product + Educator Programmes sign-off |
| 7. Certification | Exam item bank built and calibrated; pass marks set; proctoring rules | Psychometric review |
| 8. Issue | Credential signed and published with verification code; CPD log updated | Automatic on passing criteria |
| 9. Maintain | Annual content review; expiry reminders 60 days before; renewal path; revocation process for misconduct or fraud | Revocation needs two approvers and a recorded reason |

### P16 — EdNet appraisal cycle pipeline (per school)

```mermaid
flowchart LR
  SET[Set up: framework, appraisers,<br/>calendar, DPA signed] --> KO[Kick-off: briefing for staff]
  KO --> SELF[Self-review + goals]
  SELF --> OBS[Lesson observations<br/>+ evidence + surveys]
  OBS --> MGR[Appraiser review]
  MGR --> MOD[Moderation / calibration meeting]
  MOD --> SIGN[Sign-off + educator acknowledgement]
  SIGN --> APP{Appeal?}
  APP -- yes --> REV[Independent review] --> SIGN
  APP -- no --> DEV[Development plan → CPD courses P15]
  DEV --> NEXT[Mid-cycle check-in]
```

| Rule | Detail |
|---|---|
| Fairness | Learner outcomes and surveys are context only; no automated ratings; AI only summarises submitted evidence |
| Transparency | Educators see the framework, all evidence and all comments on their record |
| Support | Customer Success runs a setup session per school and a support window during each cycle |
| Data | Appraisal records are school-owned employee data; retention per the school's HR policy |

### P17 — EdNet tutor and educator verification pipeline

| Step | Detail | SLA |
|---|---|---|
| 1. Application | Profile, subjects, levels, references | — |
| 2. Identity check | Government ID + liveness check | ≤ 2 business days |
| 3. Credential check | Teaching registration or qualification verification | ≤ 5 business days |
| 4. Background check | Where lawfully available in the country; renewed every 2 years | Per provider |
| 5. Safeguarding course + certificate | Mandatory (P15) | — |
| 6. Trial session review | One reviewed session (recorded with consent) | ≤ 5 business days |
| 7. Listing | Tutor listed in Ed-Connect marketplace | — |
| 8. Ongoing monitoring | Reviews, complaints, safeguarding signals (P13); re-verification on expiry | Continuous |

Any safeguarding concern **immediately suspends** a listing pending the P13 process.

---

## 5. Environments, branching and release calendar

| Environment | Purpose | Data | Deploys |
|---|---|---|---|
| Local | Development | Seeded fake data (docker compose) | — |
| Preview | Per-PR review | Seeded fake data | Every PR |
| Staging | Pre-production, UAT | Synthetic data only, **never real child data** | Every merge to `main` |
| Production | Live | Real data | Release train (daily for web/API, fortnightly for mobile stores) |

**Branching:** trunk-based. Short-lived feature branches; feature flags for unfinished work; release tags for mobile.

**Change-freeze calendar (Nigeria first, others added per market):**

| Window | Rule |
|---|---|
| JAMB UTME window and the 2 weeks before | No risky changes to ExamPrep/CBT; bug fixes only |
| WAEC / NECO exam periods | Same for ExamPrep |
| Olympiad contest days | Freeze for Olympiad, realtime and identity services |
| Start of school term (first 2 weeks) | No changes to school onboarding, rosters or billing |
| Black Friday / back-to-school promotions | Billing and checkout freeze 48 h before |

---

## 6. Runbooks and checklists

### 6.1 On-call

- Primary + secondary on-call rotation (weekly), with escalation to tech lead then CTO.
- Alerts must be **actionable** and linked to a runbook; noisy alerts are fixed within a sprint.
- Handover note every rotation: open incidents, risky changes, known issues.

### 6.2 Core runbooks (stored in `docs/runbooks/`)

| Runbook | Trigger | First actions |
|---|---|---|
| API error rate spike | 5xx > 2% for 5 min | Check latest deploy → roll back; check DB and Redis health |
| Database failover | Primary unavailable | Confirm automatic failover; verify app reconnects; check replication |
| Redis loss | Cache cluster down | App degrades to DB; rebuild leaderboards from PG snapshots |
| Payment provider outage | Payment success < 80% | Switch default provider for region (Paystack ↔ Flutterwave); banner for users |
| WhatsApp/SMS outage | Delivery failures | Fail over SMS ↔ WhatsApp ↔ email; delay non-urgent reports |
| **AI GPU saturation** | Queue depth or TTFT above threshold | Scale GPU pool; route more traffic to Fast LLM; lower per-learner quotas temporarily; clients fall back to pre-authored hints. **Never** fall back to an external AI API |
| AI safety regression | Spike in safety flags | Roll back model/prompt deployment; open safety incident |
| Code runner abuse | CPU / sandbox anomalies | Block offending accounts; tighten limits; review sandbox logs |
| Data breach suspected | Security alert | Contain, preserve evidence, DPO notified immediately, start P12 Sev-1 |
| DR region failover | Primary region down | Follow DR plan; restore from cross-region backups; DNS switch; communicate |

### 6.3 Launch checklist (GA)

The single go-live checklist is [launch-checklist.md](./launch-checklist.md); the checklist for every release is in [release-management.md §8](./release-management.md). (Merged 19 Nov 2026 so there is one list each.)

### 6.4 Exam-season readiness checklist (run T−4 weeks)

- [ ] Load test at 3× last year's peak for ExamPrep and StudyMate
- [ ] Pre-scale API, workers, DB replicas and GPU pool; reserved capacity confirmed
- [ ] Change freeze scheduled (§5)
- [ ] Content: all mock blueprints and items for the exam year reviewed
- [ ] Offline packs for exam subjects published
- [ ] Support rota extended (evenings and weekends)
- [ ] Parent comms scheduled (exam countdown, study plans)

### 6.5 DR drill (quarterly)

1. Restore the latest production snapshot into an isolated account.
2. Measure restore time (RTO) and data loss window (RPO).
3. Run smoke tests against the restored environment.
4. Record results; fix gaps within the quarter.

---

## 7. Operating cadence

| Cadence | Ritual | Attendees | Output |
|---|---|---|---|
| Daily | Stand-up per squad; ops check (SLOs, queues, payments, safety) | Squads, on-call | Blockers, actions |
| Weekly | Product review (triage P1); reliability review; cost review; content release; safety queue review | Product, Eng, Ops, T&S | Prioritised backlog, actions |
| Fortnightly | Sprint review + client demo; mobile release train | Client, Product, Eng | Accepted increments |
| Monthly | Steering committee; business review (KPIs, funnel, churn, unit economics); safeguarding trends | Client sponsor, leads | Decisions, budget changes |
| Termly | School impact reports; school business reviews | CS, schools | Renewals, expansion |
| Quarterly | OKR setting; access review; DR drill; model/licence review; board update | Leadership | OKRs, compliance evidence |
| Annually | Pen test; DPIA refresh; policy review; pricing review | Leadership, DPO | Updated policies |

---

## 8. KPI dashboards

| Dashboard | Audience | Key widgets |
|---|---|---|
| **Executive** | Client, board | MRR, paying households, school seats, churn, LTV/CAC, learning-impact KPI |
| **Product & growth** | Product | Funnel (P8), activation, retention cohorts, feature adoption by module and band |
| **Learning impact** | Curriculum, schools | Mastery gains, mock score improvement, item quality |
| **EdNet** | Educator Programmes, schools | Active educators, course completions, certificates issued, appraisal cycle progress, resources assigned, hours saved, tutor verification queue |
| **Reliability** | SRE | SLOs, error budgets, latency by country/network/device, deploys, incidents |
| **AI** | MLOps | Requests by feature, TTFT, helpfulness, safety flags, GPU utilisation, cost per AI-active learner |
| **Revenue ops** | Finance | Payment success by provider and method, renewal rate after reminders, refunds, reconciliation breaks |
| **Support & safety** | Ops, T&S | Ticket volume and SLA, CSAT, safety cases by type and SLA |
| **School** | School admins (in product) | Class usage, assignment completion, mastery by class |

---

## 9. Ops tooling stack

| Area | Tools |
|---|---|
| Source and CI/CD | GitHub, GitHub Actions, Ansible deploys (release folders + `current` symlink), Bubblewrap for the Android TWA |
| Infrastructure | Terraform + Ansible, Nginx + PHP-FPM 8.3 on Linux VMs, MariaDB 11.8 + MaxScale, Redis, Supervisor, Cloudflare, Docker on GPU servers (vLLM) |
| Feature flags and experiments | Built-in feature switches (`sys_feature_switches`) with dependencies and early access; simple A/B helper |
| Observability | OpenTelemetry, Grafana, Prometheus/Mimir, Loki, Tempo, Sentry, DCGM exporter |
| On-call and status | Grafana OnCall (or PagerDuty), status page |
| Security | Semgrep, Trivy, gitleaks, OSV, AWS GuardDuty, Cloudflare WAF |
| Data | MariaDB analytics tables on a replica, nightly PHP summary jobs, Metabase / Grafana for dashboards |
| MLOps | vLLM, MLflow, eval harness, prompt registry (in `ai-platform`) |
| Support | Help desk (Zammad self-hosted or similar), WhatsApp Business API, help centre |
| Product | Linear or Jira, Figma, component gallery (`/admin/ui`) |
| Documentation | `docs/` in the repo (architecture, ADRs, runbooks), developer portal |
