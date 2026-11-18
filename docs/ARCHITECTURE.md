# IQSkool SmartKids — SaaS Architecture

> **Scope:** End-to-end product, frontend, backend, data, AI, infrastructure, security and delivery architecture for IQSkool SmartKids, a learning SaaS for Nigerian, African and diaspora students aged **5–18**, and for the educators who teach them.
>
> **Core modules:** **TechKids** · **StudyMate** · **ExamPrep** · **Olympiad** · **MindGames** (Chess, Scrabble-style word game, Q-Code Quest, Q-Maths Quest, Q-Lang) · **EdNet** (educator appraisal, short courses, certification, resources, Ed-Connect, growth and productivity) · **Resource Hub** (eBooks, software and ed-tools — own and affiliate)
>
> **Brand:** the SaaS is named **IQSkool** (renamed from IQBoom).
>
> **AI policy:** all AI runs on **self-hosted open-weight models** on IQSkool's own GPUs. No third-party AI APIs are used (§11).
>
> **Companion documents:** [CLIENT_REQUIREMENTS.md](./CLIENT_REQUIREMENTS.md) (client request and requirements) · [DATABASE.md](./DATABASE.md) (database architecture) · [API.md](./API.md) (SaaS API architecture) · [OPERATIONS.md](./OPERATIONS.md) (ops stages and pipelines) · [PROMPT_LOG.md](./PROMPT_LOG.md) (prompt log) · [a0_dev.md](./a0_dev.md) (dev timeline)
>
> **Technology:** PHP 8.3 + MariaDB, server-rendered pages, no framework (ADR-001).
>
> **Status:** v1.2 · Owner: Engineering · Last updated: 2026-11-18

---

## Table of contents

