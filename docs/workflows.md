# IQSkool — Workflows and Sitemap

> Owner: Lead Product Developer · Last reviewed: 2026-11-18 · Status: Current
> Purpose: every module start to finish (Part A), every user journey (Part B) and the full sitemap (Part C). Related: [value-pathways.md](./value-pathways.md) · [page-features.md](./page-features.md) · [a0_dev.md](./a0_dev.md)

## Part A — Module workflows

### A1. Sign-up, children and consent

```mermaid
flowchart LR
  R[Guardian registers] --> V[Verify phone/email] --> C[Add child: name, birth month/year, class]
  C --> K[Verifiable consent] --> T[Trust device / set PIN] --> P[Choose plan or Free] --> L[Child signs in with PIN]
```

| Step | Who | Data | Notified |
|---|---|---|---|
| Register | Guardian | `acc_users`, `org_organizations` (household) | Verification code |
| Add child | Guardian | `prf_learner_profiles`, `prf_curriculum_profiles`, `prf_guardian_links` | — |
| Consent | Guardian | `cns_consents` | Receipt email |
| Pay | Guardian | `bil_*` | Receipt; entitlements cached |

### A2. StudyMate

Diagnostic → roadmap → lesson → practice (hints) → mastery update (`skill.mastered`) → spaced review → weekly parent report. Teacher may assign a roadmap unit (`cls_assignments`).

### A3. TechKids

Choose course (tier check) → lesson → lab (browser or server runner) → project board → submit → auto-check + reviewer → badge/certificate → portfolio (guardian approval for public).

### A4. ExamPrep

Pick exam and date → diagnostic → plan → CBT mock (server timer, autosave, resume) → report with gaps → "add to roadmap" → predicted score after ≥ 2 mocks → teacher class mocks.

### A5. MindGames

Daily puzzle → vs AI → matchmaking (band, rating, region) → room ticket → server-validated moves → `game.finished` → ratings, rewards, anti-cheat review. Quests: level → program/answers → server replay → stars.

### A6. Olympiad

Event published → registration (fee or sponsored) → qualifier (secure mode) → marking (auto + judges) → integrity review → appeals → results and ratings → finals → certificates.

### A7. EdNet

Teacher: resource library → assign to class → lesson plan (AI draft) → report comments (AI drafts, teacher approves) → CPD course → certificate. School: appraisal framework → cycle → self-review → observation → manager review → moderation → sign-off → development goals → CPD.

### A8. Billing

Checkout → provider → webhook → verify → entitlements for the term → reminders before the end date → buy again to extend, or return to Free at the end date. Detail: [billing.md](./billing.md).

### A9. Safeguarding

Report or AI flag → triage → DSL (≤ 1 h for risk of harm) → action → record → review. Detail: [safeguarding-and-child-safety.md](./safeguarding-and-child-safety.md).

## Part B — User journeys

| User | First day | First week | First month |
|---|---|---|---|
| Parent | Register, add children, consent, try Free | Child does 3 sessions; first weekly report on WhatsApp | Upgrades to Family / Family Plus; sees mastery gains |
| Learner 5–7 | PIN login, mascot intro, read-aloud lesson, stars | Short daily sessions, badges | Streaks, first certificate |
| Learner 13–18 | Diagnostic, roadmap, first mock | Daily practice, chess puzzles | Predicted score, Olympiad challenge, portfolio project |
| Teacher | Register, create class, join code | Assign resource, AI lesson plan, report comments | CPD course and certificate; Teacher Pro |
| School admin | Verify school, import roster | Teachers onboarded; first class mock | Seat licence invoice; termly report; appraisal cycle (phase 3) |
| Tutor (phase 4) | Apply, verify | Safeguarding certificate, listing | Bookings and payouts |

## Part C — Sitemap

Generated from `scaffold.py` page data (186 pages). Regenerate with `scripts/docs-workflow.php` once pages are built.

### Public, auth and checkout (54)

