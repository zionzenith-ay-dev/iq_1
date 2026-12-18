# Bipnov and IQSkool: comparison of stack, cost, revenue, value and complementary features

> Owner: Lead Product Developer + Finance · Last reviewed: 2026-11-18 · Status: Planning document (estimates to be replaced by actuals and the finance model)
> Purpose: compare the two SaaS products side by side (stack, development cost, operating cost and revenue for the first three years) and show where they create the most value and impact together.
> Related: [business-plan.md](./business-plan.md) · [cost-and-capacity.md](./cost-and-capacity.md) · [billing.md](./billing.md) · [CLIENT_REQUIREMENTS.md §15](./CLIENT_REQUIREMENTS.md) · Bipnov *System Design Document* (Stage 10, migrations 001–069)

## Contents

1. [How to read this document](#1-how-to-read-this-document)
2. [At a glance](#2-at-a-glance)
3. [Products, customers and business models](#3-products-customers-and-business-models)
4. [Technology stack](#4-technology-stack)
5. [Development cost (3 years)](#5-development-cost-3-years)
6. [Operating cost (3 years)](#6-operating-cost-3-years)
7. [Revenue (3 years)](#7-revenue-3-years)
8. [Three-year financial summary](#8-three-year-financial-summary)
9. [Value and impact assessment](#9-value-and-impact-assessment)
10. [Complementary features and integration plan](#10-complementary-features-and-integration-plan)
11. [Combined scenario: two products, shared platform](#11-combined-scenario-two-products-shared-platform)
12. [Recommendations](#12-recommendations)
13. [Assumptions register and open decisions](#13-assumptions-register-and-open-decisions)

---

## 1. How to read this document

- **Currency:** Nigerian naira, **₦ millions** unless stated. US-dollar figures use a planning rate of **₦1,550 = $1**.
- **Years:** Year 1 = the first 12 months from **1 December 2026**.
  - **IQSkool:** Year 1 includes about 5 months of build before general availability on **1 January 2027**, then 7 live months.
  - **Bipnov:** built through Stage 10, so the model assumes it **trades for the full 12 months** of Year 1.
- **What "development cost" means:** product, engineering, design, QA, DevOps and content/curriculum people, plus content licences and production.
- **What "operating cost" means:**
  - hosting, self-hosted AI (GPUs), messaging, tools, compliance and payment fees
  - support, safeguarding, delivery and payouts staff
- **What is excluded:** go-to-market (marketing, sales, events, prizes), office and founder costs. "Contribution" therefore means revenue − development − operations **before** go-to-market.
- **Status of the figures:**
  - IQSkool figures follow its own plans: the [business plan](./business-plan.md) base case (₦14.0m MRR in month 12 after launch), the team in [CLIENT_REQUIREMENTS.md §15](./CLIENT_REQUIREMENTS.md) and the GPU plan in [cost-and-capacity.md](./cost-and-capacity.md).
  - **Bipnov's System Design Document gives no prices or volumes**, so its revenue drivers are planning assumptions (§13), written down so they can be checked and replaced.
- **The model** is a short script whose numbers feed every table. Change an assumption in §13 and re-run it; all totals reconcile.

## 2. At a glance

| | **Bipnov** | **IQSkool** |
|---|---|---|
| What it is | Applied-skills learning, Prokathon challenges, mentoring, advisory, outsourcing and TaaS for **African professionals** | Learning, exam prep, coding, brain games, competitions and teacher growth for **learners aged 5–18, their parents, schools and educators** |
| Stage today | Built through **Stage 10**: 201 tables in 69 migrations, ~670 automated tests, Phase 3–4 revenue lines live | Built through **step 0.9 + parts of phases 1–4**: 91 tables built (184 migrations planned), 526 PHPUnit tests + 124-check end-to-end smoke, launch 1 Jan 2027 |
| Core stack | Plain procedural PHP 8.2+, MySQL 8 / MariaDB 10.6+, server-rendered, no Redis, cron queue, Paystack (NGN + USD) | Plain PHP 8.3, MariaDB 11.8, server-rendered, Redis, PWA/offline, **self-hosted open-weight AI**, Paystack (NGN) |
| Main customers | Individuals (B2C), employers and organisations (B2B), professional bodies | Families (B2C), schools (B2B), educators (B2C/B2B), sponsors |
| Revenue engine | Memberships + courses/tracks + accelerators/advisory + **outsourcing and TaaS take rate** | **Subscriptions (3/6/12 months)** + school seats + EdNet courses + tutoring commission + Olympiad/sponsorship |
| 3-year revenue (base) | **₦1,193m** (≈ $770k) | **₦859m** (≈ $554k) |
| 3-year development cost | ₦515m | ₦852m |
| 3-year operating cost | ₦201m | ₦428m (₦204m of it GPUs) |
| 3-year contribution (before go-to-market) | **+₦478m** | **−₦421m** (−₦287m with the lean-AI plan in §6.3) |
| Month of operating break-even (base) | ≈ month 13 | ≈ month 30 |
| Peak funding need (before go-to-market) | ≈ ₦79m | ≈ ₦438m (≈ ₦371m with lean AI) |
| Primary impact | Employability, income and productivity of young professionals and SMEs | Learning outcomes, exam readiness and digital skills of children; teacher quality |

**Reading the comparison:**
- **Bipnov** is the faster cash generator. It is already built, has no GPU bill, and earns B2B take-rate revenue.
- **IQSkool** is the larger long-term market and the deeper social-impact play. It needs more funding before it pays for itself, mainly because of its content and AI costs.
- **Together** they form a **talent pipeline from age 5 to professional life**, with clear cross-selling and shared-service savings (§10–11).

## 3. Products, customers and business models

| Area | Bipnov | IQSkool |
|---|---|---|
| Learning | 4 pillars, 53 courses with capstones, 15 executive tracks, 20 accelerators, Job Simulation Lab (18 simulations), Playground labs | StudyMate (Elementary → A-Level), TechKids (23 courses), ExamPrep (WAEC, NECO, JAMB, BECE, IGCSE, SAT…), MindGames (chess, Q-Maths, Q-Code, word tiles, Q-Lang), Resource Hub |
| Competition | **Prokathon**: 30 quests across 4 levels, rubric judging, points ledger, public leaderboard | **Olympiad**: daily challenges → contests → finals, ranks, awards, verifiable certificates |
| Professional growth | Mentoring, advisory engagements, career ladder, CPD towards professional bodies | **EdNet**: appraisal (educator standards), 17 short courses with certificates (educators, parents, school leaders, children's homes, special needs, management) |
| Marketplace | Freelance projects, pro services, outsourcing hires and squads, agency delivery, TaaS, Dev Mart, ads, affiliates | Tutor marketplace: top 3/10/20% appraised tutors, live tutoring (3–6 months), tutor-made StudyMate subjects with royalties |
| Organisations | Organisations with team seats, delivery managers, professional bodies, employers (TechHR) | Schools and clubs (classes, seats, reports, appraisal cycles), households, tutor network |
| Safety model | Adults: role + ownership checks, optional 2FA | **Children first:** guardian consent, child PIN/picture login on trusted devices, staff 2FA required, first-name-only sharing, safeguarding queue |
| Pricing basis | NGN and USD prices per item; monthly memberships (Free, Entry, Advance, Pro) with course discounts | NGN price book; every purchase for **3, 6 or 12 months**, no auto-renewal; plans gate modules by tier |

## 4. Technology stack

| Layer | Bipnov | IQSkool | Comment |
|---|---|---|---|
| Language and style | Plain procedural PHP 8.2+, one file per URL, `includes/<domain>_functions.php` | Plain PHP 8.3, one file per URL, `includes/<subject>_functions.php` | **Same architecture family**: code, reviews and juniors can move between the two |
| Database | MySQL 8 / MariaDB 10.6+, 201 tables, double-entry wallet ledger | MariaDB 11.8 (UUID type, partitions, JSON, CHECK), 91 tables built, double-entry billing ledger | IQSkool uses newer MariaDB features (UUIDv7 keys, partitioned event tables) |
| Background work | DB-table queue + cron, file cache, no Redis | Outbox table + workers, **Redis** (sessions, rate limits, leaderboards), cron | Bipnov runs on cPanel shared hosting; IQSkool needs a VPS or cloud |
| Realtime | Polling (chat every 5 s) | WebSocket server planned for chess, duels and contests (step 2.2) | IQSkool games need realtime |
| Front end | Server-rendered HTML, small vanilla JS, strict CSP | Server-rendered HTML, small vanilla JS, strict CSP, **PWA + offline packs**, child UI by age band | Both are light on low-end phones |
| AI | None | **Self-hosted open-weight models only** (vLLM on owned/rented GPUs; no third-party AI APIs) | IQSkool's largest operating cost line |
| Identity | Email + password, optional TOTP 2FA, social sign-in (042) | Email verification, Google/Facebook/LinkedIn with verified ID tokens, **staff TOTP required**, guardian consent, **child PIN/picture login** | IQSkool's identity is stricter because of children |
| Payments | Paystack hosted checkout + webhook + verify; NGN and USD; wallets, escrow, payouts | Paystack hosted checkout + signed webhook + verify; NGN; term entitlements, tutor payouts, royalties | **Same gateway and pattern**: one shared payments/ledger library is realistic |
| Certificates | Random 80-bit codes, public verification, PDF | **Ed25519-signed** certificates, public verification for EdNet and Olympiad | IQSkool's signing can be shared with Bipnov |
| API | Public read-only JSON API v1 with scoped tokens; Telegram/WhatsApp bots | Versioned JSON API planned (2.6); WhatsApp messaging | Bipnov's API conventions can be reused |
| Hosting | Docker, VPS, cloud VM, **cPanel**, XAMPP; single VM to start | Docker (Nginx, PHP-FPM, MariaDB, Redis, Mailpit), VPS/cloud; GPU nodes from phase 2 | Bipnov is cheaper to host |
| Testing and CI | PHPUnit (~670 tests), PHPStan level 5, GitHub Actions deploy with rollback | PHPUnit (526), 124-check end-to-end smoke, smoke test of all public URLs, scaffold check; CI template ready | Both are test-first |
| Compliance | NDPA 2023 + GDPR, no IPs in analytics | NDPA 2023 + children's privacy, safeguarding, DPIA, pseudonymous analytics | Both minimise data |

**Engineering conclusion:**
- **Shared:** both products share the same discipline (procedural PHP, MariaDB, Paystack, strict CSP, test-first).
- **Shareable libraries:** identity/2FA, payments + ledger, certificates, notifications/queue and the admin/audit tooling can become **one shared library set**.
- **Kept separate:**
  - each product's domain modules
  - IQSkool's child-safety features
  - IQSkool's AI gateway

## 5. Development cost (3 years)

### 5.1 Team assumptions

Monthly loaded cost per person (salary + benefits + equipment), Lagos-based hybrid team, planning figures:

| Role | ₦m / month | IQSkool (count, from month) | Bipnov (count) |
|---|---|---|---|
| Lead product developer / PM | 2.0 | 1, m1 | 1 product owner/designer (₦1.5m) |
| Tech lead / architect | 2.5 | 1, m1 | 1 |
| Full-stack PHP engineers | 1.3 | 3, m1 | 3 + 2 juniors (₦0.6m) |
| Frontend / PWA engineer | 1.1 | 1, m2 | — |
| Product designer (child UX) | 1.0 | 1, m1 | (in product owner) |
| QA engineer | 0.8 | 1, m3 | 1 |
| DevOps / SRE (shared) | 1.6 | 0.5, m1 | 0.5 |
| Game / realtime engineer | 1.4 | 1, m5 | — |
| ML engineer (self-hosted AI) | 2.2 | 1, m5 | — |
| Curriculum lead + subject authors | 0.55 | 6, m1 | 3 learning admin + content producers (₦0.6m) |
| Educator programmes + instructional designers | 0.65 | 3, m4 | — |

Salaries rise **10% a year**. Content licences and production (past questions, audio, video) are added to development.

### 5.2 Development cost per year (₦m)

| | Year 1 | Year 2 | Year 3 | **3 years** |
|---|---|---|---|---|
| IQSkool: people | 228.4 | 276.5 | 304.2 | 809.1 |
| IQSkool: content licences and production | 8.0 | 15.0 | 20.0 | 43.0 |
| **IQSkool total** | **236.4** | **291.5** | **324.2** | **852.2** (≈ $550k) |
| Bipnov: people | 150.0 | 165.0 | 181.5 | 496.5 |
| Bipnov: content | 4.0 | 6.0 | 8.0 | 18.0 |
| **Bipnov total** | **154.0** | **171.0** | **189.5** | **514.5** (≈ $332k) |

**Notes:**
- **Bipnov's build to date is sunk cost and excluded.** Rebuilding its current scope (201 tables, Phases 1–4, ~670 tests) would take an estimated **₦150–200m** (≈ 100–130 person-months). This is useful as a valuation reference, not as a future cost.
- **IQSkool's Year 1 includes the build to launch.** The [dev timeline](./a0_dev.md) estimates 130–150 person-months for phases 0–3.
- **IQSkool is more expensive to develop** for four reasons: children's UX and safeguarding, six modules plus EdNet, realtime games, and self-hosted AI (an ML engineer).

## 6. Operating cost (3 years)

### 6.1 IQSkool (₦m)

| Line | Year 1 | Year 2 | Year 3 | Assumption |
|---|---|---|---|---|
| Hosting (app, MariaDB, Redis, storage, CDN) | 11.3 | 26.0 | 40.9 | $200/m staging for 5 months, then $900/m; $1,400/m in Y2; $2,200/m in Y3 |
| **Self-hosted AI (GPUs)** | 2.8 | **89.3** | **111.6** | 1 inference GPU from month 10 ($600/m); 2 small + 2 large in Y2 ($4,800/m); $6,000/m in Y3 (reserved mix) |
| Messaging (SMS, WhatsApp, email) | 4.0 | 12.0 | 24.0 | Reports and OTPs; WhatsApp/email preferred |
| Tools and monitoring | 6.0 | 9.0 | 12.0 | Monitoring, licences, app stores |
| Compliance (DPIA, legal, pen test, insurance) | 6.0 | 8.0 | 10.0 | Children's data needs more |
| Payment fees (≈1.8% blended) | 0.8 | 4.5 | 10.2 | Paystack local 1.5% + ₦100 (capped), some cards at 3.9% |
| Support + safeguarding/DPO staff | 10.7 | 13.5 | 14.9 | 1.5 support from month 4, part-time DPO/safeguarding |
| **Total** | **41.6** | **162.4** | **223.6** | **3 years: ₦427.5m** (≈ $276k) |

### 6.2 Bipnov (₦m)

| Line | Year 1 | Year 2 | Year 3 | Assumption |
|---|---|---|---|---|
| Hosting | 2.8 | 8.4 | 20.5 | Single VM ($150/m) → managed DB + CDN ($450/m) → 2 web nodes, Redis, object storage ($1,100/m), following its scaling path |
| AI | 0 | 0 | 0 | No AI in the current design |
| Messaging (email, Telegram, WhatsApp) | 1.5 | 4.0 | 8.0 | |
| Tools and monitoring | 4.0 | 6.0 | 8.0 | |
| Compliance | 3.0 | 4.0 | 6.0 | NDPA/GDPR, pen test |
| Payment fees (≈1.8% blended) | 2.2 | 6.3 | 13.0 | NGN + USD (international cards cost more) |
| Support, delivery manager, finance/payouts staff | 31.2 | 34.3 | 37.8 | Outsourcing and payouts need a delivery and finance function |
| **Total** | **44.6** | **63.0** | **93.2** | **3 years: ₦200.9m** (≈ $130k) |

### 6.3 Sensitivity: lean AI plan for IQSkool

If IQSkool starts phase 2 with **one small GPU ($1,200/m in Y2, $2,400/m in Y3)**, it can grow it as AI usage and revenue prove out. The models are small (quantised 7–8B) and only the AI helper and teacher drafts run on them. This saves **₦67m a year in Y2 and Y3 (₦134m over three years)**, cutting IQSkool's peak funding need from ≈ ₦438m to ≈ ₦371m and its 3-year contribution from −₦421m to −₦287m. **Recommended** (§12).

## 7. Revenue (3 years)

### 7.1 IQSkool (₦m), base case

| Stream | Year 1 | Year 2 | Year 3 | Driver |
|---|---|---|---|---|
| Subscriptions: plans, Family, Teacher Pro, school seats | 29.8 | 168.0 | 360.0 | MRR 0.5 → 8.0 (7 live months) → 20 → 40; month-12-after-launch MRR ₦14m as in the business plan; Ghana, Kenya and diaspora from Y2 |
| EdNet courses (booked per course) | 6.0 | 30.0 | 70.0 | ₦3,000–5,000 per 3 months; ~1,500 → 7,000 → 16,000 bookings |
| Resource Hub one-off items | 2.0 | 10.0 | 25.0 | eBooks, workbooks and software for a term |
| Live tutoring commission | 1.5 | 18.0 | 50.0 | 15–25% of ₦75k–150k bookings |
| Olympiad entries and sponsorships | 4.0 | 25.0 | 60.0 | Entry fees, corporate sponsors, prizes funded by sponsors |
| **Total** | **43.2** | **251.0** | **565.0** | **3 years: ₦859.2m** (≈ $554k) |

**Scale implied in Year 3:** about 4,500 paying households, 80 schools (≈ 24,000 seats), 1,500 Teacher Pro subscribers and 150,000+ free learners.

### 7.2 Bipnov (₦m), base case (planning assumptions)

| Stream | Year 1 | Year 2 | Year 3 | Driver (assumed; see §13) |
|---|---|---|---|---|
| Memberships (Entry / Advance / Pro) | 48.0 | 150.0 | 318.0 | MRR 1 → 7 → 18 → 35 (e.g. ~700 Advance-equivalent members at ₦10k by end Y1) |
| Courses and executive tracks | 30.0 | 70.0 | 120.0 | Average course ₦45k, track ₦350k, member discounts applied |
| Accelerators and advisory | 18.0 | 45.0 | 90.0 | Engagements ~₦600k; advisory platform share |
| Outsourcing, agency and TaaS (platform share) | 20.0 | 70.0 | 160.0 | ≈ 25–27% take on hires/squads (service fee, protection, onboarding, lead fee) + TaaS projects |
| Ads, affiliates, Dev Mart, professional-body portals | 4.0 | 15.0 | 35.0 | Prepaid ad credit, 30% Dev Mart share, portal subscriptions |
| **Total** | **120.0** | **350.0** | **723.0** | **3 years: ₦1,193m** (≈ $770k) |

### 7.3 Revenue sensitivity (3-year totals, ₦m)

| Scenario | IQSkool revenue | IQSkool contribution | Bipnov revenue | Bipnov contribution |
|---|---|---|---|---|
| Conservative (IQSkool × 0.5, Bipnov × 0.6) | 429.6 | −842.4 | 715.8 | +9.0 |
| **Base** | **859.2** | **−420.5** | **1,193.0** | **+477.6** |
| Ambitious (IQSkool × 2, Bipnov × 1.6) | 1,718.5 | +423.3 | 1,908.8 | +1,180.5 |

## 8. Three-year financial summary

| ₦m | Y1 | Y2 | Y3 | 3 years |
|---|---|---|---|---|
| **IQSkool** revenue | 43.2 | 251.0 | 565.0 | 859.2 |
| IQSkool development | 236.4 | 291.5 | 324.2 | 852.2 |
| IQSkool operations | 41.6 | 162.4 | 223.6 | 427.5 |
| **IQSkool contribution** | **−234.8** | **−202.9** | **+17.2** | **−420.5** |
| **Bipnov** revenue | 120.0 | 350.0 | 723.0 | 1,193.0 |
| Bipnov development | 154.0 | 171.0 | 189.5 | 514.5 |
| Bipnov operations | 44.6 | 63.0 | 93.2 | 200.9 |
| **Bipnov contribution** | **−78.7** | **+116.0** | **+440.3** | **+477.6** |

| Indicator (base) | Bipnov | IQSkool |
|---|---|---|
| Gross margin after hosting, AI, messaging and payment fees (Y3) | ≈ 93% | ≈ 65% (≈ 77% with lean AI) |
| Development as % of revenue (Y3) | 26% | 57% |
| Operating break-even (monthly revenue ≥ monthly dev + ops) | ≈ month 13 | ≈ month 30 |
| Peak cumulative funding need before go-to-market | ≈ ₦79m | ≈ ₦438m (≈ ₦371m lean AI) |
| Revenue concentration | Balanced across five streams; B2B take rate grows to 22% | Subscriptions ≈ 64% in Y3; one-off streams growing |

**What drives the difference:**
1. **Bipnov is already built** and trades from month 1.
2. **Bipnov sells to adults and businesses**, with higher price points and B2B take rates.
3. **IQSkool** carries child-safety, content and **GPU** costs, and launches in month 5.

IQSkool's economics improve sharply once schools and families renew, because subscriptions compound. Two levers change its picture most:
- **the GPU plan**
- **school sales**, where one school brings hundreds of seats and their families

## 9. Value and impact assessment

### 9.1 Value to customers

| Customer | Bipnov value | IQSkool value |
|---|---|---|
| Learner / professional | Job-ready skills through capstones, simulations, quests and mentoring; verified portfolio and certificates; access to paid work (outsourcing, TaaS, freelance) | Personal practice at the right level, exam readiness (CBT mocks), coding and digital skills, safe games and competitions; verifiable Olympiad certificates |
| Parent / sponsor | — | One safe account for all children, reports that can be shared with teachers, control over devices, time and AI; predictable 3/6/12-month prices |
| Educator / mentor | Paid mentoring, advisory, instructing and testing work | Appraisal against clear standards, CPD courses and certificates, live tutoring income and royalties (top-appraised tutors) |
| Organisation | Vetted talent, squads with delivery management, QA as a service, staff upskilling, BI and automation | School dashboards, class tools, appraisal cycles, staff CPD, reports for parents |
| Employer / industry | Verified skills and portfolios, job pipeline (TechHR), sponsored quests | Sponsored Olympiads and scholarships; early sight of top young talent |

### 9.2 Social and economic impact

| Dimension | Bipnov | IQSkool |
|---|---|---|
| Problem addressed | Graduate unemployment and the skills gap; SMEs lacking affordable vetted talent | Uneven school quality, exam failure rates, low early digital skills; teachers with little structured development |
| Main outcome | Employability and income (jobs, gigs, promotions); productivity for SMEs | Learning gains and exam pass rates; digital and coding skills from age 5; better teaching |
| SDG alignment | SDG 8 (decent work), SDG 4.4 (skills for employment), SDG 9 (innovation) | SDG 4.1 / 4.2 / 4.4 / 4.c (quality education, early learning, digital skills, teacher quality), SDG 5 (girls in STEM), SDG 10 (access via low-data, offline, family plans) |
| Year-3 reach (base) | ≈ 3,000 paying members, ≈ 20,000 learners, 10,000 Prokathon participants, 400+ paid placements/squads | ≈ 30,000 paying learners (households + school seats), 150,000+ free learners, 1,500 Teacher Pro, 5,000+ educators with EdNet courses |
| Impact KPIs to track | % placed in work within 6 months; income change; quest pass rates; employer repeat rate | Mastery gain per term; mock-to-exam score change; WAEC/JAMB pass rates of active users; minutes learned per week; teacher appraisal improvement; % girls in TechKids |
| Inclusion | NGN + USD pricing, shared-hosting friendly | Low-data and offline mode, child login without email, special-needs courses for carers, children's homes course track |
| Main risks to impact | Placement quality; marketplace trust | Child safety; access cost for low-income families (school and sponsor seats mitigate); AI accuracy (human review, no AI scoring of teachers) |

### 9.3 Overall assessment

| Criterion (1–5) | Bipnov | IQSkool | Note |
|---|---|---|---|
| Speed to revenue | **5** | 2 | Bipnov is built and trading; IQSkool launches 1 January 2027 |
| 3-year profitability | **5** | 2 → 3 with lean AI | |
| Market size (Nigeria → Africa → diaspora) | 4 | **5** | 20m+ school-age learners in Nigeria alone |
| Defensibility | 4 (network: talent + employers) | **5** (schools, families, content, curriculum fit, child trust) | |
| Social impact depth | 4 | **5** | Earlier intervention compounds |
| Operational complexity | 4 (marketplace, payouts) | 5 (children, AI, content) | Higher = harder |
| Technical risk | Low | Medium (realtime, AI) | |

## 10. Complementary features and integration plan

The two products cover **different life stages of the same people**. IQSkool serves the learner from 5 to 18 (and their parents and teachers); Bipnov serves the same person from 18 into work, and many IQSkool parents and teachers are Bipnov's customers today.

```mermaid
flowchart LR
    A["IQSkool<br>age 5–12<br>StudyMate · MindGames"] --> B["IQSkool<br>age 13–18<br>ExamPrep · TechKids · Olympiad"]
    B -->|"turns 18: portfolio,<br>certificates, Olympiad record"| C["Bipnov<br>interns & juniors<br>courses · Prokathon · simulations"]
    C --> D["Bipnov<br>professionals & executives<br>accelerators · advisory"]
    D -->|"parents buy IQSkool<br>for their children"| A
    E["Educators<br>IQSkool EdNet"] <-->|"mentors, instructors,<br>testers, tutors"| F["Bipnov talent<br>marketplace"]
    G["Employers & sponsors"] -->|"sponsor Olympiads,<br>scholarships"| B
    G -->|"hire, outsource,<br>sponsor quests"| C
```

### 10.1 Complementary features

| # | IQSkool feature | Bipnov feature | How they complement each other | Value |
|---|---|---|---|---|
| 1 | Learner account at 18 (graduation) | `talent_stud` account | One-click move at 18: profile, TechKids portfolio and certificates carry over; Bipnov welcome offer | Lifetime customer; Bipnov gets pre-qualified juniors |
| 2 | **Olympiad** (5–18) | **Prokathon** (adults) | Shared challenge engine ideas (rubrics, ledgers, leaderboards); an "Olympiad Seniors" bridge track (16–18) with Prokathon Entry quests | Continuity of competition; joint sponsors |
| 3 | TechKids projects and portfolio | Shareable portfolios, Playground labs, career ladder | Teen portfolio imports into Bipnov; Playground labs reused for advanced TechKids (sandboxed) | Less build; stronger portfolios |
| 4 | **EdNet** appraisal and courses | Mentors, instructors, CPD towards professional bodies | Top-appraised educators become Bipnov mentors/instructors; EdNet CPD hours recognised in Bipnov's professional-body portals (e.g. teacher councils) | More supply for Bipnov; income for teachers |
| 5 | **Tutor marketplace** (tiers, bookings, royalties) | Wallets, escrow, payouts, freelance/agency | IQSkool adopts Bipnov's double-entry wallet, escrow and payout tooling instead of building its own (step 4.x) | Saves ~2–3 engineer-months; one payouts process |
| 6 | Resource Hub (own + affiliate) | **Dev Mart** (software, ed-tools, vendors) | Dev Mart vendors list ed-tools in the Resource Hub (adults only), revenue share on both sides | More catalogue, shared vendors |
| 7 | School and club accounts | Organisation accounts, team seats, BI and automation | Schools buy Bipnov staff upskilling (management, finance) and BI dashboards; Bipnov organisations sponsor IQSkool seats for employees' children (employee benefit) | B2B cross-sell both ways |
| 8 | EdNet "Effective management" and school-leadership courses | Management engine, executive tracks, accelerators | School owners graduate from EdNet courses to Bipnov executive tracks/accelerators | Higher-value upsell |
| 9 | Self-hosted AI gateway (tutor, drafts) | None today | Bipnov can use IQSkool's AI gateway for capstone feedback and simulation debrief drafts (human-reviewed) | Shares the GPU cost (lowers IQSkool's biggest cost) |
| 10 | Ed25519-signed certificates and public verification | Certificate codes, public verification | One shared credential service; employers verify school and professional credentials in one place | Trust; less duplicate code |
| 11 | Parent reports and WhatsApp messaging | Telegram/WhatsApp bots, notification queue | One messaging gateway, one WhatsApp Business number per brand | Lower messaging cost |
| 12 | Sponsors (Olympiad prizes, funded seats) | Employers, TechHR, ads clients | Employers sponsor Olympiads and scholarships, and later hire top alumni through TechHR | New sponsor revenue; employer brand |
| 13 | ExamPrep and career awareness (15–18) | Career intelligence, Job Simulation Lab | Teen "career taster" simulations from Bipnov inside IQSkool (age-appropriate) | Better subject and university choices |
| 14 | TaaS needs (content QA, app testing) | **Test as a Service**, tester role | Bipnov TaaS tests IQSkool releases, items and accessibility; IQSkool is Bipnov's anchor TaaS client | Revenue for Bipnov testers; quality for IQSkool |

### 10.2 What should be shared, and what must stay separate

| Share (one implementation, two brands) | Keep separate (and why) |
|---|---|
| Payments + ledger library (Paystack initialise/verify/webhook, double-entry entries, receipts) | **Child data and identity**: IQSkool's consent, child login and safeguarding rules; no adult marketplace features near children |
| Identity building blocks (password rules, TOTP, social sign-in with ID-token checks, rate limits) | Brand, UX and age-band design |
| Certificates / verifiable credentials service | Content and curricula |
| Notifications (email/WhatsApp queue, templates) | Pricing and plans (different markets: children vs professionals) |
| Admin, audit log, feature switches, docs viewer, Quick data tooling | Databases: two databases (or schemas); data shared only through the API with consent |
| DevOps: CI templates, backups, monitoring, deploy scripts | AI gateway runs in IQSkool's network; Bipnov calls it through a narrow API |

**Duplications to avoid:**
- Do not build two wallet/escrow systems. IQSkool should adopt Bipnov's.
- Do not build two certificate formats. Bipnov should adopt IQSkool's signed credentials.
- Do not build two WhatsApp integrations.
- Do not run two separate Paystack integration codebases.

## 11. Combined scenario: two products, shared platform

Assumptions:
- **Shared services:** sharing the libraries in §10.2 plus one DevOps/SRE and one support desk saves **12% of combined development and operating cost**. Half of that saving lands in Y2 and all of it in Y3.
- **Cross-selling:** cross-selling (§10.1 rows 1, 4, 7, 8, 12, 14) adds **5% revenue** to each product from Y2.

| ₦m | Y1 | Y2 | Y3 | 3 years |
|---|---|---|---|---|
| Combined revenue | 163.2 | 601.0 | 1,288.0 | 2,052.2 |
| Cross-sell uplift | — | 30.1 | 64.4 | 94.5 |
| Combined dev + ops | 476.7 | 687.9 | 830.5 | 1,995.1 |
| Shared-service saving | — | 41.3 | 99.7 | 141.0 |
| **Combined contribution** | **−313.5** | **−15.6** | **+621.6** | **+292.5** |

**What this means:**
- **Bipnov's profit funds IQSkool's growth:** run as one group, Bipnov's cash generation funds IQSkool's build and launch.
- **Break-even and peak funding:** the group reaches monthly operating break-even during Year 2 (it is close to zero for the year), against ≈ month 30 for IQSkool alone. The peak funding need is about ₦330m at the end of Year 2, or about ₦315m (reached in Year 1) with the lean-AI plan. Both are lower than IQSkool's ₦438m alone.

## 12. Recommendations

1. **Run the two as one group with two brands.** Shared platform services, separate products and data, and Bipnov's cash flow funding IQSkool's launch.
2. **Adopt the lean-AI plan for IQSkool.** Start phase 2 with one small GPU, grow by measured demand, and share it with Bipnov (row 9). This cuts ₦134m over three years and lifts IQSkool's Year-3 gross margin from ≈ 65% to ≈ 77%.
3. **Prioritise schools for IQSkool.** One school brings hundreds of seats and then their families; it is the fastest route to the ₦14m MRR base case.
4. **Build the integrations in order of value:**
   1. shared payments/ledger + IQSkool adopting Bipnov's wallet/escrow for tutor payouts
   2. the 18+ graduation hand-over
   3. EdNet educators as Bipnov mentors
   4. sponsors and employers across both
   5. shared credentials
5. **Measure impact from day one** (KPIs in §9.2). These figures support sponsorships, school sales and impact funding (education NGOs, development partners).
6. **Replace the Bipnov assumptions** in §13 with its actual prices and the last 6 months of volumes, then re-run this model.

## 13. Assumptions register and open decisions

| # | Assumption | Value used | Source / status |
|---|---|---|---|
| A1 | Exchange rate | ₦1,550 = $1 | Planning rate; update quarterly |
| A2 | Salary growth | 10% a year | Planning |
| A3 | IQSkool subscription MRR path | 0.5 → 8 (month 7 after GA) → 14 (month 12) → 20 (end Y2) → 40 (end Y3) | [business-plan.md](./business-plan.md) base case, extended |
| A4 | IQSkool GPU plan | $600/m from month 10; $4,800/m Y2; $6,000/m Y3 (lean: $1,200 / $2,400) | [cost-and-capacity.md](./cost-and-capacity.md); decision D-05 |
| A5 | Bipnov membership prices | Entry ≈ ₦5k, Advance ≈ ₦10–12k, Pro ≈ ₦25k per month | **Assumed**: the Bipnov design document has no prices |
| A6 | Bipnov course / track / accelerator averages | ₦45k / ₦350k / ₦600k | **Assumed** |
| A7 | Bipnov outsourcing take rate | ≈ 25–27% of engagement value | From its fee rules (10% service + 2% protection + onboarding + 15% team lead) |
| A8 | Blended payment fees | 1.8% | Paystack local 1.5% + ₦100 (capped ₦2,000); international 3.9% + ₦100 |
| A9 | Bipnov trades from Year-1 month 1 | 12 trading months in Y1 | **Assumed**: confirm launch date |
| A10 | Go-to-market | Excluded | Add from the finance model (BZ31–BZ34) |
| A11 | Shared-service saving and cross-sell | 12% of dev + ops (half in Y2); +5% revenue from Y2 | Planning; validate after the first integrations |

**Open decisions:**
- **D-05:** GPU budget and lean-AI start.
- **D-16:** EdNet course prices.
- **D-17:** tutoring fee and royalty percentages.
- **D-19 (new):** group structure (one company with two brands, or two companies with a services agreement).
- **D-20 (new):** data-sharing basis between the products (consent at age 18 for the graduation hand-over).