1. [Review of the current codebase](#1-review-of-the-current-codebase)
2. [Product vision and users](#2-product-vision-and-users)
3. [Architectural principles](#3-architectural-principles)
4. [System context (C4 level 1)](#4-system-context-c4-level-1)
5. [Container architecture (C4 level 2)](#5-container-architecture-c4-level-2)
6. [Frontend architecture](#6-frontend-architecture)
7. [Backend architecture](#7-backend-architecture)
8. [Core module designs](#8-core-module-designs)
   - 8.1 [StudyMate](#81-studymate--adaptive-academic-mastery)
   - 8.2 [TechKids](#82-techkids--hands-on-technical-skills)
   - 8.3 [ExamPrep](#83-examprep--exam-readiness-and-cbt-simulation)
   - 8.4 [Olympiad](#84-olympiad--competitions-and-recognition)
   - 8.5 [MindGames](#85-mindgames--brain-training-and-competitive-play)
   - 8.6 [EdNet](#86-ednet--educator-growth-and-productivity-platform)
   - 8.7 [Resource Hub](#87-resource-hub--ebooks-software-and-ed-tools)
9. [Shared platform services](#9-shared-platform-services)
10. [Data architecture](#10-data-architecture)
11. [Self-hosted AI and personalisation](#11-self-hosted-ai-and-personalisation)
12. [Child safety, privacy and compliance](#12-child-safety-privacy-and-compliance)
13. [Africa-first engineering](#13-africa-first-engineering-connectivity-devices-payments)
14. [Infrastructure and deployment](#14-infrastructure-and-deployment)
15. [Security architecture](#15-security-architecture)
16. [Observability and reliability](#16-observability-and-reliability)
17. [Repository layout and engineering workflow](#17-repository-layout-and-engineering-workflow)
18. [Delivery roadmap](#18-delivery-roadmap)
19. [Architecture decision records](#19-architecture-decision-records-summary)

---

## 1. Review of the current codebase

### 1.1 What exists today

| File | What it is |
|---|---|
| `index_ok2.php` (1,429 lines) | A marketing landing page, "IQSkool Ed-Tech \| Empowering Young Minds". It has a hero, stats counters, About, StudyMate and TechKids sections, a TechKids course library, a roadmap (EdNet, Olympiad Hub, MindGames, eBook Hub, Multi-Student Hub), pricing (Free / Pro / Elite / Genius), testimonials, FAQ and a footer. It uses Bootstrap 5.3, Font Awesome and inline JS. |
| `nav.php` (246 lines) | An older navbar/top contact bar. It is a full HTML document built on **Bootstrap 4.5.2**, with links to `../version2/jetbrain/...` and `000--elesson_2_*.html`. |

The course catalogue lives in JavaScript (`IQSKOOL_COURSES`), in four tiers: `free`, `pro` ($50–75), `elite` ($99–120) and `genius` ($149–200). There are 40+ named courses. The flow ends with a redirect to `user_reg.php?mode=…&course=…`.

### 1.2 Findings

| # | Finding | Impact | Resolution in this architecture |
|---|---|---|---|
| 1 | **No backend in the repo.** It links to `user_reg.php`, `dash/login.php`, `dash/tc_exam/py3a.php`, `f_Chess_1bb.php`, `f_scrabble.php`, `index_mindgames.php` and others, but none of these files exist. | Signup, login, exams and games can't work from this repo. | A full backend (§7) and app shells (§6). |
| 2 | **Prices are inconsistent.** Plan cards show ₦4,500 / ₦9,500 / ₦18,000 per month, but the course tiers show $50–$200 for the same tier names. | Customers get confused and billing can't be implemented as written. | One **price book** (§9.4): Pro ₦4,500, Elite ₦6,500, Genius ₦9,000 per month, with TechKids course tiers included in the matching plan, plus bulk Family, Family Plus, Teacher Pro and School plans. |
| 3 | **The age range doesn't match.** The FAQ says 8–18, but the target market is **5–18**. | There's no product for ages 5–7. | Four **age bands**, each with its own UX shell (§6.3). |
| 4 | **Content is hard-coded**: course catalogue, prices and testimonials sit in HTML/JS. | Every change needs a deploy, and the catalogue can't be localised or A/B tested. | Authoring studio and catalogue stored in MariaDB (§9.6). |
| 5 | **Stats are static** (5,000 students, 12 countries, 97% success rate). | Hard to back up the claims, which is a consumer-protection risk (FCCPC in Nigeria, ASA in the UK). | Stats come from the analytics service, or are removed. |
| 6 | **Bootstrap 4 and 5 are mixed** (`nav.php` uses `data-toggle`, the index uses `data-bs-toggle`), and `nav.php` is a full `<html>` document meant to be included. | Broken markup, double CSS, inconsistent UI. | A single design system (§6.4). |
| 7 | **Links to sibling apps** (`../version2`, `Jetbrain`, `Bipnov`) are relative paths outside the repo. | Fragile, and they break on any new host. | Configured URLs and a single sign-on domain. |
| 8 | **About 200 KB of inline CSS/JS**, CDN images from Unsplash, no build step. | Slow on 3G and on low-end Android phones. | Server-rendered PHP pages with external CSS/JS, optimised images, a performance budget and a Lite mode (§6.5, §13). |
| 9 | Raw `window.location` redirects carry the plan and course in the query string. | No server-side validation of what was selected. | Checkout sessions are created server-side (§9.4). |

### 1.3 Migration stance

Keep PHP and rebuild properly. The current pages are refactored into the new structure (`public/`, `templates/`, `includes/`) one route at a time: first the landing page (keeping its copy and sections, moving inline CSS/JS to files), then the new pages in the order of [a0_dev.md](./a0_dev.md). There's no backend worth keeping, so nothing needs migrating in place apart from content and any existing user list (imported as CSV).

---

## 2. Product vision and users

### 2.1 Vision

> *One account and one learner profile for every African child from age 5 to 18. It joins school mastery (StudyMate), future-ready tech skills (TechKids), exam success (ExamPrep), competitive excellence (Olympiad) and brain-building play (MindGames). Alongside it, **EdNet** helps every educator grow, get certified and save time. It is built for African curricula, connectivity and payments, and works just as well for the diaspora.*

### 2.2 Personas and actors

| Actor | Description | Primary surfaces |
|---|---|---|
| **Learner** (5–18) | Has a profile under a guardian or school. The UX changes by age band. | Web app and installable PWA (Android TWA) |
| **Guardian / parent** | Account owner (B2C). Manages several children, pays, gives consent, sees reports. | Parent app/web, WhatsApp/SMS reports |
| **Teacher / educator** | Runs classes, assigns roadmaps and labs, reviews submissions. Uses EdNet for appraisal, CPD, certification, resources and productivity tools. | EdNet + educator portal |
| **School leader / appraiser** | Runs staff appraisal cycles, lesson observations and staff CPD in EdNet. | EdNet (school) |
| **School / club admin** | Organisation tenant. Rosters, seat licences, invoices, analytics. | School admin portal |
| **Tutor / mentor / counsellor** (EdNet Ed-Connect) | Verified expert. Booked sessions with families, mentoring, reviews TechKids submissions. | EdNet tutor workspace |
| **Game master** | Runs tournaments and Olympiad contests, moderates. | Ops console |
| **Content author / reviewer** | Writes lessons, items and levels in a review workflow. | CMS / authoring studio |
| **Platform admin / support** | Support, refunds, safeguarding cases. | Back-office admin |

### 2.3 Markets and curricula (data, not code)

| Region | Curricula and exams supported |
|---|---|
| 🇳🇬 Nigeria | NERDC Basic Education (Primary 1–6, JSS 1–3), SSS 1–3; Common Entrance (NCEE), BECE, WAEC WASSCE, NECO SSCE, JAMB UTME (CBT), Post-UTME |
| 🇬🇭 Ghana | NaCCA standards-based curriculum, BECE, WASSCE |
| 🇰🇪 Kenya | CBC (Competency-Based Curriculum), KCSE/KJSEA |
| 🇿🇦 / others | CAPS (South Africa) and further WAEC countries, added as content packs |
| 🇬🇧 UK diaspora | National Curriculum KS1–KS4, 11+, GCSE |
| 🇺🇸 / 🇨🇦 diaspora | Common Core (K–12), SAT/PSAT |
| Olympiads | Nigerian national maths competitions (NMC, Cowbell-style), PAMO (Pan-African Math Olympiad), IMO pathway, Kangaroo, UKMT/AMC-style, informatics (IOI-style) |

**Key decision:** curricula are **configuration and content**, not code. A learner has a `curriculum_profile` (country, framework, class/grade, exam targets). Every lesson, item and level is tagged against a **unified skill graph** that maps across frameworks (for example, "NG-JSS2-MATH-Algebra-LinearEq" ≈ "UK-KS3-Algebra-A17").

---

## 3. Architectural principles

1. **Modular monolith first, services where the physics require it.** One PHP application with strictly bounded feature modules. Separate long-running processes only for workloads with a different runtime profile: real-time games (PHP WebSocket server), queue workers, code execution, and the self-hosted AI platform (GPU inference).
2. **Child safety by design.** Every feature has default-deny social features, verifiable parental consent and minimal data. A child is never addressable by an adult stranger.
3. **Africa-first performance.** Built for 3G, intermittent connectivity, 2–3 GB RAM Android devices, high data costs and shared family devices. Offline is a feature, not an error state.
4. **One learner, many modules.** Shared identity, profile, skill graph, XP/rewards and progress events. Modules plug into the platform; they don't own the learner.
5. **Content-driven.** Curricula, catalogue, prices, levels and translations are data, changed without a deploy.
6. **Event-driven integration.** Modules talk through function calls and domain events (outbox table → PHP worker). A module never writes another module's tables.
7. **Server-authoritative competition.** Anything ranked or rewarded (Olympiad, rated chess, Scrabble, leaderboards) is validated on the server.
8. **Payments-provider agnostic.** Entitlements are decoupled from Paystack, Flutterwave and Stripe.
9. **Simple, boring technology.** PHP 8.3 + MariaDB, server-rendered pages, no framework; strict types (`declare(strict_types=1)`), PHPStan at a high level, and one hand-written OpenAPI contract for the JSON API.
10. **Observability and cost awareness.** Every request is traced, and every AI token and GPU-second is metered per tenant.
11. **Self-hosted AI only.** All models run on IQSkool-controlled infrastructure. No learner data is sent to any third-party AI API.

---

## 4. System context (C4 level 1)

```mermaid
flowchart LR
  subgraph Users
    L[Learner 5-18]
    G[Parent / Guardian]
    T[Teacher / School Admin]
    TU[Tutor / Mentor]
    GM[Game Master / Content Team]
  end

  IQ[[IQSkool SmartKids Platform<br/>incl. self-hosted AI on own GPUs]]

  L -->|learn, play, compete| IQ
  G -->|consent, pay, monitor| IQ
  T -->|assign, review, roster| IQ
  TU -->|sessions, reviews| IQ
  GM -->|author, moderate, run events| IQ

  IQ --> PAY[Paystack / Flutterwave / Stripe]
  IQ --> MSG[WhatsApp Business / Termii SMS / Email / FCM Push]
  IQ --> VID[Video CDN - adaptive low-bitrate]
  IQ --> IDP[Google / Apple sign-in for adults]
  IQ --> SIS[School SIS / Google Classroom / CSV rosters]
```

---

## 5. Container architecture (C4 level 2)

**Technology decision (ADR-001):** **PHP 8.3 + MariaDB, server-rendered pages, no framework.** The application is plain PHP: one file per URL, POST-only handlers, shared templates and one `includes/<subject>_functions.php` file per feature. Composer is used only for small, vetted libraries (for example PHPMailer, a JWT/crypto helper, a WebSocket server library), never for a full framework such as Laravel or Symfony.

```mermaid
flowchart TB
  subgraph Clients
    WEB[Browser / installable PWA<br/>server-rendered PHP pages + small vanilla JS modules]
    TWA[Android app<br/>PWA wrapped as a Trusted Web Activity]
    ADM[Admin + Authoring Studio<br/>server-rendered PHP, staff only]
  end

  EDGE[Cloudflare: CDN, WAF, DDoS, bot management, edge cache]

  subgraph App["Application servers (Nginx + PHP-FPM 8.3)"]
    PAGES[public/*.php pages<br/>server-rendered, per role and module]
    HND[public/handlers/*.php<br/>POST-only, CSRF, redirect]
    API[public/api/v1/*<br/>JSON API for in-page JS, PWA sync, partners]
    WH[public/webhooks/*<br/>Paystack, Flutterwave, Stripe, WhatsApp]
    INC[includes/*_functions.php<br/>all business logic and SQL]
  end

  subgraph Svc["Long-running PHP services"]
    RT[Realtime server<br/>PHP WebSocket server - Workerman<br/>chess, word game, duels, live contests]
    WRK[Queue workers + cron<br/>PHP CLI under Supervisor<br/>emails, grading, reports, outbox relay]
    RUN[Code runner<br/>PHP worker driving isolate sandboxes in gVisor containers]
  end

  subgraph AIP["Self-hosted AI platform (isolated GPU subnet)"]
    AIG[AI gateway - PHP<br/>prompts, guardrails, metering]
    VLLM[vLLM + model servers on own GPUs<br/>open-weight models only]
  end

  subgraph Data
    MDB[(MariaDB 11.8 LTS primary + replicas<br/>module table prefixes, JSON, VECTOR)]
    RD[(Redis 7<br/>sessions, cache, queues, leaderboards, rate limits)]
    S3[(Object storage S3/R2<br/>media, submissions, offline packs, backups)]
  end

  WEB & TWA & ADM --> EDGE --> PAGES & HND & API
  EDGE -.WebSocket.-> RT
  PAGES & HND & API & WH --> INC
  INC --> MDB & RD & S3
  INC --> AIG --> VLLM
  INC --> RUN
  RT --> RD & MDB
  WRK --> MDB & RD & S3
```

| Container | Technology | Why |
|---|---|---|
| Web app (all roles) | PHP 8.3 server-rendered pages, `templates/` + `partials/`, design-system CSS, small vanilla JS modules (ES modules, no inline JS, strict CSP), installable **PWA** with a service worker | Fast first paint on 3G and low-end phones; simple to build and host; works without heavy client frameworks |
| Android app | The PWA packaged as a **Trusted Web Activity** (Play Store listing), later a Capacitor wrapper if native features are needed | One codebase; offline packs via the service worker |
| Admin / authoring studio | Same PHP app under `/admin/*`, staff roles only, 2FA, IP allow-list | One deployable, separate access rules |
| Application logic | Plain PHP: `includes/<subject>_functions.php`, PDO with `?` placeholders, one transaction helper | No framework lock-in; junior-readable |
| Realtime server | PHP **Workerman** WebSocket server (long-running process), room state in Redis | Server-authoritative games and live contests |
| Workers and cron | PHP CLI scripts under **Supervisor**; Redis-backed job queue; cron for schedules | Async grading, reports, notifications, outbox relay |
| Code runner | PHP worker driving the **isolate** sandbox (as used for programming contests) inside gVisor containers, no network | Untrusted learner code is isolated from the app |
| Self-hosted AI platform | PHP AI gateway + **vLLM** model servers (Python runtime) on IQSkool GPUs; open-weight models only | GPU workloads and strict isolation (no internet egress) |
| Database | **MariaDB 11.8 LTS** (JSON columns, partitioning, FULLTEXT, native `VECTOR` type for AI retrieval) | One database engine for OLTP, search and RAG at launch |
| Cache / queues | Redis 7 | Sessions, entitlement cache, queues, leaderboards, rate limits |

---

## 6. Frontend architecture

### 6.1 Pages, shells and URL map

All pages are server-rendered PHP files in `public/`, one file per URL. Each role has its own **dashboard shell** (sidebar, top bar, breadcrumbs) from `templates/dashboard-*.php`; menus are data (one array per role), not repeated markup.

```
public/
  index.php, studymate.php, techkids.php, examprep.php, olympiad.php, mindgames.php, ednet.php   # marketing
  pricing.php, parents.php, schools.php, teachers.php, about.php, contact.php, help/, blog/, legal/
  register.php, login.php, parent-consent.php, child-login.php                                   # auth
  learn/            # learner shell, age-banded: home, studymate/, techkids/, examprep/, olympiad/
  play/             # MindGames: chess, words, qcode, qmaths, qlang, leagues
  parent/           # children, reports, billing, consent, screen-time
  teach/            # EdNet: planner, classes, gradebook, ai/, cpd/, certificates/, resources/, connect/, appraisal/
  school/           # roster, seats, invoices, appraisal cycles, data exports
  tutor/, judge/    # Ed-Connect tutors; Olympiad judges
  admin/            # back-office, authoring studio, game master console, safeguarding
  handlers/         # POST-only form handlers
  api/v1/           # JSON endpoints
  webhooks/         # payment and messaging webhooks
  assets/           # css/, js/ (ES modules), img/, fonts/
```

The full page inventory and build order are in [a0_dev.md](./a0_dev.md).

### 6.2 Frontend technology

| Concern | Choice |
|---|---|
| Rendering | Server-rendered PHP templates; progressive enhancement with small ES modules |
| Styling | One design-system stylesheet (`public/assets/css/`) with CSS custom properties as tokens; replaces the Bootstrap 4/5 mix |
| Security | Strict Content-Security-Policy: no inline scripts or styles; output escaped with one `e()` helper; CSRF token on every form |
| Interactivity | Vanilla JS modules for autosave, timers, drag-and-drop (Kanban), charts; `fetch` to `/api/v1/*` with the session cookie and CSRF header |
| Offline | Service worker (cached shell + downloaded content packs) + IndexedDB queue for answers; sync to `/api/v1/sync/batches` |
| i18n | PHP translation files per language (`lang/<locale>/*.php`), ICU-style plurals; no text in code |
| Rich content | Lesson HTML from the authoring studio, KaTeX for maths, captions on all video |
| Code editors | Blockly (blocks), CodeMirror 6 (text), Pyodide (in-browser Python), Scratch-GUI embed (TechKids) |
| Games | SVG chess board with a JS rules helper for move preview (server is authoritative), Stockfish WASM for post-game analysis only, canvas/PixiJS for Quest worlds |
| Media | Adaptive HLS player with a data-saver bitrate cap |
| Testing | PHPUnit feature tests (real HTTP) for every page; Playwright for money and game journeys; axe accessibility checks |
| Analytics | First-party event endpoint; no third-party trackers on learner pages |

### 6.3 Age-banded UX (5–18)

The same features are presented four different ways. The band is derived from date of birth and can be overridden by a guardian or teacher.

| Band | Ages | Class mapping (NG) | UX rules |
|---|---|---|---|
| **Little Explorers** | 5–7 | Nursery 3 – Primary 2 | Icon- and voice-first, read-aloud everything, big tap targets (≥48 px), no free text input, picture-password login, 10–15 min sessions, no public leaderboards, parent-gated settings |
| **Junior Builders** | 8–11 | Primary 3–6 | Guided paths, mascots, stars and badges, preset-phrase chat only, class leaderboards, Blockly coding |
| **Teen Innovators** | 12–14 | JSS 1–3 | More autonomy, streaks and leagues, text coding, projects, moderated forums (opt-in) |
| **Senior Achievers** | 15–18 | SSS 1–3 | Exam focus, portfolio, certifications, mentors (EdNet), analytics on own performance, career pathways |

Implementation: the learner shell reads the band from the session and adds a `band-<name>` class to `<body>` (design tokens per band), picks the copy register from the translation files (`band.little.*` and so on), and checks **feature switches** such as `chat.free_text` (off for bands 1–2) in `includes/features_functions.php`.

### 6.4 Design system

- **Tokens** as CSS custom properties: colour, type, spacing, radius, motion and elevation, with light/dark and **high-contrast** variants. The brand pink `#DB2E9A` from the current site stays the primary colour until the new IQSkool identity is approved (decision D-12).
- **Components** as PHP partials (`templates/partials/`) plus CSS: buttons, cards, progress rings, badges, tabs, steppers, tables, forms, modals, toasts, empty states. A staff-only gallery page (`/admin/ui`) shows every component and band variant.
- **Accessibility:** WCAG 2.2 AA, dyslexia-friendly font option, reduced motion, screen-reader labels, captions on all video, keyboard-complete games.
- **Cultural relevance:** African names, settings, currency (₦, GH₵, KSh) and contexts in examples, illustrations and word problems.

### 6.5 Performance budgets

| Metric | Budget (low-end Android, slow 3G) |
|---|---|
| Server time (p95) for core pages | < 300 ms |
| Page JS on marketing pages | ≤ 30 KB gzipped |
| Page JS on learner pages | ≤ 80 KB gzipped (games and editors load only on their own pages) |
| LCP | < 2.5 s on 4G, < 4 s on 3G |
| Lite mode page weight | < 300 KB including images |

Enforced in CI with Lighthouse CI and a page-weight check.

---

## 7. Backend architecture

### 7.1 Modular monolith in plain PHP

One PHP application, organised by feature. All SQL lives in `includes/`; pages and handlers only call functions.

```
includes/
  bootstrap.php               # config, error handling, session, autoload of includes, CSP headers
  db_functions.php            # PDO connection, transactions, tenant-scoped query helpers
  auth_functions.php          # accounts, passwords (Argon2id), sessions, OTP, child PIN, 2FA
  authz_functions.php         # roles + relationship checks (guardian-of, teacher-of-class), entitlements, consent
  org_functions.php           # organizations, memberships, join codes, seats
  profile_functions.php       # learner profile, curriculum profile, age band
  consent_functions.php       # verifiable parental consent
  catalog_functions.php       # products, price book, regions
  billing_functions.php       # checkout, subscriptions, invoices, ledger, provider adapters, entitlements
  curriculum_functions.php    # skill graph, frameworks
  content_functions.php       # lessons, items, levels, content packs
  studymate_functions.php     # roadmaps, mastery (BKT), practice, SRS
  techkids_functions.php      # courses, labs, projects, portfolio
  examprep_functions.php      # item bank, CBT sessions, mocks, predictions
  olympiad_functions.php      # contests, registrations, submissions, results, integrity
  mindgames_functions.php     # ratings, games, puzzles, tournaments, quests
  ednet_*_functions.php       # appraisal, cpd, credentials, resources, connect, workspace
  resourcehub_functions.php   # Resource Hub catalogue, library, reader, purchases
  affiliate_functions.php     # partners, adult-only click tracking, conversions, commissions
  site_functions.php          # public site: modules, search, sitemap, contact/demo tickets, status
  view_functions.php          # view(), render(), url(), asset(), forms
  gamification_functions.php  # XP and coin ledgers, streaks, badges, leagues
  classroom_functions.php     # classes, assignments, gradebook
  notify_functions.php        # in-app, email, SMS, WhatsApp, push
  safeguarding_functions.php  # reports, moderation queue, cases
  ai_functions.php            # calls to the internal self-hosted AI gateway only
  events_functions.php        # outbox write + listener registry
  audit_functions.php         # append-only audit log
```

**Module rules (checked in CI by a small PHP script):**
- Each feature owns its **table prefix** (`sm_`, `tk_`, `ep_`, `ol_`, `mg_`, `en_` …; see DATABASE.md §3). Functions in one feature never write another feature's tables; they call that feature's functions or react to its events.
- Pages and handlers contain no SQL. Every query uses `?` placeholders.
- Every page escapes output; every form has CSRF; handlers are POST-only and redirect (post/redirect/get).

### 7.2 Request lifecycle

```
Nginx → PHP-FPM → public/<page>.php
  → require includes/bootstrap.php   (config, session, CSP, request ID, rate limit)
  → require_role(...) / can(...)     (authz_functions.php: role, relationship, entitlement, consent)
  → feature functions (includes/*)   (validation, transaction, SQL, outbox event)
  → templates/<layout>.php + partials (escaped output)
```

### 7.3 SaaS API architecture

The full API design is in **[API.md](./API.md)**.

| Surface | Base path | Consumers | Auth |
|---|---|---|---|
| Web pages and in-page JSON | `iqskool.com/*`, `iqskool.com/api/v1/*` | Browser / PWA | Secure session cookie + CSRF header |
| App and partner API | `api.iqskool.com/v1` | Android wrapper, partner systems | Opaque bearer tokens (hashed, prefixed, scoped, expiring) |
| Admin | `iqskool.com/admin/*` | Staff | Session + 2FA + IP allow-list |
| Realtime | `rt.iqskool.com/ws` | Games, live contests | Single-use room ticket |
| Webhooks in / out | `/webhooks/{provider}` / partner URLs | Payment providers / partners | Provider signatures / HMAC |
| Internal AI API | AI gateway (private network only) | App, workers | mTLS + service token |

Key rules: REST + JSON, hand-written **OpenAPI 3.1** file validated in CI, `/v1` path versioning, cursor pagination, `Idempotency-Key` on payment and submission POSTs, RFC 9457 problem+json errors, and four authorization checks per request (role, relationship, entitlement, consent).

### 7.4 Domain events (examples)

| Event | Produced by | Consumed by |
|---|---|---|
| `learner.created` | profiles | gamification, progress, notifications |
| `consent.granted` / `consent.revoked` | consent | identity, notifications, safeguarding, all modules (feature gating) |
| `subscription.activated` / `.lapsed` | billing | entitlements cache, notifications |
| `skill.attempted` / `skill.mastered` | studymate, examprep, mindgames (Q-Maths) | progress, gamification, recommendations |
| `lab.run.completed` / `project.submitted` | techkids | classroom, gamification, tutor review queue |
| `mock.completed` | examprep | progress, recommendations, parent report |
| `contest.result.published` | olympiad | gamification, certificates, notifications |
| `game.finished` | realtime server | mindgames (ratings), gamification, anti-cheat |
| `safety.flag.raised` | any | safeguarding (SLA queue) |
| `ednet.course.completed` | ednet/cpd | ednet/credentials, ednet/appraisal (development goals), notifications |
| `ednet.credential.issued` / `.revoked` | ednet/credentials | ednet/connect (profile badges), notifications |
| `ednet.appraisal.signed_off` | ednet/appraisal | ednet/cpd (recommended courses), notifications |
| `ednet.resource.assigned` | ednet/resources | classroom, studymate, techkids, examprep |
| `ednet.session.completed` | ednet/connect | billing (payout), progress, notifications |

Delivery uses a **transactional outbox**: the event row is written to `sys_outbox` in the same MariaDB transaction as the change. A PHP worker reads unpublished rows and calls the registered listener functions (in-process) or queues jobs. Listeners are idempotent (`sys_inbox_dedup`), with at-least-once delivery. No separate message broker is needed at launch.

### 7.5 Multi-tenancy model

```mermaid
erDiagram
  ORGANIZATION ||--o{ MEMBERSHIP : has
  USER ||--o{ MEMBERSHIP : holds
  ORGANIZATION ||--o{ LEARNER_PROFILE : owns
  USER ||--o| LEARNER_PROFILE : "is (optional login)"
  ORGANIZATION ||--o{ SUBSCRIPTION : pays
  SUBSCRIPTION ||--o{ ENTITLEMENT : grants
  LEARNER_PROFILE ||--o{ ENROLLMENT : has
  ORGANIZATION {
    uuid id
    enum type "household|school|club|tutor_org"
    string country
    string default_currency
  }
  MEMBERSHIP {
    enum role "guardian|teacher|school_admin|tutor|learner"
  }
```

- **Tenant = Organization.** A family is a `household` tenant; a school is a `school` tenant.
- A learner can belong to a household **and** a school at the same time. Each link is a *relationship* (`guardian_of`, `enrolled_in_class`) with its own data-sharing scope, which the guardian consents to.
- **Authorization:** roles for coarse access plus **relationship checks** in `authz_functions.php` (for example "a teacher may view learner X only if X is in a class the teacher teaches"). Every check has unit tests, including denied cases.
- **Isolation:** MariaDB has no row-level security, so every tenant-scoped table has `org_id` and is read only through the tenant-scoped helpers in `db_functions.php` (`tenant_select()`, `tenant_update()`), which always add `org_id IN (…)` from the verified session. CI tests prove no cross-organisation leakage, and a code check fails the build if a query on a tenant table bypasses the helpers.
- **Multi-Student Hub** (roadmap item): a school or tutor generates **class join codes**. The guardian approves the link, and the learner then appears in the educator portal.

---

## 8. Core module designs

### 8.1 StudyMate — adaptive academic mastery

**Purpose:** personalised, curriculum-aligned mastery of school subjects (Maths, English, Basic Science, Social Studies, Physics, Chemistry, Biology, Economics, and more) across four levels — Elementary, Middle School, High School and A-Level — and their equivalents, with ExamPrep linked to each level.

**Levels** (each with its own subjects; ExamPrep exams linked to the level):

| Level | Classes | Ages | Linked exams |
|---|---|---|---|
| **Elementary** | Nursery 3 – Primary 6 | 5–11 | Common Entrance |
| **Middle School** | JSS 1–3 | 11–14 | BECE |
| **High School** | SSS 1–3 | 14–18 | WAEC WASSCE, NECO, JAMB UTME, Post-UTME, IGCSE, SAT |
| **A-Level** | AS and A2 | 16–18 | A-Level |

Subjects per level are listed in `scaffold.py` and `content/studymate/<level>/<subject>/`.

**Features**
- **Diagnostic placement:** a 15–25 item adaptive test seeds the learner's mastery state.
- **Personalised roadmap:** an ordered path through the skill graph that respects prerequisites, the school term calendar and the exam targets.
- **Lessons:** short video (≤5 min, low-bitrate), read-aloud text, worked examples, interactive **labs** (simulations, manipulatives, virtual science labs).
- **Practice:** adaptive item selection, hints ladder, step-by-step solutions, **spaced repetition** review queue.
- **AI study buddy:** a Socratic tutor that guides and doesn't hand out answers (§11), grounded in curriculum content.
- **Homework helper (13+):** photo of a problem → guided steps (self-hosted OCR + vision model + Tutor LLM); for under-13s it's only available when parent-enabled.
- **Growth tracking:** weekly growth % (as on the current site), mastery heatmap, time on task.
- **Parent view:** weekly report via app, email or WhatsApp; **educator view:** assign roadmaps and units.

**Domain model**

| Entity | Key fields |
|---|---|
| `Skill` | id, framework mappings, prerequisites[], difficulty, band |
| `MasteryState` | learner_id, skill_id, p_mastery (BKT), last_seen, next_review_at (SRS) |
| `Roadmap` | learner_id, goal (term / exam), ordered steps, version |
| `PracticeSession` | learner, mode (practice / review / diagnostic), items[], responses[] |
| `Lab` | type (sim / manipulative / virtual-science), config JSON, assets |

**Adaptive engine**
- Phase 1: **Bayesian Knowledge Tracing** per skill plus an Elo-style item difficulty, with a rule-based next-best-item.
- Phase 2: a learned model (DKT / transformer) trained on the learning-events data, with **offline evaluation** before rollout and A/B rollout behind feature flags.
- **Offline:** the roadmap's next 7 days of lessons and items download as an encrypted **content pack**. Responses queue locally and sync later (append-only, so there are no conflicts).

### 8.2 TechKids — hands-on technical skills

**Purpose:** project-based tech education from Scratch (age 7+) to Data Science, Cybersecurity, Robotics and Web3 (16+). The tiers match the current site: **Free · Pro · Elite · Genius**.

**Course catalogue (client list, stored as data in `tk_courses`; tiers and ages are proposals)** — each course is included in the matching plan.

| Tier (plan) | Courses (ages) |
|---|---|
| Free | Taster lessons from every course, guest mode, skill test |
| Pro (₦4,500) | Scratch (5–11), Python (9–18), Web Design (10–18), App Design (11–18), Graphics Design (10–18), Media Production (12–18), Computer Literacy and Microsoft Office (8–18), Digital Marketing for Young Entrepreneurs (14–18), Data Analysis (12–18), Project Management (13–18), Business Development and Entrepreneurship (14–18) |
| Elite (₦6,500) | Java (13–18), Mobile App Development (13–18), Game Development (12–18), IoT and Robotics (8–18), Computer Networking (13–18), Business Intelligence (15–18) |
| Genius (₦9,000) | Data Science (15–18), AI Engineering (15–18), Cloud Computing (15–18), Cybersecurity (14–18), System Administration (15–18), Web3 (16–18) |

More courses are added as data, without code changes. Content folders: `content/techkids/<slug>/` (generated by `scaffold.py`).

**Features**
- **Interactive eLabs:** in-browser editors with instant feedback. The execution strategy is in the table below.
- **Kanban projects:** each course has milestone projects (for example "Weather App ✓"), a board (To Do / Doing / Review / Done), and tutor and peer review.
- **Portfolio builder:** a public, **guardian-approved** portfolio page (`iqskool.me/{handle}`) with no surname, school or location for minors by default.
- **Cert prep toolkit:** practice exams for vendor certifications (MOS, entry-level cloud, IT fundamentals), mapped to official objectives.
- **Auto-grading:** unit tests per exercise; rubric-based feedback from the self-hosted Code LLM for projects, which a human must confirm for certificates.
- **Hardware track (Robotics):** virtual robot simulator (WebGL / three.js), with optional physical kits (micro:bit / Arduino) via WebSerial.

**Code execution strategy**

| Language / tool | Where it runs | Why |
|---|---|---|
| Blockly, Scratch | Browser | Zero server cost, works offline |
| Python (beginner–intermediate) | **Pyodide** in a Web Worker | Offline-capable, no server load |
| HTML/CSS/JS | Sandboxed `iframe` (`sandbox`, CSP, separate origin `run.iqskoolusercontent.com`) | Instant preview, isolated from the app origin |
| Python (data science), Node, Java, C++, SQL | **Code Runner service**: gVisor/Firecracker micro-VMs, no network, CPU/mem/time/output limits, read-only base images | Untrusted code, heavier libraries, official grading |
| Notebooks (Data Science/ML) | Ephemeral JupyterLite (browser) → server kernels for Genius tier | Cost control by tier |

Grading is **always** re-run server-side for anything that awards certificates, coins or ranking.

### 8.3 ExamPrep — exam readiness and CBT simulation

**Purpose:** get learners ready for Common Entrance, BECE, WASSCE, NECO, **JAMB UTME (CBT)**, Post-UTME, 11+, GCSE and SAT.

**Features**
- **Item bank:** past questions (where licensed) plus originally authored items. Each item is tagged to skill, topic, exam, year and difficulty, and **IRT-calibrated** (2PL/3PL) once enough responses exist.
- **CBT simulator:** reproduces the exam UI conventions (timer, question navigator, flag for review, calculator rules) so the real test isn't new. JAMB-style four-subject sessions with time limits.
- **Mocks:** full-length timed mocks and topic quizzes; **predicted score** with a confidence band.
- **Gap analysis:** each wrong answer maps to a StudyMate skill, and one click adds remediation to the roadmap.
- **Explanations:** written and video solutions; self-hosted AI explanation on demand (13+).
- **School mode:** teachers schedule mocks for a class, with lockdown-lite (full-screen, tab-switch logging) and class-level analytics.

**Technical notes**
- A CBT session is a **server-side state machine**: `scheduled → in_progress → submitted → graded`. The client keeps a local autosave every answer. If the connection drops, the timer is **server-time based** with a short grace period, and the session resumes on reconnect.
- The item bank is stored in **QTI 3.0-compatible** JSON for portability.
- **Content rights:** only use past exam questions under a licence or where they're legally usable. Track `source` and `licence` per item.

### 8.4 Olympiad — competitions and recognition

**Purpose:** daily, weekly and monthly challenges that build toward national, regional and pan-African recognition in Maths, Science, Informatics (coding) and Language.

**Features**
- **Challenge ladder:** daily puzzle → weekly challenge → monthly contest → seasonal **Olympiad Cup** (national/regional finals).
- **Divisions** by age band and class; **school teams** and house points.
- **Ratings:** Glicko-2 per subject and division; regional leaderboards (state, country, Africa, diaspora).
- **Training camps:** curated problem sets from easy to Olympiad level; editorial solutions; mentor sessions (EdNet).
- **Certificates:** verifiable PDF with a QR code linking to a verification page; badges sync to the portfolio.
- **Informatics track:** IOI-style problems judged by the Code Runner (time/memory limits, hidden tests).

**Integrity and fairness**
- Server-authoritative timing; per-candidate randomised item order and parameter variants.
- Anti-cheat signals: tab switches, paste events, answer-timing anomalies, answer-pattern similarity across candidates. These signals **flag for human review**; they never auto-ban.
- Prize-bearing finals: live online proctoring (webcam, opt-in with guardian consent) or in-person partner centres.
- Live contest scale: a contest room shards on the Realtime server; submissions go to a queue and the leaderboard is a Redis sorted set with frozen-board mode for the final minutes.

### 8.5 MindGames — brain training and competitive play

One **games platform** with five titles. Shared services: matchmaking, ratings, puzzles, tournaments, replays, anti-cheat, safe social.

```mermaid
flowchart LR
  C[Client game UI] -- WebSocket --> R[Realtime server<br/>PHP Workerman rooms]
  R --> E[Game rules in PHP<br/>includes/games/chess, wordtile, quest]
  R --> RS[(Redis room state)]
  R -- game.finished --> OB[(sys_outbox in MariaDB)]
  OB --> MG[mindgames functions<br/>ratings, history, tournaments]
  OB --> GAM[gamification]
  OB --> AC[anti-cheat worker]
  MM[Matchmaking<br/>rating + band + region + latency] --> R
```

#### 8.5.1 Chess
- Rules engine: `chess.js` running **server-side** (authoritative) and client-side (move preview).
- Modes: vs AI (Stockfish with level-capped Elo 400–2000), casual and **rated** play (Glicko-2), puzzles (daily puzzle, puzzle rush, themes), lessons (from piece moves to tactics), **tournaments** (Swiss, Arena, round-robin; school leagues) run by Game Masters.
- Time controls: correspondence/daily (good for poor connectivity), rapid, blitz. Bullet is disabled for Little/Junior bands.
- Analysis: Stockfish **WASM** in the browser **after** a game only. The engine is disabled during rated play.
- Anti-cheat: engine-match correlation, move-time variance, rating-jump heuristics → human review.
- Replays: PGN storage, shareable to the portfolio.

#### 8.5.2 Word-tile game ("Scrabble")
> ⚠️ **Trademark and licensing:** "Scrabble" is a registered trademark (Hasbro in the US/Canada, Mattel elsewhere). Unless a licence is obtained, ship this as an **original word-tile game** under IQSkool branding (for example "Q-Words" / "WordSkool"), with its own board layout and tile distribution. Tournament word lists such as Collins Scrabble Words also need a licence. Start from an open list (for example ENABLE / SCOWL-based) plus curated African English and Pidgin word packs.

- **Hidden information stays server-side:** the tile bag and opponents' racks never reach the client.
- Dictionary as a **GADDAG/DAWG** in the engine package for move validation and the AI opponent.
- **Kid-safe lexicon:** offensive words are filtered from play and display by age band.
- Modes: vs AI (easy → expert), async play (good for patchy networks), timed rated play, classroom spelling/vocabulary modes linked to Q-Lang word lists.

#### 8.5.3 Q-Code Quest
- A story-driven coding adventure. Learners guide a character through African-themed worlds (for example "Lagos Lagoon", "Sahel Skies", "Kilimanjaro Climb") by writing programs.
- **Progression:** sequencing → loops → conditionals → functions → variables → events → debugging, then **Blockly → Python/JavaScript** side-by-side, then text only.
- A deterministic level interpreter runs client-side (JS module), with the same rules implemented in PHP (`includes/games/qcode_functions.php`). The server **replays the submitted program** to validate stars and awards.
- Level editor in the Authoring Studio; teachers can assign worlds. It feeds TechKids skills.

#### 8.5.4 Q-Maths Quest
- An adventure and arcade layer over the **StudyMate maths skill graph**: mental arithmetic sprints, times-table battles, fraction pizza, geometry builders, logic and IQ puzzles ("IQ Ninja" from the current site's footer).
- Uses the **same mastery state** as StudyMate: correct play updates BKT, and quests target weak skills.
- Multiplayer: real-time maths duels (matchmade by rating and band); class "maths race" mode for teachers on a projector.

#### 8.5.5 Q-Lang
- Language and literacy quests:
  - **English literacy:** phonics (ages 5–7), spelling bee, vocabulary, grammar, reading comprehension with read-aloud.
  - **Nigerian and African languages:** Yoruba, Igbo, Hausa, plus Swahili and others later. Vocabulary, tones and diacritics, proverbs, stories. This is a strong heritage-language offer for **diaspora** families.
  - **Foreign languages:** French (essential for West African neighbours), later Arabic, Spanish, Chinese.
- Speech: text-to-speech with native-speaker recordings first (synthetic TTS quality for Yoruba, Igbo and Hausa varies, so native audio is the baseline). Pronunciation practice through self-hosted speech-to-text (on-device or on IQSkool GPUs), offered as an **optional, consent-gated** feature, with audio not retained by default.
- Spaced-repetition word decks; links to the eBook Hub stories.

#### 8.5.6 Social safety in MindGames
- Under 13: **no free-text chat**. Preset emotes and phrases only ("Good game!", "Nice move!").
- 13+: moderated chat (automated filter plus report button), off by default, enabled per guardian setting.
- Matchmaking stays inside the age band by default; cross-band play only in supervised tournaments.
- Display names are generated or approved (no real names for under-13s); avatars come from a curated set.

---

### 8.6 EdNet — educator growth and productivity platform

**Purpose:** the sixth core module, and the platform for the **adults who teach**: classroom teachers, school leaders, tutors, mentors, counsellors and ed-specialists. EdNet helps them get appraised fairly, keep learning, get certified, find and share resources, connect with each other and with families, and save time every week. Better educators produce better learner outcomes in every other module.

EdNet has **six pillars**:

```mermaid
flowchart LR
  subgraph EdNet
    AP[1 Educator Appraisal]
    SC[2 Short Courses / CPD]
    CE[3 Certification]
    RE[4 Resources]
    EC[5 Ed-Connect]
    GP[6 Growth & Productivity]
  end
  AP -- development goals --> SC
  SC -- assessments --> CE
  CE -- verified badges --> EC
  RE -- assign to class --> CL[Classroom / StudyMate / TechKids / ExamPrep]
  GP -- lesson plans, marking --> CL
  CL -- class outcome evidence --> AP
  EC -- tutor sessions --> LRN[Learners & families]
```

| Pillar | What it does | Key features |
|---|---|---|
| **1. Educator Appraisal** | Fair, evidence-based performance appraisal for schools | Configurable frameworks and rubrics (e.g. aligned to the TRCN Professional Standards for Nigerian Teachers, or a school's own); appraisal cycles (termly / annual); self-assessment, peer review, line-manager review; **lesson observation** forms (mobile, offline); evidence attachments (lesson plans, learner work, CPD records); optional anonymous learner (12+) and parent surveys; learner-outcome evidence from class analytics, used **only as context, never as the sole basis**; calibration / moderation meetings; sign-off, comments and appeals; development plan with goals linked to short courses |
| **2. Short Courses (CPD)** | Continuous professional development for educators | Micro-courses (15–60 min units) and cohort courses with facilitators: pedagogy, classroom management, differentiated and inclusive teaching, assessment and marking (WAEC-style), teaching coding and digital skills (TechKids track), STEM methods, Olympiad coaching, **safeguarding** (mandatory for tutors and mentors), using AI in the classroom, school leadership; video + reading + quizzes + practicum tasks (submit a lesson plan, a recorded micro-lesson); offline download; CPD hours logged automatically |
| **3. Certification** | Verifiable credentials that build careers | Course certificates and proctored certification exams (e.g. "IQSkool Certified Coding Teacher", "Certified Olympiad Coach", "Certified Exam Marker", "Certified Online Tutor"); **verifiable digital credentials** (Open Badges 3.0 / W3C Verifiable Credentials) with a public verification page; CPD transcript; expiry and renewal; pursuing **accreditation** of courses with bodies such as TRCN for mandatory CPD points (client decision) |
| **4. Resources** | A trusted library of teaching materials | Lesson plans, schemes of work and lesson notes aligned to NERDC and other frameworks, worksheets, slides, rubrics, question sets drawn from the item bank, videos, labs; search and filters by framework, class, subject, term and week; collections; **one-click assign to a class** (bridges to Classroom, StudyMate, TechKids, ExamPrep); educator contributions with review, licence choice and ratings; creator marketplace with payouts (later) |
| **5. Ed-Connect** | Professional network and marketplace | Verified educator profiles; communities of practice by subject, level and region (adults only, moderated); mentoring matchmaking (new teacher ↔ experienced mentor); webinars and events; Q&A forums; school **job board** and talent pool (certified educators); **tutor / mentor / counsellor marketplace** for families (the original EdNet promise): identity and background checks, verified credentials, scheduling, video sessions (recorded with consent), ratings, escrow-style payouts |
| **6. Growth & Productivity** | Save teachers time and show their growth | Educator workspace: planner and timetable; **self-hosted AI lesson planner** and scheme-of-work generator (grounded in the curriculum and resource library); worksheet / quiz generator from the item bank; marking assistance and rubric scoring for written work (teacher confirms every mark); **report-card comment drafting**; gradebook and attendance; to-do and deadlines; personal growth dashboard (CPD hours, certifications, appraisal goals, class outcome trends, hours saved); educator e-portfolio |

**Users and tenancy**
- EdNet users are **adults only** (18+). They sign in with the standard adult identity (§9.1), 2FA required for school leaders and appraisers.
- An educator can be an **individual** (personal EdNet account, B2C-educator plans) and/or a **member of a school tenant** (school EdNet licence). Appraisal data belongs to the school tenant; CPD records, certificates and portfolio belong to the educator and move with them when they change schools.
- Appraisal data is **employee personal data** (NDPA / GDPR): visible only to the appraisee, their appraisers and authorised school leaders; never used for marketing; retention set by the school's HR policy.

**Safety rules for Ed-Connect**
- Communities, forums, mentoring and jobs are **adult-only spaces**. Learners can't see or join them.
- A tutor can only meet a learner through a **booked, platform-hosted session** after verification (ID, background check where available, safeguarding course + certification). Sessions with minors are recorded (with consent) or have a guardian present; there are no private messages between tutors and learners, only guardian-visible booking messages.
- All Ed-Connect content goes through moderation and the safeguarding pipeline.

**Self-hosted AI in EdNet** (prompt templates in PROMPT_LOG.md Part B)
- Lesson plan and scheme-of-work drafts, worksheet drafts, report-card comment drafts, appraisal evidence summaries.
- **AI never scores or ranks an educator.** For appraisal it only summarises evidence that humans already submitted; appraisers make every judgement. Every AI draft is editable and marked as AI-assisted.

**Technical notes**
- Reuses the content platform (§9.6) for courses and resources, the Code Runner and item bank for certification exams, the realtime/video stack for sessions and webinars, and billing for educator plans, course fees and marketplace payouts.
- Credentials are signed with an IQSkool issuer key (KMS); revocation list published for verifiers.
- Observation forms work offline in the PWA (educator mode) and sync later.

---

### 8.7 Resource Hub — eBooks, software and ed-tools

**Purpose:** one trusted place for learning materials: IQSkool's **own** eBooks, eWorkbooks and tools, and **partner (affiliate)** books, software, ed-tools and kits that pass a safety and privacy review. Full spec and affiliate policy: [resource-hub.md](./resource-hub.md).

| Area | Design |
|---|---|
| Catalogue | Categories (eBooks, eWorkbooks, software, ed-tools, kits); items with levels, subjects, ages, audience, format, ownership; public pages `/resource-hub` and `/resource-hub/item` (built in step 0.6) |
| Library | `rs_library_items` grants an item to a learner, adult or school (plan, purchase, school licence, free, guardian-approved); learners see only their library (`/library`) |
| Reader and tools | EPUB/PDF reader with read-aloud, offline download and light watermark; licence keys for software (`rs_licence_keys`); reading progress |
| Own items | Included in a plan tier or sold one-off through the price book (`cat_products` kind `resource`) |
| Affiliate items | Partner links shown **only to signed-in adults**, always with a disclosure; clicks tracked by token without child data; conversions by report import or postback; monthly reconciliation |
| Safety | Every item reviewed for age suitability; software/tools also for privacy (no ads or unconsented data collection from children); no shopping links on learner screens |
| Data | `rs_` tables (DATABASE.md §5.15) · API: API.md §8.16 · build step 2.7 |

---

## 9. Shared platform services

### 9.1 Identity and authentication

| Actor | Sign-in methods |
|---|---|
| Guardian / teacher / tutor | Email + password (Argon2id), **phone OTP** (Termii / WhatsApp), Google, Apple; optional TOTP 2FA (required for school admins and staff) |
| Learner 13+ | Username + password, or guardian-linked device; school SSO (Google Workspace / Microsoft) |
| Learner under 13 | **No email needed.** Picks their profile on a guardian's device, then a **4–6 digit PIN or picture password**. Classroom: a **class code + picture password** |
| Staff | SSO (OIDC) + hardware-key MFA |

- Sessions: server-side PHP sessions stored in Redis, secure httpOnly SameSite cookies, session ID rotated on sign-in and privilege change, idle and absolute timeouts; sessions are revocable from the parent dashboard. The Android wrapper uses the same web session; partner and app API clients use opaque, hashed, scoped bearer tokens (API.md §3).
- **Shared-device mode:** quick profile switching for families sharing one phone, with a guardian PIN to exit to parent mode.
- Built as the `identity` module, implementing OAuth 2.1/OIDC so that school SSO and partner apps work later.

### 9.2 Profiles and the learner record

One **Learner Profile** across all modules: display name, DOB/band, curriculum profile, languages, accessibility needs, avatar, privacy settings, linked organisations. Module-specific state (mastery, ratings, portfolio) lives in each module and references `learner_id`.

### 9.3 Gamification ("IQ Economy")

- **XP** (earned everywhere) → levels; **IQ Coins** (soft currency, *not purchasable with real money* for minors, to avoid gambling-like mechanics) → cosmetic avatar items.
- **Streaks** with streak freezes; **badges** per module; **leagues** (weekly, by band); class and school leaderboards.
- Rules are defined as data (`rule: on skill.mastered → +50 XP`); the service consumes domain events.
- Ethical design: no loot boxes, no pay-to-win, daily play caps and break reminders for younger bands.

### 9.4 Billing, pricing and entitlements

**Price book (NGN).** Plans are subscriptions to the platform; TechKids course tiers are **included** in the matching plan tier (Pro tracks in Pro, Elite tracks in Elite, Genius tracks in Genius). Prices are stored in the database, never hard-coded.

**Individual learner plans** (per learner, per month)

| Plan | Monthly | 6 months (−10%) | 12 months (−20%) |
|---|---|---|---|
| Free | ₦0 | — | — |
| Pro | ₦4,500 | ₦24,300 | ₦43,200 |
| Elite | ₦6,500 | ₦35,100 | ₦62,400 |
| Genius | ₦9,000 | ₦48,600 | ₦86,400 |

**Bulk plans**

| Plan | Who | Price |
|---|---|---|
| Family | Household with **2 children** | ₦7,500 per month |
| Family Plus | Household with **3–5 children** | ₦12,500 per month |
| Teacher Pro | Individual educator (EdNet) | ₦5,000 per month |
| School | School licence: all learner modules + EdNet for the school's teachers | ₦3,500 **per learner per year** (invoiced, billable per term) |

- Tenure discounts (from the current site): **6 months −10%**, **12 months −20%** on monthly plans.
- Prices for GHS, KES, GBP, USD and EUR are a pending client decision (CLIENT_REQUIREMENTS.md D-02); the price book holds one row per plan, region and currency.
- **Payment providers (adapter pattern):**
  - **Paystack** (NG/GH/KE/ZA): cards, bank transfer, USSD, Apple Pay, mobile money.
  - **Flutterwave**: wider African coverage and mobile money (M-Pesa, MTN MoMo).
  - **Stripe** for diaspora (GBP, USD, EUR, CAD).
  - App stores for in-app purchases where store rules require it.
- **Entitlements:** `subscription → entitlement(feature, scope, limits, expires_at)`, cached in Redis. Every page and handler checks `can($learner, 'techkids.course:data-science')` (`authz_functions.php`) and never asks a payment provider directly.
- Dunning, grace periods, proration on upgrade, refunds, receipts with VAT (Nigeria VAT 7.5%; UK VAT; others per tax engine), and the **FX policy**: prices set per currency, never converted live at checkout.
- **Founding-member perks** (Genius tier: 12-month price lock, first access to new modules) are modelled as entitlements with explicit expiry.

### 9.5 Notifications and parent engagement

- Channels: in-app, push (FCM/APNs), email (SES/Postmark), SMS (Termii), **WhatsApp Business API** (the preferred channel for Nigerian parents).
- **Weekly parent report:** progress, streak, highlights, one suggested action. Sent as a lightweight WhatsApp message with a link, so the parent doesn't need to install the app.
- Preferences per channel and topic; quiet hours by local time zone; nothing is sent directly to under-13s outside the app.

### 9.6 Content platform (CMS and Authoring Studio)

- **Authoring studio built into the PHP admin** (`/admin/content/*`) for marketing pages, catalogue, lessons, items, levels and translations, stored in MariaDB.
- Authoring workflow: `draft → peer review → subject-expert review → localisation → published`. Every published version is immutable; learners keep the version they started on.
- **Item authoring:** QTI-style schema, a KaTeX math editor, image/audio upload, and **AI-assisted drafting** with the self-hosted LLM in batch mode (generate distractors and variants), which always needs a human approver.
- Media pipeline: upload → virus scan → transcode (HLS ladder including 240p/360p) → CDN; captions with auto-draft and human fix.
- Content packs: signed, versioned bundles for offline download.

### 9.7 Search

MariaDB **FULLTEXT** indexes cover the catalogue, lessons, past-question topics, EdNet resources and the help centre at launch, filtered by band and entitlement. A dedicated search engine (for example Meilisearch) is added only if typo tolerance or volume requires it.

### 9.8 Classroom (schools and educators)

Classes, join codes, roster import (CSV, Google Classroom, OneRoster), assignments that work across all modules (a StudyMate unit, a TechKids lab, an ExamPrep mock, a Q-Code world), gradebook, cohort analytics, exports. A school dashboard covers adoption, usage and outcomes.

### 9.9 Tutor marketplace operations and eBook Hub

- **EdNet Ed-Connect marketplace (operations detail):** tutor onboarding with **identity and background checks**, verified credentials, scheduling, video sessions (LiveKit/Daily, recorded with consent), escrow-style payouts (Paystack Transfers / Stripe Connect), ratings. Safeguarding rule: **sessions for minors are recorded or have a guardian present, and all contact goes through the platform**.
- **eBook Hub:** EPUB reader with read-aloud, eWorkbooks, flashcards (SRS), offline downloads, DRM-light watermarking.

---

## 10. Data architecture

### 10.1 Stores

| Store | Use |
|---|---|
| **MariaDB 11.8 LTS** (primary + replicas) | System of record. One table prefix per module, `org_id` on every tenant table, JSON columns for flexible payloads, range partitioning for high-volume tables, FULLTEXT search, and the native `VECTOR` type for AI retrieval (RAG) |
| **Redis 7** | Sessions, cache, rate limits, entitlements cache, **leaderboards (sorted sets)**, job queues, realtime room state |
| **Object storage** (S3 / Cloudflare R2) | Media, submissions, game logs, certificates, content packs, model weights, backups |

Analytics starts in MariaDB (partitioned `an_learning_events` + nightly summary tables on a replica). A columnar analytics store is added only when event volume makes replica reporting too slow.

### 10.2 Tables and database design

The full database design is in **[DATABASE.md](./DATABASE.md)**: store topology, conventions, table prefixes, ER diagrams, MariaDB DDL for every module, tenant isolation, partitioning, Redis keyspace, analytics tables, vector search, migrations, HA and retention.

### 10.3 Learning record standard

All learning interactions are written as **xAPI-style statements** (`actor, verb, object, result, context`) to `an_learning_events`. This keeps analytics portable and allows LRS export for schools.

### 10.4 Data lifecycle

- Retention: learner content is kept while the account is active; inactive child accounts are anonymised after 24 months; raw audio is never retained by default; logs 30–90 days.
- **Right to erasure / export:** a self-serve export (JSON + PDF) and deletion flow for guardians, which cascades through events (`learner.erased`).
- Backups: binary-log point-in-time recovery (7–35 days), nightly `mariabackup` snapshots copied off-site and cross-region, restore drills quarterly.

---

## 11. Self-hosted AI and personalisation

> **AI policy: self-hosted only.** Every AI capability (tutoring, hints, feedback, moderation, embeddings, speech, OCR, image generation) runs on **open-weight models served on IQSkool-controlled GPUs** inside IQSkool's own VPC or data centre. **No third-party AI API is used for any feature, and no learner data, prompt or content ever leaves IQSkool infrastructure for AI processing.** This is enforced technically: the GPU network has no internet egress, and the egress firewall blocks known AI API domains from every workload.

**Why self-hosted:**
- **Child data protection:** learner conversations never reach a third party, which makes NDPA, GDPR/UK Children's Code and COPPA compliance much simpler and gives a clear story for parents and schools.
- **Data residency:** AI can run in the same region as the tenant's data, including a Nigerian data centre for schools or government contracts.
- **Predictable cost at scale:** a fixed GPU cost instead of per-token fees; unit cost falls as usage grows.
- **Control:** IQSkool can fine-tune for Nigerian curricula, Pidgin and African contexts, and pin model versions so behaviour doesn't change without notice.

### 11.1 AI use cases and model classes

| Use case | Audience | Model class (self-hosted) | Serving |
|---|---|---|---|
| Socratic AI tutor ("Skooly") in StudyMate/ExamPrep | Bands 2–4, guardian-enabled | **Tutor LLM**: mid-size open-weight instruct model (~14–32B parameters), fine-tuned with LoRA | vLLM on GPU pool, streaming |
| Hints and short explanations | All bands (read-aloud for band 1) | **Fast LLM**: small instruct model (~4–8B) | vLLM, high-concurrency |
| Code feedback in TechKids labs | 10+ | **Code LLM**: open-weight code model (~7–32B) | vLLM |
| Essay / writing feedback (English, WAEC essay prep) | 12+ | Tutor LLM with a rubric prompt | vLLM |
| Content drafting (items, distractors, variants, translation drafts) | **Authors only**, always human-reviewed | Largest Tutor LLM variant, **batch mode** | Scheduled batch on off-peak GPUs |
| Safety moderation of input and output | System | **Safety classifier** model + rules + custom fine-tuned classifier | GPU (small) or CPU |
| Parent report narrative summaries | Guardians | Fast LLM | **Nightly batch** |
| EdNet lesson plan / scheme-of-work / worksheet drafts | Educators | Tutor LLM + RAG over curriculum and resource library | vLLM, streaming |
| EdNet report-card comment drafts | Educators | Fast LLM | vLLM (batch for whole class) |
| EdNet appraisal evidence summary (no scoring) | Appraisers | Tutor LLM | vLLM |
| Curriculum retrieval (RAG) | System | **Embedding** + **reranker** models (multilingual) | GPU (small) |
| Pronunciation practice, read-aloud input (Q-Lang, band 1) | Consent-gated | **Speech-to-text** model; small models on-device | GPU / on-device |
| Read-aloud voices | All | **Text-to-speech**: native-speaker recordings first; self-trained TTS voices | CPU/GPU |
| Homework photo → problem | 13+ / guardian-enabled | **OCR** + small **vision-language** model | GPU |
| Gen AI course (image generation lab) | TechKids 13+ | Open-weight **image model** with safety filter | GPU, queue-based |
| Recommendations, mastery (BKT/DKT), IRT, anti-cheat | System | Classical ML (no LLM) | CPU |

### 11.2 Model catalogue and licence register

Models are chosen for **(1) a licence that allows commercial use, (2) quality in English and African languages, and (3) fitting on affordable GPUs**. Candidates as of this document (the ML lead re-evaluates each quarter, and every licence is checked by legal before production):

| Role | Candidate open-weight models | Licence (verify before production) |
|---|---|---|
| Tutor LLM | Qwen3 14B / 32B; Mistral Small (24B) | Apache 2.0 |
| Fast LLM | Qwen3 4B / 8B; Llama 3.1 8B Instruct | Apache 2.0; Llama Community Licence |
| Code LLM | Qwen2.5-Coder 7B / 14B / 32B | Apache 2.0 |
| Safety classifier | Llama Guard 3 (1B / 8B); plus an in-house fine-tuned classifier | Llama Community Licence; own |
| Embeddings | BGE-M3 (multilingual, 1024-dim) | MIT |
| Reranker | bge-reranker-v2-m3 | Apache 2.0 |
| Speech-to-text | Whisper large-v3 / turbo (faster-whisper on server, whisper.cpp on device), fine-tuned on licensed Yoruba/Igbo/Hausa/Pidgin speech | MIT (+ data licences) |
| Text-to-speech | Native-speaker recordings; Piper / VITS-family voices trained on IQSkool's own consented voice data | MIT (engine); own voices |
| Machine translation drafts | MADLAD-400 (covers Yoruba, Igbo, Hausa, Swahili, French) or the Tutor LLM | Apache 2.0 |
| OCR / vision | PaddleOCR; Qwen2.5-VL 7B | Apache 2.0 |
| Image generation | FLUX.1 [schnell] | Apache 2.0 |

**Excluded because of licence:** models released under **non-commercial** terms (for example Meta's MMS speech models and NLLB-200, which are CC-BY-NC) can't be used in the paid product, even though they cover African languages well. They may be used for internal research only.

Every deployed model has a **model card** in the registry: source, licence, revision hash, fine-tune data, eval scores and approval date.

### 11.3 AI platform architecture

```mermaid
flowchart LR
  subgraph App["PHP app / workers"]
    F[Feature endpoint<br/>authz, consent, quota]
  end

  subgraph AIP["AI Platform (isolated VPC subnet, no internet egress)"]
    G[AI Gateway<br/>prompt registry, routing, metering]
    IG[Input guard<br/>PII scrub + safety classifier]
    RAG[Retriever<br/>embeddings + MariaDB VECTOR + reranker]
    OG[Output guard<br/>safety, age fit, answer-leak, grounding]
    subgraph GPU["GPU inference servers (own GPUs)"]
      V1[vLLM: Tutor LLM]
      V2[vLLM: Fast LLM]
      V3[vLLM: Code LLM]
      EMB[Embedding + reranker server]
      SAFE[Safety classifier]
      ASR[Speech-to-text]
      TTS[Text-to-speech]
      VIS[OCR / vision / image gen]
    end
    REG[(Model registry<br/>MLflow + S3 weights)]
    VEC[(MariaDB VECTOR index)]
  end

  F -- mTLS --> G --> IG --> RAG --> VEC
  RAG --> G
  G --> V1 & V2 & V3
  V1 & V2 & V3 --> OG --> G --> F
  IG --> SAFE
  OG --> SAFE
  RAG --> EMB
  REG -. weights .-> GPU
  G --> M[(ai_usage<br/>metering)]
```

| Component | Technology | Notes |
|---|---|---|
| **AI Gateway** | PHP service (`ai-gateway/`, long-running PHP-FPM pool on the AI subnet) | The only entry point. Prompt templates are versioned in the registry, routing chooses the model by feature and load, quotas, caching, metering, SSE streaming |
| **LLM serving** | **vLLM** (OpenAI-compatible endpoint used **internally only**) | Continuous batching, paged attention, prefix caching for system prompts, AWQ/FP8 quantisation, LoRA adapters loaded per feature |
| **Embeddings / reranker** | Text Embeddings Inference (TEI) or vLLM embedding mode | Batch indexing of approved content; online query embedding |
| **Speech** | faster-whisper server; Piper/VITS TTS server | Audio is processed in memory and not stored unless consented |
| **Vector store** | MariaDB 11.8 `VECTOR` column + vector index (dedicated AI database) | See DATABASE.md §10 |
| **Model registry** | MLflow + S3 (`iqs-models`) | Versioned weights, model cards, eval results, approvals |
| **Orchestration** | Docker containers on dedicated GPU servers, provisioned with Terraform + Ansible; a small PHP scaler adds or removes cloud GPU servers on queue depth | Batch-only models (content drafting, image generation) run on scheduled servers that are switched off when idle |
| **Observability** | OpenTelemetry + DCGM GPU metrics | Tokens/s, time-to-first-token, GPU utilisation, cost per feature |

### 11.4 Request flow and guardrails

1. **Feature endpoint** (App API) checks role, consent (`ai_tutor`, `voice_practice`), age band, entitlement and the daily quota. AI is **disabled during CBT mocks and Olympiad contests**.
2. **Pseudonymisation:** the learner is referenced only by a pseudonymous ID; names, school and contact details are removed from the text.
3. **Input guard:** the safety classifier checks for self-harm, abuse, sexual content, personal-information sharing and jailbreak attempts. Safeguarding-relevant signals (for example disclosure of harm) **escalate to the safeguarding queue** and the learner sees a safe, supportive response with trusted-adult guidance.
4. **Retrieval:** approved curriculum chunks for the learner's framework, class and language.
5. **Prompt rendering:** versioned, band-specific system prompt (tone, reading level, language), using prefix caching.
6. **Generation** on the routed model.
7. **Output guard:** safety check, reading-level check, **answer-leak check** (the tutor guides; it doesn't give the final answer in practice mode), grounding check against retrieved content.
8. **Metering** to `ai.ai_usage`; redacted transcript kept 30 days for safety review, then deleted.

**Pedagogy rules:** Socratic by default; if there's no relevant curriculum content the tutor says so and suggests asking a teacher; maths answers are checked by a symbolic solver (SymPy) before being shown, because LLMs make arithmetic mistakes.

### 11.5 Fine-tuning and evaluation

- **Fine-tuning:** LoRA / QLoRA adapters on the base models for (a) Socratic tutoring style per age band, (b) Nigerian, Ghanaian and Kenyan curriculum vocabulary and examples, (c) Nigerian English and Pidgin understanding, (d) WAEC/JAMB-style marking rubrics. Preference tuning (DPO) uses teacher-rated responses.
- **Training data policy:** training uses author-created, licensed and synthetic data reviewed by teachers. **Learner conversations are not used for training** unless a separate, explicit guardian consent exists *and* the data is de-identified and reviewed. Default: not used.
- **Training infrastructure:** a separate GPU pool (or rented GPU capacity in a dedicated, isolated account under IQSkool's control), with no production data access by default.
- **Evaluation gate (every model, adapter or prompt change):**
  - Subject correctness sets per curriculum and band (maths, English, science, coding).
  - Safety red-team set (child-specific risks, jailbreaks, personal-information extraction).
  - "Didn't give away the answer" and reading-level checks.
  - African language quality sets (Yoruba, Igbo, Hausa, Pidgin, French), reviewed by native speakers.
  - Latency and throughput on the target GPU.
  - A change ships only if it matches or beats the current deployment; it then rolls out as a canary (5% → 50% → 100%).

### 11.6 GPU capacity and cost model

| Pool | GPU class | Runs | Phase 2 starting point |
|---|---|---|---|
| `gpu-small` | 24 GB (e.g. NVIDIA L4) | Fast LLM (4–8B, quantised), embeddings, reranker, safety classifier, speech-to-text | 2 nodes, autoscale 2–6 |
| `gpu-large` | 48–80 GB (e.g. L40S / A100 / H100) | Tutor LLM and Code LLM (14–32B, AWQ/FP8) | 2 nodes, autoscale 2–8 |
| `gpu-batch` | Spot / off-peak | Content drafting, nightly parent summaries, re-embedding, image generation | 0 → N (scale to zero) |

- **Sizing method:** peak concurrent AI sessions ≈ DAU × AI-active share × peak-hour factor. Load-test each model on the target GPU to get sustainable concurrent streams per GPU, then add 30% headroom. The starting point above is validated with load tests before launch; it is not a promise.
- **Cost control:** small-model-first routing (Fast LLM answers most hints; Tutor LLM only for multi-turn tutoring); pre-authored hints before any AI; response cache for repeated hint requests; prefix caching; per-plan quotas (API.md §7); nightly batch for non-interactive jobs; scale-down overnight in West Africa Time.
- **Graceful degradation:** when GPUs are saturated, the gateway returns `503 ai.capacity_unavailable` and clients fall back to pre-authored hints and worked solutions. There is **no fallback to an external AI API**.
- **On-device AI (later):** small speech-to-text and keyword models in the browser (WebAssembly) for offline phonics and pronunciation practice, reducing server GPU load and working without data.

### 11.7 Recommendations and adaptive learning (classical ML)

A home-feed ranker across modules combines due SRS reviews, roadmap next steps, weak skills (with a matching Q-Maths quest), upcoming contests and the streak goal. It starts rule-based and moves to a learned ranker once there's enough data. Mastery uses BKT, then DKT; item difficulty uses IRT. All of these train and run in-house on CPU, from the analytics tables data.

---

## 12. Child safety, privacy and compliance

| Regulation / code | Applies because | Key controls |
|---|---|---|
| **Nigeria Data Protection Act 2023** (NDPC) | Nigerian users, NG company | Lawful basis, guardian consent for children, DPIA, DPO, breach notice within 72 h, cross-border transfer safeguards, registration with NDPC as a data controller of major importance if thresholds are met |
| **GDPR / UK GDPR + UK Age Appropriate Design Code** | UK/EU diaspora | High-privacy defaults, DPIA, no nudge techniques, geolocation off, profiling off by default |
| **COPPA** (US) | US under-13s | Verifiable parental consent, data minimisation, no behavioural ads |
| Ghana DPA 2012, Kenya DPA 2019, South Africa POPIA | Regional users | Consent, local registration where required |
| Consumer protection (FCCPC, ASA, FTC) | Marketing claims, subscriptions | Substantiated stats, clear renewal terms, easy cancellation |

**Safety architecture**
- **Verifiable parental consent:** a small card authorisation (refunded), OTP to a verified guardian phone, or school-as-agent consent for school-provisioned accounts.
- **No ads and no third-party trackers** in learner surfaces.
- **Safeguarding module:** report button everywhere, triage queue with SLAs, escalation to a Designated Safeguarding Lead, evidence preservation, legal-request handling, blocklists.
- **Content moderation:** automated classifiers plus human review for any user-generated content (project descriptions, portfolio, chat 13+).
- **Adult–child contact:** only through verified tutors/teachers on platform, logged and recorded; there is no way to discover a child by searching.
- **Wellbeing:** screen-time limits set by guardians, bedtime mode, break reminders.

---

## 13. Africa-first engineering (connectivity, devices, payments)

| Constraint | Design response |
|---|---|
| Expensive, intermittent data | **Data-saver / Lite mode** (no autoplay, 240p video, compressed images); offline content packs; delta sync; show data usage per pack |
| Low-end Android (2–3 GB RAM, Android 9+) | Server-rendered pages with little JS, games and editors loaded only on their own pages, PixiJS low-res textures, a small TWA wrapper, memory budgets tested on real devices |
| Power outages / device sharing | Autosave every interaction; resumable sessions; profile switching |
| Network latency to cloud | Cloudflare edge (Lagos, Accra, Nairobi, Johannesburg PoPs) for static content and caching; realtime servers placed for the lowest RTT; async game modes |
| Payments | Bank transfer, USSD, mobile money, cards; family and school invoices; **pay-per-term** option to match school-fee rhythms |
| Parent reach | WhatsApp reports, SMS fallback; parent web view without an app install |
| Languages | UI in English, Nigerian Pidgin, Yoruba, Igbo, Hausa, French, Swahili (phased); content in English first, with heritage-language content in Q-Lang |
| School environments | **Classroom offline hub (phase 3):** a local cache box (Raspberry Pi/mini-PC) serving content packs over school Wi-Fi and syncing when online |

---

## 14. Infrastructure and deployment

### 14.1 Cloud topology

- **Edge:** Cloudflare (DNS, CDN, WAF, bot management, R2 for public media, Turnstile captcha on adult forms).
- **Primary region:** AWS **eu-west-2 (London)**, which has good subsea-cable latency to West Africa and a full service set. **DR / African presence:** AWS **af-south-1 (Cape Town)** for backups, warm standby and future data-residency needs. Reassess when a hyperscaler region opens in Nigeria, or for school/government contracts that require local hosting (local DCs such as Rack Centre or MDXi).
- **Compute:**
  - Phase 1: **Nginx + PHP-FPM 8.3** on Linux VMs (two app servers behind a load balancer), Redis, and the realtime and worker processes under Supervisor. Built with Docker images for local and CI; servers configured with **Ansible**.
  - Phase 2+: add app servers horizontally, separate realtime and worker servers, the code-runner servers, and the **self-hosted AI GPU servers** (`gpu-small`, `gpu-large`, `gpu-batch`).
  - **AI isolation:** GPU servers sit in a dedicated private subnet with **no internet egress**; model weights are pulled only from the private `iqs-models` bucket. An egress firewall also blocks third-party AI API domains from every other server.
  - **On-premises option:** because the stack is plain PHP + MariaDB and AI is self-hosted, the whole platform (including GPUs) can run in a Nigerian colocation facility, or on a VPS/cPanel host for small deployments, for tenants that require local processing.
- **Data:** MariaDB 11.8 LTS primary + replica (managed service where it offers 11.8, otherwise self-managed with automated failover via MaxScale), Redis, S3 + R2.
- **IaC:** Terraform (cloud resources) + Ansible (server configuration); deployments by CI with atomic release folders and a `current` symlink for instant rollback.

### 14.2 Environments

`local (docker compose)` → `preview (per-PR, ephemeral)` → `staging (prod-like, synthetic data)` → `production`. No real child data outside production, ever; staging uses generated fixtures.

### 14.3 Scaling hotspots

| Hotspot | Strategy |
|---|---|
| Exam-season spikes (WAEC/JAMB windows) | Pre-scale on calendar; read replicas; CDN-cached item assets; queue-based grading |
| Live Olympiad contests | Pre-warmed realtime rooms; Redis leaderboards; queued submissions with backpressure |
| Code runner bursts | Warm VM pools; per-tier concurrency quotas; fallback to client-side execution |
| Self-hosted AI load (homework hours, exam season) | Add GPU servers on queue depth (scaler), small-model-first routing, pre-authored hint fallback, response and prefix caching, nightly batch for non-interactive jobs |

---

## 15. Security architecture

- **Standard:** OWASP ASVS Level 2 as the baseline (Level 3 for identity, payments and consent).
- **Data protection:** TLS 1.2+ everywhere; AES-256 at rest (KMS); field-level encryption for DOB, phone and guardian ID verification data; secrets in AWS Secrets Manager; no secrets in the repo.
- **AppSec:** SAST (Semgrep), dependency scanning (Dependabot / OSV), container scanning (Trivy), DAST on staging, signed images (cosign), SBOMs.
- **Runtime:** WAF, rate limiting per IP / account / learner, Turnstile on signups, anomaly detection on logins.
- **Sandbox security:** code runner VMs have no network, ephemeral filesystems, seccomp, cgroups limits, and are separated from core VPC subnets.
- **Content isolation:** user-generated HTML/JS is served only from a separate registrable domain (`iqskoolusercontent.com`).
- **Access:** least-privilege IAM, SSO + MFA for staff, just-in-time production access, all admin actions in the immutable audit log.
- **Payments:** PCI scope minimised (hosted checkout / provider SDKs; card data never touches IQSkool servers), webhook signature verification, idempotent processing.
- **Programme:** annual pen test, bug bounty (post-launch), incident response runbook, tabletop exercises.

---

## 16. Observability and reliability

- **OpenTelemetry** traces, metrics and logs → Grafana stack (Tempo, Prometheus/Mimir, Loki); **Sentry** for web and mobile crashes; real-user monitoring segmented by **country, network type and device class**.
- **SLOs:**

| Service | SLO |
|---|---|
| Core API availability | 99.9% monthly |
| Learner home p95 latency (server) | < 300 ms |
| CBT answer save | 99.95% success, p95 < 250 ms |
| Realtime move round-trip (in-region) | p95 < 150 ms |
| Payment webhook processing | 99.99% eventually processed, < 1 min p95 |

- Error budgets gate risky releases; feature flags (**GrowthBook** or Unleash) for gradual rollout and A/B tests.
- **DR targets:** RPO ≤ 15 min, RTO ≤ 4 h; quarterly restore drills.

---

## 17. Repository layout and engineering workflow

### 17.1 Repository layout (plain PHP)

```
iq_1/
├─ README.md
├─ scaffold.py                 # single source of truth for the file tree (generates docs/file-structure.md)
├─ composer.json               # small vetted libraries only (no framework)
├─ config/                     # app, database, roles, payments, mail, features, ai (internal endpoints only)
├─ database/
│  ├─ migrations/              # 001_... numbered SQL, never edited after release
│  ├─ seeds/                   # reference data and demo data (separate files)
│  └─ schema.sql, install.sql, upgrade.sql   # generated by scripts/db-migrate.php
├─ includes/                   # one <subject>_functions.php per feature (§7.1); all SQL lives here
│  └─ games/                   # chess, wordtile (GADDAG), qcode, qmaths, qlang rules in PHP
├─ public/                     # pages (one file per URL), handlers/, api/v1/, webhooks/, assets/ (§6.1)
├─ templates/                  # header, footer, dashboard layouts, partials/
├─ lang/                       # translation files (en, pcm, yo, ig, ha, fr, sw)
├─ services/
│  ├─ realtime/                # PHP Workerman WebSocket server
│  ├─ workers/                 # queue workers, outbox relay
│  └─ code-runner/             # PHP worker + isolate sandbox images
├─ ai-gateway/                 # PHP AI gateway; serving/ (vLLM configs), evals/, finetune/
├─ scripts/                    # migrate, seed, backups, cron, docs generators, md-to-docx
├─ tests/                      # Unit/, Feature/ (real HTTP), E2E/ (Playwright), fixtures/
├─ infra/                      # Terraform, Ansible, monitoring, load tests
├─ content/                    # seed curricula, skill graph, sample items (non-licensed)
├─ docs/                       # a0_dev.md, ARCHITECTURE.md, DATABASE.md, API.md, CLIENT_REQUIREMENTS.md,
│                              # OPERATIONS.md, PROMPT_LOG.md, new-saas-doc-guide.md, new-saas-business-guide.md, decisions/
└─ legacy/                     # index_ok2.php, nav.php (until replaced)
```

### 17.2 Workflow

- Trunk-based development, short-lived branches, required reviews, conventional commits.
- **CI (GitHub Actions):** `php -l`, PHPStan, PHP-CS-Fixer, PHPUnit (unit + feature), table-prefix and SQL-placement checks, migration checks, OpenAPI validation and breaking-change diff, Playwright E2E, Lighthouse/page-weight budgets, security scans, docs drift checks.
- **CD:** main → staging automatically; production via a release train with canary (10% → 50% → 100%) and automatic rollback on SLO burn.
- Android: the PWA updates with every web release; the Trusted Web Activity wrapper is released to the Play Store only when its shell changes (staged rollout).

---

## 18. Delivery roadmap

| Phase | Timeline (indicative) | Scope |
|---|---|---|
| **0 — Foundation** | Months 0–2 | Repository structure, CI/CD, infra (PHP-FPM servers, MariaDB, Redis, Cloudflare). Rebuild the marketing site as server-rendered PHP (keep the current copy, new pricing, age range 5–18, real stats). Identity (guardian + child PIN), households, consent, catalogue, price book, Paystack + Stripe checkout, entitlements. Design system v1 with 4 bands. |
| **1 — Core learning (MVP)** | Months 2–5 | **StudyMate** (Maths + English, Primary 1 – JSS 3, NG curriculum first): diagnostic, roadmap, practice, BKT, SRS, parent weekly report via WhatsApp/email. **TechKids** Free + Pro: Blockly/Scratch, Pyodide Python, HTML/JS sandbox, Kanban projects, portfolio. Gamification v1. Installable PWA + Android TWA (offline packs). |
| **2 — Exams and games** | Months 5–8 | **ExamPrep**: item bank, CBT simulator (JAMB/WAEC/BECE/Common Entrance), mocks, gap→StudyMate remediation. **MindGames** v1: Chess (AI, puzzles, casual + rated, tournaments) and **Q-Maths Quest**. Realtime server (PHP WebSocket). GPU servers; self-hosted AI tutor (13+ beta) after passing the eval gate. Classroom/educator portal v1, school seat licensing. **EdNet v1**: Resources library, Growth & Productivity workspace (planner, AI lesson planner, report comments), Short Courses + Certification (first 6 courses incl. safeguarding and teaching coding). Flutterwave + mobile money. |
| **3 — Compete and expand** | Months 8–12 | **Olympiad** (challenge ladder, contests, Glicko ratings, certificates, informatics judge on the Code Runner). **Q-Code Quest**, **Word-tile game**, **Q-Lang** (English phonics + Yoruba/Igbo/Hausa + French). TechKids Elite/Genius with server code runner. **EdNet v2**: Educator Appraisal (frameworks, observations, cycles), Ed-Connect communities, mentoring and job board, verifiable credentials. Ghana and Kenya curricula, UK KS2–KS3 packs for diaspora. |
| **4 — Ecosystem** | Year 2 | EdNet Ed-Connect tutor marketplace (verified tutors, bookings, video, payouts), resource creator marketplace, CPD accreditation, eBook Hub, Multi-Student Hub for tutors, LTI/OneRoster integrations, classroom offline hub, learned recommendation models, move the realtime server and CBT autosave endpoints to dedicated servers if load warrants it. |

**Indicative team for phases 0–2:** 1 tech lead/architect, 1 ML engineer (model serving, fine-tuning, evals; from phase 2), 3 full-stack PHP engineers, 1 frontend/PWA engineer, 1 game/realtime engineer, 1 DevOps/SRE (shared), 1 product designer (child UX), 1 QA, plus a curriculum/content team (subject experts per exam) and a part-time DPO/safeguarding lead.

---

## 19. Architecture decision records (summary)

| ADR | Decision | Status |
|---|---|---|
| 001 | **PHP 8.3 + MariaDB, server-rendered pages, no framework**; refactor the current pages into the new structure route by route | Accepted |
| 002 | **Modular monolith** in plain PHP with per-module table prefixes and an outbox table; separate processes only for realtime, workers, code execution and the AI gateway | Accepted |
| 003 | Organisation-based multi-tenancy: `org_id` on every tenant table, tenant-scoped query helpers, relationship checks in PHP, leakage tests in CI | Proposed |
| 004 | Under-13 learners have no email/password; guardian-owned profiles with PIN/picture login and verifiable parental consent | Proposed |
| 005 | Price book with regional currencies; plans separate from course add-ons; provider-agnostic entitlements (Paystack, Flutterwave, Stripe) | Proposed |
| 006 | Client-side code execution (Blockly, Pyodide, sandboxed iframe) by default; gVisor/Firecracker runner for grading and advanced tracks | Proposed |
| 007 | Server-authoritative game logic in a PHP (Workerman) realtime server; Glicko-2 ratings | Proposed |
| 008 | Ship the word-tile game under original branding unless a Scrabble licence is obtained; open/curated dictionaries | Proposed |
| 009 | **Self-hosted AI only**: open-weight models (commercially licensed) served with vLLM on IQSkool GPUs; no third-party AI APIs; access only through the AI Gateway (guardrails, RAG grounding, metering); disabled in assessments | Proposed |
| 010 | AWS eu-west-2 primary + af-south-1 DR behind Cloudflare; Nginx + PHP-FPM on VMs (Terraform + Ansible); GPU servers from phase 2; Nigerian colocation option | Proposed |
| 011 | xAPI-style learning events in a partitioned MariaDB table as the single analytics source; columnar store only when volume requires | Proposed |
| 012 | Offline-first content packs and append-only response sync for mobile and PWA | Proposed |
| 013 | Model licence register: only commercially licensed open weights in production; non-commercial models (e.g. CC-BY-NC) for research only | Proposed |
| 014 | Database and API standards as defined in DATABASE.md and API.md (MariaDB table prefix per module, tenant-scoped helpers, UUIDv7, REST + OpenAPI 3.1, problem+json) | Proposed |
| 015 | EdNet as the sixth core module, for adult educators only; appraisal data owned by the school tenant; CPD records and credentials owned by the educator; AI never scores educators | Proposed |
| 016 | Product renamed from IQBoom to IQSkool across domains, identifiers and documents | Accepted |
| 017 | Price book: Pro ₦4,500, Elite ₦6,500, Genius ₦9,000 per learner per month; Family (2 children) ₦7,500, Family Plus (3–5) ₦12,500, Teacher Pro ₦5,000 per month; School ₦3,500 per learner per year | Accepted |
| 018 | Resource Hub: own and affiliate items; affiliate links to adults only with disclosure; safety and privacy review before listing ([resource-hub.md](./resource-hub.md)) | Accepted |

Each ADR is written up in `docs/decisions/ADR-NNN-title.md` (template: [decisions/ADR-000-template.md](./decisions/ADR-000-template.md)); ADR-001 to ADR-003 are written, the rest follow as they are accepted.