| URL | Purpose | Roles | Phase · step |
|---|---|---|---|
| `/` | Home: hero, six modules, value pathways, pricing preview (individual + bulk), FAQ | public | 0 · 0.6 |
| `/2fa` | Second factor | public | 0 · 0.7 |
| `/about` | Mission, team, partners | public | 0 · 0.6 |
| `/blog` | Blog list | public | 0 · 0.6 |
| `/blog/post` | Blog post (?slug=) | public | 0 · 0.6 |
| `/careers` | Open roles | public | 0 · 0.6 |
| `/changelog` | Release notes | public | 0 · 0.6 |
| `/checkout` | Checkout from the price book | guardian, teacher, school_admin | 0 · 0.9 |
| `/checkout/return` | Payment return and verification | guardian, teacher, school_admin | 0 · 0.9 |
| `/child-login` | Profile picker + PIN/picture password | public | 0 · 0.7 |
| `/children/add` | Guardian adds a child profile | public | 0 · 0.7 |
| `/class-login` | Class code + picture password | public | 0 · 0.7 |
| `/contact` | Contact and sales form | public | 0 · 0.6 |
| `/developers` | Developer portal | public | 3 · 3.5 |
| `/ednet` | EdNet landing page for educators and schools | public | 0 · 0.6 |
| `/examprep` | ExamPrep landing page | public | 0 · 0.6 |
| `/examprep/exam` | Public exam page (?slug=): format, syllabus, sample, plans | public | 0 · 0.6 |
| `/forgot-password` | Request password reset | public | 0 · 0.7 |
| `/help` | Help centre home with search | public | 0 · 0.6 |
| `/help/article` | Help article (?slug=) | public | 0 · 0.6 |
| `/how-it-works` | Journeys per audience | public | 0 · 0.6 |
| `/leaderboard` | Public leaderboards (display names only) | public | 3 · 3.1 |
| `/legal/acceptable-use` | Acceptable use policy | public | 0 · 0.6 |
| `/legal/children-privacy` | Children's privacy notice for parents | public | 0 · 0.6 |
| `/legal/cookies` | Cookie notice | public | 0 · 0.6 |
| `/legal/privacy` | Privacy notice | public | 0 · 0.6 |
| `/legal/refunds` | Refund policy | public | 0 · 0.6 |
| `/legal/terms` | Terms of service | public | 0 · 0.6 |
| `/login` | Sign in (password or email code) | public | 0 · 0.7 |
| `/mindgames` | MindGames landing page | public | 0 · 0.6 |
| `/notifications` | In-app notifications | learner | 1 · 1.4 |
| `/olympiad` | Olympiad landing page | public | 0 · 0.6 |
| `/olympiad/event` | Public Olympiad event (?slug=) | public | 3 · 3.1 |
| `/parent-consent` | Verifiable parental consent | public | 0 · 0.7 |
| `/parents` | Audience page for parents | public | 0 · 0.6 |
| `/pricing` | Pricing tabs: individual (Pro/Elite/Genius), families, teachers, schools — from cat_prices | public | 0 · 0.6 |
| `/register` | Register: guardian, teacher, school, learner 13+ | public | 0 · 0.7 |
| `/reset-password` | Set new password | public | 0 · 0.7 |
| `/schools` | Audience page for schools + demo request form | public | 0 · 0.6 |
| `/search` | Site search (MariaDB FULLTEXT) | public | 0 · 0.6 |
| `/sitemap.xml` | Generated sitemap.xml | public | 0 · 0.6 |
| `/status` | Service status | public | 0 · 0.6 |
| `/studymate` | StudyMate landing page (Elementary, Middle School, High School, A-Level) | public | 0 · 0.6 |
| `/studymate/a-level` | StudyMate A-Level (A-Level (AS and A2), ages 16–18) public page | public | 0 · 0.6 |
| `/studymate/elementary` | StudyMate Elementary (Nursery 3 – Primary 6, ages 5–11) public page | public | 0 · 0.6 |
| `/studymate/high-school` | StudyMate High School (SSS 1–3, ages 14–18) public page | public | 0 · 0.6 |
| `/studymate/middle-school` | StudyMate Middle School (JSS 1–3, ages 11–14) public page | public | 0 · 0.6 |
| `/teachers` | Audience page for teachers + sign-up | public | 0 · 0.6 |
| `/techkids` | TechKids landing page | public | 0 · 0.6 |
| `/techkids/course` | Public course detail (?slug=) | public | 0 · 0.6 |
| `/techkids/courses` | TechKids course library by tier and age, from tk_courses | public | 0 · 0.6 |
| `/verify-certificate` | Public certificate and credential verification | public | 2 · 2.4 |
| `/verify-email` | Email verification | public | 0 · 0.7 |
| `/verify-phone` | Phone OTP (SMS/WhatsApp) | public | 0 · 0.7 |

### Account (8)

