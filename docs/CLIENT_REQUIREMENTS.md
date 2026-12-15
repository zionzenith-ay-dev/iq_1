# IQSkool — Client Request and Requirements Document

> Owner: Lead Product Developer · Last reviewed: 2026-11-19 · Status: Current
> Purpose: the client's requirements, acceptance criteria and open decisions (D-xx) — what IQSkool must do and how we know it does. Related: [product-brief.md](./product-brief.md) · [a0_dev.md](./a0_dev.md) · [functionality-summary.md](./functionality-summary.md)

> **Document type:** Client Request / Business and Product Requirements Document (BRD + PRD)
> **Prepared by:** Core Business Consultant and Lead Product Developer, on behalf of the IQSkool client
> **Audience:** IQSkool founders and board, investors, engineering, design, curriculum, operations and partner schools
> **Companion documents:** [ARCHITECTURE.md](./ARCHITECTURE.md) · [DATABASE.md](./DATABASE.md) · [API.md](./API.md) · [OPERATIONS.md](./OPERATIONS.md) · [PROMPT_LOG.md](./PROMPT_LOG.md) · [a0_dev.md](./a0_dev.md)
> **Version:** 1.0 · **Date:** 2026-11-17 · **Status:** Draft for client sign-off

---

## Contents

1. [Document control and sign-off](#1-document-control-and-sign-off)
2. [Executive summary](#2-executive-summary)
3. [The client's request](#3-the-clients-request)
4. [Business context and problem](#4-business-context-and-problem)
5. [Vision, objectives and success metrics](#5-vision-objectives-and-success-metrics)
6. [Customers, users and personas](#6-customers-users-and-personas)
7. [Scope](#7-scope)
8. [Functional requirements](#8-functional-requirements)
9. [Non-functional requirements](#9-non-functional-requirements)
10. [Compliance, safety and legal requirements](#10-compliance-safety-and-legal-requirements)
11. [Commercial model and pricing requirements](#11-commercial-model-and-pricing-requirements)
12. [Go-to-market requirements](#12-go-to-market-requirements)
13. [Operations requirements (summary)](#13-operations-requirements-summary)
14. [Delivery plan, milestones and acceptance](#14-delivery-plan-milestones-and-acceptance)
15. [Team, effort and budget structure](#15-team-effort-and-budget-structure)
16. [Governance and RACI](#16-governance-and-raci)
17. [Assumptions, constraints and dependencies](#17-assumptions-constraints-and-dependencies)
18. [Risk register](#18-risk-register)
19. [Open decisions required from the client](#19-open-decisions-required-from-the-client)
20. [Glossary](#20-glossary)

---

## 1. Document control and sign-off

| Version | Date | Author | Change |
|---|---|---|---|
| 0.1 | 2026-11-17 | Consultant / Lead Product Developer | Review of current site (`index_ok2.php`, `nav.php`) and architecture drafts |
| 1.0 | 2026-11-17 | Consultant / Lead Product Developer | Full requirements, ops stages and pipeline guide for sign-off |
| 1.1 | 2026-11-17 | Consultant / Lead Product Developer | Product renamed IQBoom → **IQSkool**; **EdNet** added as the sixth core module |
| 1.2 | 2026-11-18 | Consultant / Lead Product Developer | Client decisions: **PHP 8.3 + MariaDB, server-rendered, no framework**; self-hosted AI only; names IQSkool / Olympiad / EdNet; ages 5–18; new price book (individual and bulk plans); dev timeline in [a0_dev.md](./a0_dev.md) |
| 1.3 | 2026-11-18 | Consultant / Lead Product Developer | Resource Hub added (FR-RS); TechKids now 23 courses; public website, database foundation and local setup built |

| Role | Name | Sign-off |
|---|---|---|
| Client sponsor (Founder / CEO) | _to be completed_ | ☐ |
| Head of Product / Lead Product Developer | _to be completed_ | ☐ |
| Head of Curriculum | _to be completed_ | ☐ |
| Head of Engineering / CTO | _to be completed_ | ☐ |
| Data Protection Officer | _to be completed_ | ☐ |
| Head of Operations | _to be completed_ | ☐ |

**How to read requirement IDs:** `BR-` business requirement, `FR-<MODULE>-` functional, `NFR-` non-functional, `CR-` compliance, `OR-` operations. Priority uses **MoSCoW**: **M**ust, **S**hould, **C**ould, **W**on't (this release).

---

## 2. Executive summary

IQSkool wants to build **IQSkool**, a subscription learning platform (SaaS) for **students aged 5–18 in Nigeria, the rest of Africa and the African diaspora**, and for the **educators** who teach them. It has six core modules plus the Resource Hub:

| Module | One-line promise |
|---|---|
| **StudyMate** | "Top your class": personalised, curriculum-aligned mastery of school subjects |
| **TechKids** | "Build tech skills for global visibility": project-based coding and digital skills with a portfolio |
| **ExamPrep** | "Walk into the exam hall ready": CBT simulation and mocks for Common Entrance, BECE, WAEC, NECO, JAMB, GCSE, SAT |
| **Olympiad** | "Compete and get recognised": daily-to-national challenges with ratings and certificates |
| **MindGames** | "Play to think": Chess, a word-tile game, Q-Code Quest, Q-Maths Quest and Q-Lang |
| **EdNet** | "Grow every educator": educator appraisal, short courses, certification, resources, Ed-Connect, and growth and productivity tools for teachers, tutors and schools |
| **Resource Hub** | "Trusted books, software and ed-tools": IQSkool's own eBooks, eWorkbooks and tools, plus partner (affiliate) books, software, ed-tools and kits that pass a safety and privacy review |

The product is sold to **parents (B2C)**, **individual educators (EdNet plans)** and **schools, clubs and tutors (B2B)**. It has to work on **low-cost Android phones, patchy and expensive data, and local payment methods**, while also meeting **UK, EU and US child-privacy rules** for the diaspora.

All AI features must run on **self-hosted models**. No child's data may go to a third-party AI service.

**Recommendation:** build in four phases over about 12 months. Launch StudyMate + TechKids first (as promised on the current website), then ExamPrep, Chess and EdNet v1 (resources, productivity tools, short courses), then Olympiad, the rest of MindGames and EdNet v2 (appraisal, Ed-Connect). Each phase is gated by measurable learning and business outcomes (§5).

---

## 3. The client's request

### 3.1 Request as received

> "Write the full SaaS architecture for this SaaS where Techkids, Studymate, Examprep, Olympiad, Mindgames (Chess and Scrabble and Q-Code Quest, Q-Maths Quest and Q-Lang) are the core modules for SmartKids. Ensure you add the frontend and backend architecture for this complete innovative SaaS for Nigerian, African and Diaspora students from age 5 to 18."
>
> "Ensure the architecture only accommodates self-hosted AI, not AI API, and also add the ideal DB and SaaS API architecture."
>
> "Write the ideal client request doc for this SaaS … add the ops and SaaS full ops stages and complete pipeline guide."
>
> "Correct the SaaS name from IQBoom to IQSkool in all references … along with TechKids, StudyMate, ExamPrep, MindGames and Olympiad, also add EdNet (educator appraisal, short courses, certification, resource, Ed-Connect, growth and productivity platform)."

The full history is in [PROMPT_LOG.md](./PROMPT_LOG.md).

### 3.2 Request interpreted as business requirements

| ID | Business requirement | Priority |
|---|---|---|
| BR-01 | One platform covering all six core modules: one learner account for the five learner modules, and one educator account for EdNet | M |
| BR-02 | Serve learners aged **5–18**, with experiences suited to each age group | M |
| BR-03 | Support Nigerian curricula and exams first; Ghana, Kenya, UK and US curricula as content packs | M (NG) / S (others) |
| BR-04 | Sell to parents (B2C) and schools, clubs and tutors (B2B), in local currencies | M |
| BR-05 | Work well on low-end Android phones and poor connectivity, including offline use | M |
| BR-06 | Use **self-hosted AI only**; no third-party AI APIs | M |
| BR-07 | Be safe and legally compliant for children in every market served | M |
| BR-08 | Give parents and teachers clear visibility of progress | M |
| BR-09 | Build in competition and recognition (Olympiad, ratings, certificates) | S |
| BR-10 | Use a scalable, secure architecture that can grow to roughly 1 million learners without a rewrite | M |
| BR-11 | Replace the current static PHP site and fix its inconsistencies | M |
| BR-12 | Have defined operating processes (ops stages, pipelines, support, safety) before public launch | M |
| BR-13 | Give educators a platform (EdNet) for appraisal, CPD short courses, certification, resources, professional connection, and growth and productivity | M |
| BR-14 | Use the brand **IQSkool** consistently across product, domains, documents and marketing | M |
| BR-15 | Offer a Resource Hub of eBooks, software and ed-tools — IQSkool's own and affiliate partner items — safely for children | S |

### 3.3 Findings from the current website that shape this request

| Finding | Requirement it creates |
|---|---|
| Plan prices (₦4,500 / ₦9,500 / ₦18,000 per month) conflict with course tier prices ($50–$200) | FR-BILL-01: one price book. Client decision (2026-11-18): Pro ₦4,500, Elite ₦6,500, Genius ₦9,000; TechKids course tiers included in the matching plan; bulk Family, Family Plus, Teacher Pro and School plans (§11) |
| FAQ says ages 8–18 | BR-02: add a 5–7 experience ("Little Explorers") |
| Stats (5,000 students, 12 countries, 97% success rate) are hard-coded | CR-09: public claims must come from real data or be removed |
| Signup, login, exam and game pages are linked but missing | Phase 0 delivers working identity, checkout and app shells |
| Roadmap promises EdNet, eBook Hub and a Multi-Student Hub | EdNet is now a core module (phases 2–4); eBook Hub and Multi-Student Hub stay later-phase items (§7) |
| The site shows the old brand "IQBoom" | BR-14: renamed to IQSkool; logo images still need replacing (§19, D-12) |

---

## 4. Business context and problem

### 4.1 Problem statements

1. **Parents can't see whether their child is really learning.** Progress is visible only at termly report cards, which come too late to act on.
2. **Exam preparation is fragmented.** It's mostly printed past questions, and it rarely includes practice in the computer-based format that JAMB uses.
3. **Tech skills are taught theoretically, if at all.** Children rarely build real projects they can show.
4. **Most quality ed-tech isn't designed for African realities:** curricula, accents and names, data costs, low-end devices and local payments.
5. **Diaspora families want a link to home.** That means Nigerian languages and culture, plus support for UK and US school outcomes.
6. **Competition and recognition are reserved for a few.** Olympiad pathways are hard to access outside elite schools.
7. **Educators lack support to grow.** Appraisal is often informal paperwork, affordable CPD is scarce, quality teaching resources are scattered, and teachers spend hours on planning and report writing.

### 4.2 Value proposition by customer

| Customer | Value delivered |
|---|---|
| **Parent** | One affordable subscription for school mastery, tech skills, exam prep and healthy play, with weekly WhatsApp reports |
| **Learner** | A fun, clear next step every day; real projects, ratings and certificates to be proud of |
| **School** | Ready-made, curriculum-aligned practice, CBT mocks, coding curriculum, class analytics and Olympiad teams, without building anything |
| **Tutor / club** | Tools to assign, track and certify learners, and reach new families (EdNet Ed-Connect) |
| **Educator** (teacher, tutor, mentor) | Recognised CPD and certificates, ready resources, AI tools that save hours every week, a professional network and job opportunities (EdNet) |
| **School leader** | Structured, fair staff appraisal and targeted staff CPD in one place (EdNet) |

### 4.3 Competitive positioning (qualitative)

IQSkool differentiates on **breadth in one account** (academics + tech + exams + competition + games), **African curriculum depth**, **low-bandwidth design**, **heritage languages (Q-Lang)** and **child-safe, self-hosted AI**. The consultant recommends a structured competitor teardown during Discovery (OPERATIONS.md, Stage 1) covering local exam-prep apps, global coding platforms and global chess and maths platforms.

---

## 5. Vision, objectives and success metrics

### 5.1 Vision

> Every African child, at home or abroad, has a personal path to academic mastery, real tech skill and confident competition, in one safe app that works on any phone.

### 5.2 Objectives and KPIs (12 months after public launch)

Targets are proposed by the consultant and must be confirmed by the client (§19).

| Objective | KPI | Proposed target |
|---|---|---|
| Learning impact | Learners who gain ≥1 mastery level per month in an active subject | ≥ 60% of active learners |
| Learning impact | Average predicted-score improvement after 8 weeks of ExamPrep | +15% on mock scores |
| Engagement | Weekly active learners / monthly active learners | ≥ 45% |
| Engagement | Median active days per week (paid learners) | ≥ 4 |
| Growth | Registered learners | Set by client (planning assumption: 50,000) |
| Revenue | Free → paid conversion within 30 days | ≥ 5% |
| Revenue | Monthly churn of paid household subscriptions | ≤ 6% |
| B2B | Schools on paid seat licences | Set by client (planning assumption: 100) |
| Parent value | Parents who open the weekly report | ≥ 50% |
| Quality | App crash-free sessions | ≥ 99.5% |
| Safety | Safeguarding reports triaged within SLA | 100% |
| AI | AI tutor answers rated helpful by learners or teachers | ≥ 80% |
| EdNet | Monthly active educators | Set by client (planning assumption: 5,000) |
| EdNet | CPD courses completed / certificates issued per quarter | ≥ 2,000 / ≥ 500 |
| EdNet | Schools running a full appraisal cycle in EdNet | ≥ 30 in year 1 |
| EdNet | Teacher hours saved per active educator per week (measured + self-reported) | ≥ 2 hours |
| AI cost | GPU cost per AI-active learner per month | Within the budget set in §15 |

### 5.3 Phase exit gates

| Gate | Evidence required to move on |
|---|---|
| Phase 0 → 1 | Working signup, consent, checkout and app shell in staging; security review passed |
| Phase 1 → 2 | Beta with ≥ 500 learners and ≥ 5 pilot schools; D30 retention ≥ 25%; no Sev-1 safety incident |
| Phase 2 → 3 | ExamPrep mock score improvement measurable; AI tutor passes the eval gate; payment success ≥ 95% |
| Phase 3 → 4 | Olympiad season 1 completed with integrity review; unit economics positive on Pro tier |

---

## 6. Customers, users and personas

| Persona | Snapshot | Key needs | Primary channel |
|---|---|---|---|
| **Mrs Adebayo, Lagos parent** | Two children (7 and 13), Android phone, pays by bank transfer | Affordable, sees progress, trusts safety | WhatsApp, Android (PWA) |
| **Chidi, 14, JSS3, Enugu** | Shares a phone, data is expensive, loves games | Short sessions, offline mode, competition | Android (PWA) |
| **Amara, 9, London (diaspora)** | Laptop + iPad, KS2 curriculum | Fun maths, learns Igbo with grandma | Web, iPad |
| **Mr Mensah, maths teacher, Accra** | Three classes of 40 students, shared computer lab | Assign and track quickly, CBT mocks, printable reports | Web (desktop) |
| **School proprietor, Abuja** | 600-learner private school | Results, parent satisfaction, price per seat, invoices | Web, account manager |
| **Tolu, 17, SSS3** | Preparing for JAMB and WAEC | Realistic CBT practice, predicted score, targeted revision | Android (PWA) |
| **Game Master / Olympiad coordinator** | IQSkool staff | Run fair contests and tournaments | Admin console |
| **Mrs Okafor, JSS English teacher, Owerri** | 8 years' experience; wants promotion; little time | CPD that counts, certificates, lesson plans and report comments done faster | EdNet (Android + web) |
| **Vice-principal (academics), Ibadan** | Appraises 35 teachers | Fair appraisal process, observation forms, staff CPD tracking | EdNet (web) |
| **Tunde, coding tutor, Lagos** | Freelance tutor | Verified profile, safeguarding certificate, paying families | EdNet Ed-Connect |

Age bands (from ARCHITECTURE.md §6.3): **Little Explorers 5–7 · Junior Builders 8–11 · Teen Innovators 12–14 · Senior Achievers 15–18.**

---

## 7. Scope

### 7.1 In scope (by phase)

| Phase | In scope |
|---|---|
| **0 Foundation** (months 0–2) | New marketing site; identity (guardian, child PIN); households; consent; catalogue and price book; Paystack + Stripe checkout; entitlements; design system with 4 age bands; CI/CD; infrastructure |
| **1 MVP** (months 2–5) | StudyMate (Maths + English, Primary 1 – JSS 3, Nigerian curriculum); TechKids Free + Pro (Blockly, Scratch, Python in-browser, HTML/JS); Kanban projects; portfolio; gamification v1; parent weekly report; installable PWA and Android wrapper with offline packs |
| **2 Exams and games** (months 5–8) | ExamPrep (CBT simulator, mocks, gap analysis); MindGames: Chess + Q-Maths Quest; realtime server; self-hosted AI tutor (13+ beta); educator portal v1; school seat licences; Flutterwave + mobile money; **EdNet v1**: Resources, Growth & Productivity workspace, Short Courses + Certification |
| **3 Compete and expand** (months 8–12) | Olympiad; Q-Code Quest; word-tile game; Q-Lang; TechKids Elite and Genius with server code runner; Ghana, Kenya and UK curricula; **EdNet v2**: Educator Appraisal, Ed-Connect communities, mentoring, job board, verifiable credentials |
| **4 Ecosystem** (year 2) | EdNet Ed-Connect tutor marketplace and resource marketplace; CPD accreditation; eBook Hub; Multi-Student Hub; LTI/OneRoster; classroom offline hub |

### 7.2 Out of scope (this programme)

- Physical schools, printed books or hardware sales (robotics kits may be offered through a partner later).
- Live classroom video teaching at scale (EdNet one-to-one sessions only, in phase 4).
- Any use of third-party AI APIs (BR-06).
- Real-money prizes, betting-like or loot-box mechanics.
- Social networking between unrelated children (beyond moderated, age-appropriate features).
- University-level courses.

---

## 8. Functional requirements

Each requirement links to the design in ARCHITECTURE.md, DATABASE.md and API.md. Acceptance criteria are written so QA can test them.

### 8.1 Accounts, families and schools (`FR-ACC`)

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| FR-ACC-01 | A guardian can sign up with email or phone (OTP via SMS or WhatsApp) | M | Account created and verified in < 2 minutes on 3G; duplicate phone numbers are rejected |
| FR-ACC-02 | A guardian can add up to 6 child profiles with first name/nickname, birth month/year and class | M | Age band is set automatically; no surname or email is required for under-13s |
| FR-ACC-03 | Children under 13 sign in with a PIN or picture password on a guardian-trusted device | M | Five wrong PINs lock the profile for 15 minutes and notify the guardian |
| FR-ACC-04 | Quick profile switching on a shared device, with a guardian PIN to reach parent mode | M | A child can't open billing or settings without the guardian PIN |
| FR-ACC-05 | Schools can create classes, issue join codes and import rosters from CSV | M (phase 2) | 40-learner CSV imports in < 1 minute; the guardian approves the school link |
| FR-ACC-06 | Teachers and school admins use 2FA | M | Admin actions are blocked without a second factor |
| FR-ACC-07 | A guardian can export or delete a child's data | M | Export delivered as a download in ≤ 72 h; deletion completed in ≤ 30 days with confirmation |

### 8.2 StudyMate (`FR-SM`)

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| FR-SM-01 | Adaptive diagnostic places the learner per subject | M | ≤ 25 items; produces an initial mastery map |
| FR-SM-02 | Personalised roadmap aligned to class and term | M | Respects prerequisites; teacher can override and assign |
| FR-SM-03 | Lessons with short video, read-aloud text and worked examples | M | Video ≤ 5 min with a 240p option; read-aloud available for band 1 |
| FR-SM-04 | Adaptive practice with a hint ladder and step-by-step solutions | M | Next item chosen by mastery state; at least 2 pre-authored hints per item |
| FR-SM-05 | Spaced-repetition review queue | S | Due reviews appear on the home feed |
| FR-SM-06 | Interactive labs (simulations, manipulatives) | S | ≥ 20 labs at MVP for maths and basic science |
| FR-SM-07 | Self-hosted AI study buddy (13+ beta, guardian-enabled) | S (phase 2) | Passes the eval gate; never gives the final answer in practice mode |
| FR-SM-08 | Weekly growth % and mastery heatmap for learner, parent and teacher | M | Numbers match the underlying attempts data |

### 8.3 TechKids (`FR-TK`)

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| FR-TK-01 | Course catalogue with Free / Pro / Elite / Genius tiers and age limits | M | 23 courses stored as data: Scratch, Python, Web Design, App Design, Java, Graphics Design, Media Production, Computer Literacy and Office, Digital Marketing, Data Analysis, Project Management, Business Development, Mobile App Development, Game Development, IoT and Robotics, Computer Networking, Business Intelligence, Data Science, AI Engineering, Cloud Computing, Cybersecurity, System Administration, Web3 (built in step 0.6 seeds) |
| FR-TK-02 | Block coding (Blockly / Scratch) and in-browser Python and HTML/JS labs | M | Works offline once downloaded; instant feedback from visible tests |
| FR-TK-03 | Auto-graded exercises, re-run on the server for anything awarding certificates | M | Hidden tests can't be read by the client |
| FR-TK-04 | Kanban project boards with milestones | M | Drag and drop works on mobile; teacher can see all boards in a class |
| FR-TK-05 | Tutor or teacher review of submitted projects | S | Review SLA tracked; rubric-based scores |
| FR-TK-06 | Portfolio page, public only with guardian approval | M | No surname, school or location shown for minors |
| FR-TK-07 | Server code runner for advanced languages (Elite/Genius) | S (phase 3) | No network access from sandboxes; time and memory limits enforced |
| FR-TK-08 | Certification prep practice tests | C | Mapped to official exam objectives |

### 8.4 ExamPrep (`FR-EP`)

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| FR-EP-01 | Item bank tagged by exam, subject, topic, skill, year and difficulty | M | Every item records source and licence |
| FR-EP-02 | CBT simulator replicating JAMB-style navigation, timer and flagging | M | Timer is server-controlled; answers survive a dropped connection |
| FR-EP-03 | Timed full mocks and topic quizzes | M | Supports JAMB (4 subjects), WAEC/NECO objective sections, BECE, Common Entrance |
| FR-EP-04 | Score report with section breakdown and gap analysis | M | One click adds weak skills to the StudyMate roadmap |
| FR-EP-05 | Predicted score with confidence band | S | Shown only after ≥ 2 mocks |
| FR-EP-06 | Teacher-scheduled class mocks with tab-switch logging | S | Results available to the teacher within 1 minute of submission |

### 8.5 Olympiad (`FR-OL`)

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| FR-OL-01 | Daily challenge, weekly challenge and monthly contest per subject and division | M | Divisions by age band and class |
| FR-OL-02 | Live contests with server timing and live / frozen leaderboards | M | Handles 10,000 concurrent contestants in load tests |
| FR-OL-03 | Ratings per subject; regional leaderboards (state, country, Africa, diaspora) | S | Glicko-2; leaderboards show display names only |
| FR-OL-04 | Integrity signals flagged for human review, never auto-banned | M | Every disqualification has a reviewer and recorded reason |
| FR-OL-05 | Verifiable certificates with QR code | M | Public verification page shows name initials, contest and result only |
| FR-OL-06 | School teams and house points | C | School admin manages teams |

### 8.6 MindGames (`FR-MG`)

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| FR-MG-01 | **Chess:** vs AI (levels), casual and rated play, daily puzzles, lessons, tournaments | M (phase 2) | Server validates every move; engine analysis only after games |
| FR-MG-02 | **Word-tile game** (original branding unless licensed): vs AI, async and timed play | S (phase 3) | Tile bag and opponent racks never sent to the client; offensive words filtered |
| FR-MG-03 | **Q-Code Quest:** story worlds, blocks → Python/JS progression | S (phase 3) | Server replays solutions to award stars |
| FR-MG-04 | **Q-Maths Quest:** maths arcade and duels tied to StudyMate skills | M (phase 2) | Play updates the same mastery state as StudyMate |
| FR-MG-05 | **Q-Lang:** English phonics and spelling; Yoruba, Igbo, Hausa; French | S (phase 3) | Native-speaker audio for every heritage-language word at launch |
| FR-MG-06 | Safe social: preset emotes only for under-13s; in-band matchmaking | M | No free-text channel exists for bands 1–2 |
| FR-MG-07 | Ratings, history, replays and anti-cheat review | S | Game logs stored for every rated game |

### 8.7 EdNet (`FR-EN`)

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| FR-EN-01 | **Appraisal:** schools configure frameworks and rubrics (templates aligned to national teacher standards provided) | M (phase 3) | A school can copy a template, edit indicators and publish a framework version |
| FR-EN-02 | **Appraisal:** cycles with self-review, peer review, lesson observation, manager review, moderation, sign-off and appeal | M (phase 3) | Every status change is audited; the educator sees and acknowledges the final record |
| FR-EN-03 | **Appraisal:** observation forms work offline on mobile | S | Observation captured with no data syncs when online without loss |
| FR-EN-04 | **Appraisal:** class outcome evidence and surveys shown as context only; AI may summarise evidence but never scores | M | No automated rating field exists; AI summaries are labelled |
| FR-EN-05 | **Short courses:** self-paced and cohort CPD courses with video, reading, quizzes and practicum tasks | M (phase 2) | ≥ 6 courses at launch, including safeguarding and teaching coding |
| FR-EN-06 | **Short courses:** CPD hours logged automatically; educators can add external CPD with evidence | M | Transcript downloadable as PDF |
| FR-EN-07 | **Certification:** certification exams and verifiable digital credentials with public verification and revocation | M (phase 2–3) | Credential verifies on a public page; revoked credentials show as revoked |
| FR-EN-08 | **Resources:** curriculum-aligned library searchable by framework, class, subject, term and week | M (phase 2) | ≥ 500 resources for Primary 1 – JSS 3 Maths and English at launch |
| FR-EN-09 | **Resources:** one-click assign to a class; educator contributions go through review with a licence choice | M | Assigned resource appears in learners' module within 1 minute |
| FR-EN-10 | **Ed-Connect:** verified educator profiles, moderated communities, mentoring, events and job board (adults only) | S (phase 3) | Learner accounts can't access any Ed-Connect space |
| FR-EN-11 | **Ed-Connect:** tutor marketplace with verification, safeguarding certificate, booking, video sessions, reviews, payouts | S (phase 4) | Tutors can't be listed without a valid safeguarding credential and cleared check |
| FR-EN-12 | **Growth & productivity:** planner, AI lesson-plan / worksheet drafts, report-comment drafts, marking assistance | M (phase 2) | Every AI draft is editable and marked AI-assisted; teacher approval required before anything reaches learners or parents |
| FR-EN-13 | **Growth dashboard:** CPD hours, credentials, development goals, class outcome trends, time saved | S | Matches underlying records |
| FR-EN-14 | Educator data ownership: CPD records and credentials stay with the educator when they leave a school; appraisal records stay with the school | M | Leaving a school removes school-owned data access but keeps personal records |
| FR-EN-15 | **eTutor — registration links:** any teacher or tutor makes links to share with their own students. A link opens `/etutor/join`; families and students sign up or sign in, choose the learner and join the educator. A link can suggest a plan or point to one of the educator's classes. Links can be switched off, limited by number of joins and by days. The first link an account comes through is its referral: plans that account buys within a year earn the educator a share (D-22) | M (phase 2) | Built: a family that signs up through a link is credited to the educator; joining needs the child's guardian (or the student themself, 13+); under-13s join only through a parent's account; the educator sees joined learners' progress until the family or educator ends it |
| FR-EN-16 | **eTutor — direct eTutoring:** educators sell their own live classes. Each class has a monthly price for a fixed number of lessons a month, a lesson length, a class size and a meeting room. Families prepay 1, 3 or 6 months; a 13–17-year-old can ask for a place and the parent pays | M (phase 2) | Built: paying makes the place active for the term; the platform keeps its fee (D-22) and the educator's share is owed month by month |
| FR-EN-17 | **eTutor — live classroom per month:** for each class and month, the educator sees lessons promised, scheduled and delivered. They schedule up to what the class promises (cancelling frees the slot), start a lesson so learners can join the room from IQSkool, mark attendance, and complete it with notes and homework. Families see each month's lessons, homework and a Join button while a lesson is live. Each month's payout covers only the lessons delivered; the rest is owed back to the family | M (phase 2) | Built: a class can never have more lessons in a month than it promises; joins are recorded; the monthly payout run (`scripts/etutor-payouts.php`, cron on the 1st, or Finance → Payouts) is safe to re-run; shortfalls are listed for finance as refunds due |

### 8.8 Resource Hub (`FR-RS`)

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| FR-RS-01 | Public catalogue by category (eBooks, eWorkbooks, software, ed-tools, kits) with item pages | M (phase 0) | Built: `/resource-hub`, `/resource-hub/item` |
| FR-RS-02 | Own items included in a plan tier or sold one-off from the price book | M (phase 2) | Price shown from the database; purchase grants a library item |
| FR-RS-03 | Learner library with EPUB/PDF reader (read-aloud, offline, progress) and software licence keys | M (phase 2) | Book readable offline; progress saved and synced |
| FR-RS-04 | Guardians approve or buy items per child; schools license items for classes | M (phase 2) | A child sees only items granted to them |
| FR-RS-05 | Affiliate items show a disclosure and the partner link to signed-in adults only | M | No affiliate link in any learner response or page (tested) |
| FR-RS-06 | Affiliate clicks tracked by token (no child data); conversions imported or posted back; monthly reconciliation | S (phase 2) | Conversions match click tokens; differences reported |
| FR-RS-07 | Safety and privacy review before any item is published | M | Items can't be published without a recorded review |

### 8.9 Platform-wide (`FR-PLT`, `FR-BILL`, `FR-NOT`, `FR-GAM`)

| ID | Requirement | Priority | Acceptance criteria |
|---|---|---|---|
| FR-BILL-01 | One regional price book (NGN, GHS, KES, GBP, USD, EUR); plans separate from course add-ons | M | No mismatched currencies anywhere in the product |
| FR-BILL-02 | Monthly, 3-, 6- (−10%) and 12-month (−20%) tenures; per-term option | M | Discounts computed by the server |
| FR-BILL-03 | Cards, bank transfer, USSD, mobile money (Paystack/Flutterwave); Stripe for diaspora | M | Payment success rate ≥ 95% in NG |
| FR-BILL-04 | Family (2 children), Family Plus (3–5 children), Teacher Pro and School (per learner per year) plans with invoices / POs | M (phase 2) | Family plans enforce child limits; school seats can be reassigned |
| FR-BILL-05 | Upgrade, downgrade and cancel from settings | M | Cancel in ≤ 3 taps; no dark patterns |
| FR-NOT-01 | Weekly parent report via WhatsApp, email and in-app | M | Opt-in; respects quiet hours |
| FR-GAM-01 | XP, levels, streaks, badges, leagues across all modules | M | Coins can't be bought with real money |
| FR-PLT-01 | Offline content packs and sync | M | A full week of roadmap content usable without data |
| FR-PLT-02 | Languages: UI in English at launch; Pidgin, Yoruba, Igbo, Hausa and French phased | M (EN) / S | All UI text externalised from day one |
| FR-PLT-03 | Admin, authoring studio and game master console | M | Content goes live only after review |
| FR-PLT-04 | Help centre and in-app support chat for adults | M | First response SLA ≤ 8 business hours |

---

## 9. Non-functional requirements

| ID | Category | Requirement |
|---|---|---|
| NFR-01 | Performance | Marketing LCP < 2.5 s on 4G; learner app interactive < 4 s on 3G on a 2 GB RAM Android phone |
| NFR-02 | Performance | Server p95 latency < 300 ms for learner home; CBT answer save p95 < 250 ms |
| NFR-03 | Availability | 99.9% monthly for core API; 99.95% during scheduled exam-season windows |
| NFR-04 | Scalability | Architecture supports 1M registered learners and 50k concurrent users without redesign |
| NFR-05 | Data efficiency | Lite mode page weight < 300 KB; installable PWA; Android TWA wrapper < 5 MB |
| NFR-06 | Offline | Practice, lessons and quests usable offline; progress syncs automatically |
| NFR-07 | Security | OWASP ASVS L2 baseline (L3 for identity, payments, consent); annual pen test |
| NFR-08 | Privacy | Data minimisation; pseudonymous IDs in analytics and AI |
| NFR-09 | Accessibility | WCAG 2.2 AA; read-aloud; dyslexia-friendly font option |
| NFR-10 | AI | Self-hosted only; no internet egress from GPU nodes; time-to-first-token < 1.5 s p95 |
| NFR-11 | Recoverability | RPO ≤ 15 min, RTO ≤ 4 h; quarterly restore drill |
| NFR-12 | Observability | 100% of requests traced; dashboards by country, network and device class |
| NFR-13 | Maintainability | **PHP 8.3 + MariaDB, server-rendered pages, no framework**; `declare(strict_types=1)`; PHPStan level 8; SQL only in `includes/`; module boundaries checked in CI; ≥ 70% unit test coverage on business logic |
| NFR-14 | Portability | Infrastructure as code; can be redeployed to another region, a Nigerian data centre, or a VPS/cPanel host for small deployments |
| NFR-15 | Localisation | All dates, currencies and numbers localised; content tagged by language |

---

## 10. Compliance, safety and legal requirements

| ID | Requirement | Owner |
|---|---|---|
| CR-01 | Comply with the **Nigeria Data Protection Act 2023**: appoint a DPO, complete a DPIA, register with the NDPC if thresholds are met, and keep a breach notification process (72 h) | DPO |
| CR-02 | Comply with **UK GDPR + Age Appropriate Design Code**, **EU GDPR** and **COPPA** for diaspora users | DPO / Legal |
| CR-03 | Comply with Ghana, Kenya and South Africa data protection laws before launching there | DPO |
| CR-04 | Verifiable parental consent before any child account is active | Product |
| CR-05 | No advertising and no third-party trackers in learner surfaces | Product / Eng |
| CR-06 | Safeguarding policy, Designated Safeguarding Lead, incident workflow with SLAs | Head of Ops |
| CR-07 | Background checks for all staff and tutors with access to children or child data | HR / Ops |
| CR-08 | Licensed content only: past exam questions, word lists, fonts, images, music | Head of Curriculum |
| CR-09 | Substantiated marketing claims (FCCPC, ASA, FTC); real statistics only | Marketing |
| CR-10 | Trademark clearance for module names; no use of "Scrabble" without a licence | Legal |
| CR-11 | Licence register for every self-hosted AI model; commercially licensed weights only | ML lead / Legal |
| CR-12 | Tax compliance (Nigeria VAT 7.5%, UK VAT, others) and compliant invoices | Finance |
| CR-13 | App store policies for children's apps (Google Play Families, Apple Kids category if used) | Product |
| CR-14 | Accessible, child-friendly privacy notices per age band | DPO / Design |
| CR-15 | EdNet appraisal data handled as **employee personal data** (NDPA / GDPR): lawful basis, access limited to appraisee and authorised leaders, school data-processing agreement | DPO |
| CR-16 | CPD accreditation claims (e.g. TRCN points) made only once accreditation is granted | Legal / Educator Programmes |

---

## 11. Commercial model and pricing requirements

### 11.1 Products

| Product | Who buys | Billing |
|---|---|---|
| Free plan | Parents / learners | — (StudyMate 1 subject, TechKids starter track, community challenges, limited hints) |
| **Pro** | Parents / learners | Per learner: monthly / term / 6 / 12 months |
| **Elite** | Parents / learners | Per learner: monthly / term / 6 / 12 months |
| **Genius** (founding-member price lock) | Parents / learners | Per learner: monthly / 12 months |
| **Family** (2 children) | Parents | Monthly / 6 / 12 months |
| **Family Plus** (3–5 children) | Parents | Monthly / 6 / 12 months |
| **Teacher Pro** (EdNet) | Individual educators | Monthly / 6 / 12 months |
| **School** | Schools | Per learner per year, invoiced (billable per term); includes EdNet for the school's teachers |
| Olympiad event entry | Parents / schools | One-off (finals only; qualifying rounds free) |
| Resource Hub own items (eBooks, workbooks, tools) | Parents, educators, schools | Included in a plan tier or one-off (D-14) |
| Resource Hub affiliate commissions | Partners | Commission per partner contract (D-15) |
| EdNet basic | Individual educators | Free (resource library preview, 1 free course, limited AI drafts) |
| CPD course / certification fees | Educators or schools | Per course / per exam |
| EdNet tutor sessions (phase 4) | Parents | Per session; tutor payout minus commission |
| Resource marketplace (phase 4) | Educators | Per resource; creator payout minus commission |

TechKids course tiers (Pro, Elite, Genius tracks) are **included** in the matching plan tier; there are no separate per-course prices in Nigeria.

### 11.2 NGN price book (client decision, 2026-11-18)

**Individual learner plans** (per learner)

| Plan | Monthly | 6-month total (−10%) | 12-month total (−20%) |
|---|---|---|---|
| Pro | ₦4,500 | ₦24,300 | ₦43,200 |
| Elite | ₦6,500 | ₦35,100 | ₦62,400 |
| Genius | ₦9,000 | ₦48,600 | ₦86,400 |

**Bulk plans**

| Plan | Who | Monthly | 6-month total (−10%) | 12-month total (−20%) |
|---|---|---|---|---|
| Family | Household with 2 children | ₦7,500 | ₦40,500 | ₦72,000 |
| Family Plus | Household with 3–5 children | ₦12,500 | ₦67,500 | ₦120,000 |
| Teacher Pro | Individual educator | ₦5,000 | ₦27,000 | ₦48,000 |
| School | Per learner per year | — | — | ₦3,500 per learner per year |

GHS, KES, GBP, USD and EUR prices are a client decision (§19). The consultant recommends **purchasing-power-based regional pricing**, not currency conversion.

### 11.3 Unit economics to track from day one

ARPU by region and plan · gross margin after payment fees and **GPU cost** · CAC by channel · LTV/CAC (target ≥ 3) · payback period (target ≤ 6 months) · school seat utilisation · AI cost per AI-active learner.

---

## 12. Go-to-market requirements

| Channel | Requirement |
|---|---|
| **Schools (primary B2B)** | Pilot programme with 5–10 schools in Lagos, Abuja and Port Harcourt; teacher training; termly impact reports |
| **Parents (B2C)** | WhatsApp-first marketing and referrals ("invite a parent, get a month free"); parent community ambassadors |
| **Olympiad as acquisition** | Free qualifying rounds open to all; finals drive sign-ups and school partnerships |
| **Diaspora** | Q-Lang heritage-language offer; Nigerian community organisations and churches in the UK, US and Canada |
| **Content and SEO** | Free past-question practice pages (licensed), exam calendars, study guides |
| **Partnerships** | Telcos (data bundles), banks (school-fee products), NGOs and state education boards |
| **Launch** | Closed beta → public beta → general availability, with launch checklists in OPERATIONS.md |

---

## 13. Operations requirements (summary)

The full ops stages, team responsibilities, runbooks and the complete pipeline guide are in **[OPERATIONS.md](./OPERATIONS.md)**. In summary, the client requires:

| ID | Requirement |
|---|---|
| OR-01 | A defined **SaaS lifecycle** with 11 stages (Discovery → Sunset), each with entry/exit criteria |
| OR-02 | Thirteen **operational functions**: DevOps/SRE, SecOps, DataOps, MLOps, ContentOps, RevOps, Customer Success, Support, Trust & Safety, Events Ops, School Ops, FinOps, Educator Programmes Ops (EdNet) |
| OR-03 | Documented **pipelines**: product, code CI/CD, mobile release, content, AI model, data, customer (B2C funnel), school sales, support, incident, EdNet course and certification, EdNet appraisal cycle, tutor verification |
| OR-04 | 24/7 on-call for Sev-1 incidents, with escalation and status page |
| OR-05 | **Exam-season and contest readiness** playbooks |
| OR-06 | Safeguarding operations with a named DSL and response SLAs |
| OR-07 | Monthly business review and weekly ops review with defined KPIs |

---

## 14. Delivery plan, milestones and acceptance

### 14.1 Milestones

| # | Milestone | Target month | Deliverables | Acceptance |
|---|---|---|---|---|
| M0 | Discovery complete | 1 | Validated personas, priced plans, curriculum scope, signed requirements | Client sign-off of this document |
| M1 | Foundation live in staging | 2 | Marketing site, identity, consent, checkout, design system | Demo + security review |
| M2 | Closed beta | 4 | StudyMate + TechKids MVP, installable PWA + Android wrapper, parent reports | 500 beta learners, 5 pilot schools |
| M3 | Public launch (GA) | 5 | Payments live, help centre, ops runbooks | Launch checklist 100% complete |
| M4 | ExamPrep + Chess + Q-Maths + EdNet v1 | 8 | CBT simulator, mocks, chess, educator portal, AI tutor beta; EdNet resources, workspace, first CPD courses and certificates | Phase gate 2 met |
| M5 | Olympiad season 1 + quests + EdNet v2 | 12 | Olympiad, Q-Code, word game, Q-Lang; EdNet appraisal, Ed-Connect communities, verifiable credentials | Season 1 completed with integrity review; ≥ 5 schools complete an appraisal cycle |

### 14.2 Definition of Done (every feature)

Requirements met and acceptance criteria passed · automated tests (unit, integration, E2E for critical paths) · accessibility checked · performance budget met · analytics events instrumented · safety and privacy review (for any feature touching children's data or social interaction) · docs and runbook updated · feature flag and rollback plan · product owner sign-off.

### 14.3 User acceptance testing (UAT)

UAT with real parents, learners (with consent), teachers and a school admin in each phase, run on real low-end Android devices and on 3G network profiles. Results and fixes are logged before each release gate.

---

## 15. Team, effort and budget structure

### 15.1 Core team (phases 0–2)

| Role | Count | From |
|---|---|---|
| Lead Product Developer / Product Manager | 1 | Month 0 |
| Tech lead / architect | 1 | Month 0 |
| Full-stack PHP engineers (PHP 8.3, MariaDB, vanilla JS) | 3 | Month 0 |
| Frontend / PWA engineer (design system, service worker, accessibility) | 1 | Month 1 |
| Game / realtime engineer | 1 | Month 4 |
| ML engineer (self-hosted AI) | 1 | Month 4 |
| DevOps / SRE | 1 (shared) | Month 0 |
| Product designer (child UX) | 1 | Month 0 |
| QA engineer | 1 | Month 2 |
| Curriculum lead + subject authors | 1 + 4–6 | Month 0 |
| Educator programmes lead (EdNet courses, certification, accreditation) + 2 instructional designers | 1 + 2 | Month 3 |
| Customer success / support | 1–2 | Month 3 |
| DPO + safeguarding lead (part-time) | 1 | Month 0 |

### 15.2 Effort estimate

About **12 core product and engineering roles × 12 months ≈ 130–150 person-months** for phases 0–3, plus the curriculum and content team.

### 15.3 Budget categories (to be costed by the client's finance team)

| Category | Main cost drivers |
|---|---|
| People | Team above; local and remote salary mix |
| Cloud infrastructure | Compute, managed databases, storage, CDN, egress |
| **GPU (self-hosted AI)** | 4–6 GPUs from phase 2 (ARCHITECTURE.md §11.6); reserved vs on-demand pricing |
| Content | Licensed past questions, authoring, video production, native-speaker audio |
| Third-party services | Payments (% of revenue), SMS/WhatsApp messages, email, app stores, monitoring |
| Compliance and security | DPO, DPIA, legal, pen tests, insurance |
| Go-to-market | School pilots, events, Olympiad prizes and logistics, ambassadors |
| Contingency | 15% of total |

---

## 16. Governance and RACI

**Cadence:** weekly product/engineering sync · fortnightly sprint review with client demo · monthly steering committee (scope, budget, risks) · quarterly board update.

| Activity | Client sponsor | Lead Product Developer | CTO / Tech lead | Curriculum lead | Ops lead | DPO |
|---|---|---|---|---|---|---|
| Vision and priorities | **A** | R | C | C | C | I |
| Requirements and backlog | C | **A/R** | C | C | C | C |
| Architecture and tech decisions | I | C | **A/R** | I | C | C |
| Curriculum and content | I | C | I | **A/R** | I | I |
| Pricing and packaging | **A** | R | I | I | C | I |
| Privacy and safeguarding | I | C | C | I | R | **A** |
| Release go/no-go | **A** | R | R | C | R | C |
| Incident management | I | I | **A** | I | R | C |

R = Responsible · A = Accountable · C = Consulted · I = Informed.

---

## 17. Assumptions, constraints and dependencies

**Assumptions**
- The client owns or can license curriculum-aligned content and past exam questions.
- The client can fund GPU capacity for self-hosted AI from phase 2.
- Nigeria is the launch market; other countries follow once content is ready.
- Android is the primary device; iOS and web are supported.

**Constraints**
- Technology: PHP 8.3 + MariaDB, server-rendered pages, no framework (ADR-001).
- Self-hosted AI only (BR-06).
- Child-privacy laws in every target market.
- Patchy power and connectivity for many users.
- App store rules for children's apps.

**Dependencies**
- Payment providers (Paystack, Flutterwave, Stripe) approvals and settlement accounts.
- WhatsApp Business API approval and message templates.
- Content licences (exam bodies or publishers), word lists, fonts.
- Availability of GPU capacity in the chosen region.
- School partners for pilots.

---

## 18. Risk register

| ID | Risk | Likelihood | Impact | Mitigation | Owner |
|---|---|---|---|---|---|
| R-01 | Scope creep from building six modules at once | High | High | Phased plan with exit gates; strict MoSCoW | Lead Product Developer |
| R-02 | Content not ready or not licensed | High | High | Start content production in Discovery; licence register; original items | Curriculum lead |
| R-03 | Child-safety incident | Medium | Critical | Safety-by-design; no free chat under 13; DSL; moderation; drills | DPO / Ops |
| R-04 | Self-hosted AI quality below expectations | Medium | Medium | Eval gate; pre-authored content as baseline; AI marked beta | ML engineer |
| R-05 | GPU cost higher than planned | Medium | Medium | Quotas, small-model routing, batch jobs, reserved capacity | CTO / FinOps |
| R-06 | Low conversion from free to paid | Medium | High | Value on free tier, parent reports, per-term pricing, school channel | Growth |
| R-07 | Payment failures / FX volatility | Medium | Medium | Multiple providers; local-currency price book; bank transfer and USSD | RevOps |
| R-08 | Exam-season outage | Low | High | Load tests, pre-scaling, readiness playbook | SRE |
| R-09 | Trademark or licence dispute (word game, past questions) | Medium | High | Original branding; legal review | Legal |
| R-10 | Cheating undermines Olympiad credibility | Medium | High | Server authority, integrity review, proctored finals | Events Ops |
| R-11 | Key-person dependency in a small team | Medium | Medium | Documentation, pairing, runbooks, ADRs | CTO |
| R-12 | Regulatory change (data localisation) | Low | Medium | Portable IaC; self-hosted AI; regional data option | DPO / CTO |
| R-13 | Teachers or unions distrust digital appraisal | Medium | High | Development-first framing; transparency; no automated scoring; appeals; co-design with teachers | Educator Programmes lead |
| R-14 | Certificates not recognised by employers or regulators | Medium | Medium | Pursue accreditation; partner schools commit to recognising credentials; verifiable credentials | Educator Programmes lead |

---

## 19. Open decisions required from the client

| # | Decision | Recommendation | Needed by |
|---|---|---|---|
| D-01 | Confirm the KPI targets in §5.2 | Accept as proposed, review after beta | M0 |
| D-02 | Prices for GHS, KES, GBP, USD, EUR | Purchasing-power-based regional pricing | M0 |
| D-03 | Word-tile game: licence "Scrabble" or use original brand | Original brand | M0 |
| D-04 | Primary hosting region (London + Cape Town DR, or a Nigerian data centre) | London + Cape Town now; Nigerian option for contracts that require it | M1 |
| D-05 | GPU capacity budget for phase 2 | Start with 4 GPUs reserved, scale on demand | Month 3 |
| D-06 | Content licensing route for past questions (exam bodies, publishers, or original-only) | Original items + licensed sets where affordable | M0 |
| D-07 | Launch languages beyond English | Pidgin and Yoruba first (UI), Q-Lang content for Yoruba, Igbo, Hausa | M2 |
| D-08 | Pilot schools list | 5–10 schools across 3 cities | M1 |
| D-09 | Brand naming: "IQSkool" (one name, ADR-016) and module names | Legal clearance (trademark search for IQSkool) before launch | M0 |
| D-10 | EdNet pricing | **Decided 2026-11-18:** Teacher Pro ₦5,000/month; School plan (₦3,500 per learner per year) includes EdNet for the school's teachers. Still open: CPD course and exam fees | M1 |
| D-11 | Pursue CPD accreditation (e.g. TRCN) for EdNet courses | Yes, start with the safeguarding and teaching-coding courses | Month 3 |
| D-12 | New IQSkool logo and visual identity (current logo images still show the old brand) | Commission before public launch | M1 |
| D-13 | Domain and email: **decided 2026-11-21** — the site is `iqskool.com` and every address uses it (`info@iqskool.com` for contact and support — changed from `support@` on 2026-12-15, PL-067; phone 08030660006 — `no-reply@iqskool.com` for system email; subdomains such as `api.`, `rt.`, `staging.` and `usercontent.iqskool.com`) | Create the mailboxes and set SPF, DKIM and DMARC for iqskool.com (remaining-work.md #2, #6) | M1 |
| D-14 | Resource Hub own items: which items each plan includes and one-off prices | Include level eWorkbooks in Pro+, storybooks in Elite+, sell premium titles one-off | Month 6 |
| D-15 | First Resource Hub affiliate partners (bookshops, kit sellers, software) and commission terms | Start with 3–5 partners that pass the privacy review | Month 6 |
| D-16 | EdNet course prices (booked one at a time for 3, 6 or 12 months) | ₦5,000 for 3 months for educator, school-leader and management courses; ₦3,000 for parent, children's-home and special-needs courses ([billing.md §1](./billing.md)) | M1 |
| D-17 | Live tutoring platform fee and tutor-subject royalty percentages | Fee 15% / 20% / 25% by tutor tier (Platinum / Gold / Silver); royalties as proposed in [billing.md](./billing.md) | M1 |
| D-18 | Tutor payout method and tutor KYC | Paystack Transfers with KYC before the first payout | Month 3 |
| D-19 | Group structure with Bipnov (one company with two brands, or two companies with a services agreement) | See [bipnov-vs-iqskool.md](./bipnov-vs-iqskool.md) | M1 |
| D-20 | Data-sharing basis between the products (graduation hand-over at 18) | Consent at age 18 only | M2 |
| D-21 | Do advertised consumer prices include VAT (7.5%)? Receipts currently show the VAT included in the price | Yes, VAT-inclusive (simplest for parents); confirm with the accountant | M1 |
| D-22 | eTutor terms: platform fee on direct eTutoring, educator referral share on plans, and how undelivered lessons are returned to families (refund or credit) | 15% fee; 10% of plans bought within 12 months of signing up through the link; undelivered lessons credited to the family (currently listed for finance as refunds due) | M1 |
| D-23 | TechKids in the plans, or sold separately | **Decided 2026-12-15:** TechKids is a premium add-on, not part of any plan. Each course is bought once per learner and kept, either on top of a plan or on its own with no plan. Module 1 of every course stays free. Fees are in the price book ([billing.md §1b](./billing.md)) | — |

---

## 20. Glossary

| Term | Meaning |
|---|---|
| **BKT** | Bayesian Knowledge Tracing: estimates whether a learner has mastered a skill |
| **CPD** | Continuing Professional Development for educators |
| **EdNet** | IQSkool's educator platform: appraisal, short courses, certification, resources, Ed-Connect, growth and productivity |
| **TRCN** | Teachers Registration Council of Nigeria |
| **Verifiable credential** | A digitally signed certificate anyone can check online (Open Badges 3.0 / W3C VC) |
| **CBT** | Computer-Based Test, the format used by JAMB UTME |
| **DPIA** | Data Protection Impact Assessment |
| **DSL** | Designated Safeguarding Lead |
| **Entitlement** | What a paid plan unlocks for an organisation or learner |
| **Glicko-2** | A rating system for games and contests |
| **IRT** | Item Response Theory: calibrates question difficulty |
| **Self-hosted AI** | Open-weight AI models running on IQSkool's own servers and GPUs |
| **SRS** | Spaced Repetition System |
| **Tenant** | An organisation (household, school, club, tutor org) whose data is kept separate |