| URL | Purpose | Roles | Phase · step |
|---|---|---|---|
| `/account/achievements` | Badges and certificates | all adults | 0 · 0.8 |
| `/account/api-tokens` | App tokens (adults only) | adults | 2 · 2.6 |
| `/account/billing` | Plan, invoices, change or cancel | all adults | 0 · 0.8 |
| `/account/devices` | Trusted devices | all adults | 0 · 0.8 |
| `/account/notifications` | Notification preferences | all adults | 0 · 0.8 |
| `/account/privacy` | Export, delete, consents | all adults | 0 · 0.8 |
| `/account/profile` | Profile | all adults | 0 · 0.8 |
| `/account/security` | Password, 2FA, sessions | all adults | 0 · 0.8 |

### Learner (23)

| URL | Purpose | Roles | Phase · step |
|---|---|---|---|
| `/learn` | Learner home (shell in 0.8, content in 1.4): today's plan, continue, streak | learner | 0 · 0.8 |
| `/learn/assignments` | Assignments from teachers | learner | 1 · 1.4 |
| `/learn/examprep` | My exams and readiness | learner | 2 · 2.1 |
| `/learn/examprep/cbt` | CBT simulator (?id=): server timer, navigator, autosave | learner | 2 · 2.1 |
| `/learn/examprep/mocks` | Mock blueprints by exam | learner | 2 · 2.1 |
| `/learn/examprep/report` | Mock report (?id=): sections, gaps, add to roadmap | learner | 2 · 2.1 |
| `/learn/olympiad` | Daily challenge, my contests | learner | 3 · 3.1 |
| `/learn/olympiad/contest` | Live contest (?id=), secure mode | learner | 3 · 3.1 |
| `/learn/rewards` | XP, coins, badges, leagues | learner | 1 · 1.4 |
| `/learn/studymate` | My subjects by level (Elementary, Middle School, High School, A-Level) and progress | learner | 1 · 1.2 |
| `/learn/studymate/diagnostic` | Adaptive placement test | learner | 1 · 1.2 |
| `/learn/studymate/helper` | Self-hosted AI Socratic tutor | learner 13+ (guardian-enabled) | 2 · 2.3 |
| `/learn/studymate/labs` | Interactive labs and simulations | learner | 1 · 1.2 |
| `/learn/studymate/lesson` | Lesson player (?id=), 240p option, read-aloud | learner | 1 · 1.2 |
| `/learn/studymate/practice` | Adaptive practice with hint ladder | learner | 1 · 1.2 |
| `/learn/studymate/review` | Spaced-repetition review | learner | 1 · 1.2 |
| `/learn/studymate/roadmap` | Personal roadmap | learner | 1 · 1.2 |
| `/learn/studymate/subject` | Subject page (?code=): topics, mastery, next step | learner | 1 · 1.2 |
| `/learn/techkids` | My courses by plan tier | learner | 1 · 1.3 |
| `/learn/techkids/course` | Course (?slug=): modules, progress | learner | 1 · 1.3 |
| `/learn/techkids/lab` | Lab (?id=): Blockly, Scratch, Pyodide, HTML/JS sandbox | learner | 1 · 1.3 |
| `/learn/techkids/portfolio` | Portfolio | learner | 1 · 1.3 |
| `/learn/techkids/project` | Project Kanban board (?id=) | learner | 1 · 1.3 |

### MindGames (10)

| URL | Purpose | Roles | Phase · step |
|---|---|---|---|
| `/play` | MindGames hub | learner | 2 · 2.2 |
| `/play/chess` | Chess lobby: vs AI, casual, rated | learner | 2 · 2.2 |
| `/play/chess/game` | Chess game (?id=) over WebSocket | learner | 2 · 2.2 |
| `/play/chess/puzzles` | Daily and themed puzzles | learner | 2 · 2.2 |
| `/play/leagues` | Weekly leagues | learner | 2 · 2.2 |
| `/play/qcode` | Q-Code Quest worlds and levels | learner | 3 · 3.3 |
| `/play/qlang` | Q-Lang: phonics, spelling, Yoruba, Igbo, Hausa, French | learner | 3 · 3.3 |
| `/play/qmaths` | Q-Maths Quest arcade and duels | learner | 2 · 2.2 |
| `/play/tournaments` | Tournaments | learner | 2 · 2.2 |
| `/play/words` | Original word-tile game | learner | 3 · 3.3 |

### Parent (11)

| URL | Purpose | Roles | Phase · step |
|---|---|---|---|
| `/parent` | Parent home (shell in 0.8, content in 1.5) | guardian | 0 · 0.8 |
| `/parent/ai` | Enable/disable AI tutor, usage | guardian | 2 · 2.3 |
| `/parent/approvals` | Portfolio, friends, events | guardian | 1 · 1.5 |
| `/parent/billing` | Family / Family Plus plan management | guardian | 1 · 1.5 |
| `/parent/child` | Child progress per module (?id=) | guardian | 1 · 1.5 |
| `/parent/children` | Children list and add child | guardian | 1 · 1.5 |
| `/parent/consent` | Consents per child | guardian | 1 · 1.5 |
| `/parent/devices` | Trusted devices | guardian | 1 · 1.5 |
| `/parent/reports` | Weekly reports | guardian | 1 · 1.5 |
| `/parent/tutors` | Find and book Ed-Connect tutors | guardian | 4 · 4.x |
| `/parent/wellbeing` | Screen time, bedtime, chat settings | guardian | 1 · 1.5 |

### Teacher / EdNet (23)

| URL | Purpose | Roles | Phase · step |
|---|---|---|---|
| `/teach` | Teacher / EdNet home (shell in 0.8) | teacher | 0 · 0.8 |
| `/teach/ai/worksheet` | AI worksheet/quiz draft | teacher | 2 · 2.4 |
| `/teach/appraisal` | My appraisal: self-review, evidence, sign-off | teacher | 3 · 3.4 |
| `/teach/assignments` | Cross-module assignments | teacher | 1 · 1.7 |
| `/teach/certificates` | My credentials | teacher | 2 · 2.4 |
| `/teach/class` | Class (?id=): roster, join code, progress | teacher | 1 · 1.7 |
| `/teach/classes` | My classes | teacher | 1 · 1.7 |
| `/teach/collections` | Collections | teacher | 2 · 2.4 |
| `/teach/connect` | Communities | teacher | 3 · 3.4 |
| `/teach/cpd` | CPD course catalogue | teacher | 2 · 2.4 |
| `/teach/cpd/course` | CPD course (?slug=) | teacher | 2 · 2.4 |
| `/teach/events` | Webinars and events | teacher | 3 · 3.4 |
| `/teach/gradebook` | Gradebook | teacher | 2 · 2.4 |
| `/teach/growth` | Growth dashboard | teacher | 2 · 2.4 |
| `/teach/jobs` | Job board | teacher | 3 · 3.4 |
| `/teach/lesson-plans` | Lesson plans + AI draft | teacher | 2 · 2.4 |
| `/teach/mentoring` | Mentoring | teacher | 3 · 3.4 |
| `/teach/mocks` | Schedule class mocks | teacher | 2 · 2.1 |
| `/teach/planner` | Planner and timetable | teacher | 2 · 2.4 |
| `/teach/profile` | Verified educator profile | teacher | 3 · 3.4 |
| `/teach/report-comments` | Report-card comment drafts | teacher | 2 · 2.4 |
| `/teach/resource` | Resource detail, download, assign (?id=) | teacher | 2 · 2.4 |
| `/teach/resources` | Resource library | teacher | 2 · 2.4 |

### School (13)

| URL | Purpose | Roles | Phase · step |
|---|---|---|---|
| `/school` | School home (shell in 0.8) | school_admin | 0 · 0.8 |
| `/school/appraisal/cycles` | Appraisal cycles | school_admin, appraiser | 3 · 3.4 |
| `/school/appraisal/frameworks` | Appraisal frameworks | school_admin, appraiser | 3 · 3.4 |
| `/school/appraisal/observe` | Lesson observation form (offline-capable) | school_admin, appraiser | 3 · 3.4 |
| `/school/billing` | Invoices, PO, per-term billing | school_admin | 2 · 2.5 |
| `/school/classes` | Classes | school_admin | 1 · 1.7 |
| `/school/data` | Exports and data-processing agreement | school_admin | 2 · 2.5 |
| `/school/olympiad` | Olympiad teams and entries | school_admin | 3 · 3.1 |
| `/school/reports` | Reports by class and subject | school_admin | 2 · 2.5 |
| `/school/roster-import` | CSV roster import | school_admin | 1 · 1.7 |
| `/school/seats` | Seats at ₦3,500 per learner per year | school_admin | 2 · 2.5 |
| `/school/staff-cpd` | Staff CPD | school_admin, appraiser | 3 · 3.4 |
| `/school/teachers` | Teachers | school_admin | 1 · 1.7 |

### Judge (4)

| URL | Purpose | Roles | Phase · step |
|---|---|---|---|
| `/judge` | Judge home | judge | 3 · 3.1 |
| `/judge/appeals` | Appeals | judge | 3 · 3.1 |
| `/judge/marking` | Marking | judge | 3 · 3.1 |
| `/judge/papers` | Assigned papers | judge | 3 · 3.1 |

### Sponsor (1)

| URL | Purpose | Roles | Phase · step |
|---|---|---|---|
| `/sponsor` | Funded seats and prizes, impact | sponsor | 3 · 3.1 |

### Tutor (5)

| URL | Purpose | Roles | Phase · step |
|---|---|---|---|
| `/tutor` | Tutor home | tutor | 4 · 4.x |
| `/tutor/listing` | Marketplace listing | tutor | 4 · 4.x |
| `/tutor/payouts` | Payouts | tutor | 4 · 4.x |
| `/tutor/schedule` | Schedule | tutor | 4 · 4.x |
| `/tutor/sessions` | Sessions | tutor | 4 · 4.x |

### Creator (1)

| URL | Purpose | Roles | Phase · step |
|---|---|---|---|
| `/creator` | Creator drafts, review status, sales | creator | 4 · 4.x |

### Admin (staff) (28)

| URL | Purpose | Roles | Phase · step |
|---|---|---|---|
| `/admin` | Admin overview | staff | 0 · 0.10 |
| `/admin/ai` | Model deployments, prompts, evals, safety review | staff (ML) | 2 · 2.3 |
| `/admin/audit` | Audit log | staff | 0 · 0.10 |
| `/admin/broadcasts` | Broadcasts | staff | 1 · L.1 |
| `/admin/catalog` | Products and price book | staff | 0 · 0.10 |
| `/admin/content/courses` | TechKids courses | staff (content) | 1 · 1.1 |
| `/admin/content/items` | Items (questions) | staff (content) | 1 · 1.1 |
| `/admin/content/labs` | Labs | staff (content) | 1 · 1.1 |
| `/admin/content/lessons` | Lessons | staff (content) | 1 · 1.1 |
| `/admin/content/levels` | StudyMate levels and subjects | staff (content) | 1 · 1.1 |
| `/admin/content/skills` | Skill graph | staff (content) | 1 · 1.1 |
| `/admin/data-requests` | Export and deletion requests | staff | 1 · L.1 |
| `/admin/demo-pipeline` | End-to-end demo pipeline | staff | 1 · L.1 |
| `/admin/ednet` | CPD courses, credentials, resource review | staff | 2 · 2.4 |
| `/admin/exams` | Exam blueprints | staff | 2 · 2.1 |
| `/admin/features` | Feature switches and early access | staff | 0 · 0.10 |
| `/admin/games` | Puzzles and tournaments | staff (game master) | 2 · 2.2 |
| `/admin/moderation` | Ed-Connect moderation | staff (T&S) | 3 · 3.4 |
| `/admin/olympiad` | Seasons, contests, integrity review | staff (game master) | 3 · 3.1 |
| `/admin/orders` | Orders | staff | 0 · 0.10 |
| `/admin/orgs` | Organisations and school verification | staff | 0 · 0.10 |
| `/admin/preview` | Preview any role | staff | 0 · 0.10 |
| `/admin/quests` | Quest level editor | staff | 3 · 3.3 |
| `/admin/refunds` | Refunds | staff | 0 · 0.10 |
| `/admin/safeguarding` | Safeguarding queue | staff | 0 · 0.10 |
| `/admin/support` | Support desk | staff | 0 · 0.10 |
| `/admin/ui` | Design-system gallery | staff | 0 · 0.5 |
| `/admin/users` | Users and roles | staff | 0 · 0.10 |

### Errors (5)

| URL | Purpose | Roles | Phase · step |
|---|---|---|---|
| `(error 403)` | Branded 403 error page | public | 0 · 0.6 |
| `(error 404)` | Branded 404 error page | public | 0 · 0.6 |
| `(error 419)` | Branded 419 error page | public | 0 · 0.6 |
| `(error 500)` | Branded 500 error page | public | 0 · 0.6 |
| `(error 503)` | Branded 503 error page | public | 0 · 0.6 |
