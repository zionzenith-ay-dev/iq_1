# New SaaS Doc Guide: The complete dev prompt and documentation system for any new SaaS

Worked example: IQSkool (EdTech) · TechKids, StudyMate, ExamPrep, MindGames, Olympiad and EdNet · Distilled from how Bipnov was built (November 2026)

This guide turns the way Bipnov was specified, built, tested, documented and launched into a **repeatable system for any new SaaS**. It defines the documentation file structure every new product starts with, the order in which the docs and the code are produced (docs, then frontend, then backend, then API, then operations), and a **prompt pack**: copy-paste prompts that an AI engineering assistant (or a human team) can follow phase by phase. IQSkool, an EdTech platform, is used as the worked example throughout. Replace the `{{placeholders}}` to start any other SaaS.

**Companion guide.** The business side (company design, every department's operating manual, metrics, pricing, go-to-market, finance, legal, people, risk, board and stage playbooks, with prompts BZ01–BZ45) is in the **New SaaS Business Guide** (`docs/new-saas-business-guide.md`). Run both guides side by side: the 90-day plan in that guide (Part 18.1) shows which product prompt and which business prompt to run each week.

## Part 0. The original prompt and how to use this guide

### 0.1 The prompt that produced this guide (kept word for word)

Every guide in this system records the prompt that asked for it, so anyone can see what was requested and check the result against it.

```text
now in a more professional way can you - write the saas complete dev prompt and doc guide for any new saas
for example IQskool SaaS - an edtech with techkids, studymate, examprep and mindgames (chess, scrabble ... ) ,
Q-Olympiad and edNet (educator growth and productivity platform ) as "new saas doc guide"

* to follow the complete doc file structure for this project to handle any new saas doc ( so as to be able used
  subsequently used to develop all frontend file and then backend file and then manage all API and Any other part
  of the saas. )
* ensure you add this prompt to the write doc file also
* add any other ideal part to the doc to ensure premium  professional saas dev
```

### 0.2 How to use this guide

1. **Fill in the product brief** (Part 2) for your SaaS. For IQSkool it is already filled in (Part 3).
2. **Create the doc file structure** (Part 1) with Track 1 (D01–D30 in Part 5). Every file starts from the templates in Part 8.
3. **Run the prompts in order** (Part 5): Track 1 docs (D01–D30), Track 2 public frontend pages (F01–F25), Track 3 backend pages and API (B01–B20, A01–A10), then the phase prompts P5–P20. Each stage has a *Done when* gate (Part 4); do not start the next stage until the gate passes.
4. **Keep the docs alive.** Every change updates the docs it touches in the same commit; generated docs are regenerated, never edited by hand (Part 9).
5. **Run the business guide alongside** (`docs/new-saas-business-guide.md`): its BZ prompts produce the business docs and department playbooks that the product needs to launch and earn money.
6. **Complete the production areas** in Part 12 (release management, observability, privacy engineering, billing, analytics, scale, mobile, localisation, cost) with prompts P15–P20 before charging customers at scale.
7. **Log every prompt and every reply** (`docs/prompts.md`, `docs/prompt-feedback.md`) so the project's history is complete and auditable.

### 0.3 Placeholders used in the prompts

| Placeholder | Meaning | IQSkool value |
|---|---|---|
| `{{SAAS_NAME}}` | Product name | IQSkool |
| `{{DOMAIN}}` | Category and one-line promise | EdTech: learn, practise, compete and teach better, in one account |
| `{{MODULES}}` | Core modules | TechKids, StudyMate, ExamPrep, MindGames, Olympiad, EdNet |
| `{{ROLES}}` | User roles | Student, parent, teacher, school admin, tutor, judge, creator, sponsor, staff roles (Part 3.3) |
| `{{MARKETS}}` | Launch markets and currencies | Nigeria first (₦), then Africa and the diaspora ($) |
| `{{STACK}}` | Technology stack | PHP 8.3 + MariaDB, server-rendered pages, no framework |
| `{{AI}}` | AI approach | Self-hosted open-weight models only, on IQSkool-controlled GPUs, through an internal AI gateway; no third-party AI APIs |
| `{{AGES}}` | Learner ages | 5–18 (bands 5–7, 8–11, 12–14, 15–18) |
| `{{PAYMENTS}}` | Payment provider | Paystack (cards, transfer, USSD); Stripe later for international |
| `{{BRAND}}` | Colours, fonts, voice | Part 7.2 |

## Part 1. The complete doc file structure for any new SaaS

The same structure Bipnov uses, organised so it can drive the whole build: product docs first, then the frontend, the backend, the API, operations and the business. Files marked *generated* are produced by scripts from the code and must never be edited by hand.

### 1.1 Repository layout

```text
{{saas-slug}}/
├── README.md                     ← What it is, quick start, demo logins, feature table, links to every doc
├── scaffold.py                   ← Single source of truth for the folder and file tree (generates file-structure.md)
├── .claude/settings.json         ← Hooks: log every prompt (prompt-log) and every final reply (reply-log)
├── config/                       ← App, database, roles, payments, mail, features, AI settings
├── database/
│   ├── migrations/               ← 001_… numbered, never edited after release
│   ├── seeds/                    ← Reference data and demo data (separate files)
│   ├── schema.sql, install.sql, upgrade.sql   ← generated by the migrate script
├── includes/                     ← One <subject>_functions.php per feature; all SQL lives here
├── public/                       ← Pages (one file per URL), handlers/ (POST only), api/v1/, webhooks/, assets/
├── templates/                    ← header, footer, dashboard layout, partials/ (reusable components)
├── scripts/                      ← migrate, seed, backups, cron jobs, docs generators, md-to-docx
├── tests/                        ← Unit/, Feature/ (real HTTP), fixtures
├── infra/                        ← Terraform, Ansible, monitoring, load tests
└── docs/                         ← Everything in 1.2
```

### 1.2 The docs folder, by purpose

| Group | File | Purpose | Written in phase | Generated? |
|---|---|---|---|---|
| Product | `product-brief.md` | Vision, problem, users, modules, pricing, success metrics | 0 | No |
| Product | `system-design.md` | Requirements, architecture, data, flows, security, scaling | 0–1 | No |
| Product | `architecture.md` | How the pieces fit, in one page | 1 | No |
| Product | `roles.md` | Every role, its dashboard, permissions and demo login | 1 | No |
| Product | `value-pathways.md` | Where each module leads; what each plan adds | 1 | No |
| Product | `brand-and-design-system.md` | Colours, type, components, tone, accessibility rules | 1 | No |
| Product | `content-guide.md` | How lessons, questions, games and competitions are written and reviewed | 1 | No |
| Build | `build-guide.md` | Step-by-step build, conventions and every module's backend notes | 1 → every phase | No |
| Build | `dev-stages.md` | Which files belong to which stage, with *Done when* checks | 1 | Yes |
| Build | `file-structure.md` | The full tree by phase, from `scaffold.py` | 1 | Yes |
| Build | `page-features.md` | Every frontend and backend page: what it does, components | 2–3 | Yes |
| Build | `dashboards.csv`, `dashboards-backend.csv` | Master list of dashboards, pages and features with status | 2–3 | No |
| Build | `workflows.md` + `workflow.html` | Every module start to finish, every user journey, full sitemap | 2–4 | Partly |
| Build | `database.md` | Conventions, ledger rules, migrations how-to + data dictionary | 3 | Partly |
| Build | `auth-guide.md` | Sign-up, verification, 2FA, social sign-in, auth API | 3 | No |
| Build | `api.md` (+ `api-guide.md`) | API reference and developer guide, webhooks, SDK snippets | 4 | No |
| Build | `ai-integration.md` | AI features, models, guardrails, evaluation, costs | 4 | No |
| Quality | `tdd-guide.md` | Test-first recipes | 1 | No |
| Quality | `qa-guide.md` | Quality bar, matrices, regression pack, release checklist | 3–5 | No |
| Quality | `safeguarding-and-child-safety.md` | Children's data, consent, moderation, reporting (EdTech only) | 0 → every phase | No |
| Quality | `accessibility.md` | WCAG 2.2 AA targets, checks and known gaps | 2 | No |
| Quality | `security.md` | Threat model, controls, secrets, incident steps | 3 | No |
| Ops | `deployment.md`, `cpanel-guide.md`, `cpanel-vps-setup-guide.md` | Servers, releases, every hosting option | 5 | No |
| Ops | `devops-guide.md`, `devops-roadmap.md`, `cicd-guide.md` | IaC, monitoring, CI/CD, SLOs, runbooks | 5 | No |
| Ops | `launch-checklist.md`, `remaining-work.md` | What must be true before charging; open work by stakeholder | 5–6 | No |
| Ops | `user-guide.md` | Quick guides for every user type, in feature order | 3 → every phase | No |
| Business | `business-plan.md` + Word | Business, financial and marketing plan | 0 and 6 | No |
| Business | `ceo-roadmap.md` + Word | Five-year roadmap, operating rhythm, delegation, controls | 6 | No |
| Business | `saas-review.md`, `project-rating.md` | Honest product and market reviews, readiness | 6 | No |
| History | `prompts.md`, `prompt-feedback.md` | Every prompt and every final reply, numbered and dated | always | Hooks |
| Decisions | `decisions/ADR-000-template.md` | Architecture decision records, one per important choice | always | No |
| Releases | `changelog.md` | What changed in each release, in plain words | from launch | No |
| Releases | `release-management.md` | Environments, versioning, release train, rollback, freeze windows | 5 | No |
| Ops | `observability.md` + `runbooks/` | SLOs, alerts, dashboards, on-call, one runbook per alert | 5 | No |
| Quality | `privacy-engineering.md` | Data inventory in code, retention jobs, export and deletion, consent records | 3 | No |
| Build | `billing.md` | Plans, subscriptions, proration, dunning, invoices, tax, refunds, ledger, webhooks | 4 | No |
| Build | `tracking-plan.md` | Every analytics event, its properties and owner; experiment log | 3 | No |
| Build | `integrations.md` | SSO, rostering, LMS (LTI), calendars, messaging, partner APIs | 4 | No |
| Build | `localisation.md` | Languages, currencies, date and number formats, translation workflow | 2 | No |
| Ops | `cost-and-capacity.md` | Cost per user, AI cost, capacity limits, load-test results | 5 | No |
| Business | `new-saas-business-guide.md` → `docs/business/` | Business brief, department playbooks, finance, GTM, legal, people, risk, board (BZ01–BZ45) | 0 → every quarter | No |

### 1.3 Rules that keep the docs useful

- **One owner per doc** and a "Last reviewed" date at the top.
- **Every code change updates its docs in the same commit** (README feature table, user guide, workflows, QA rows, build guide).
- **Generated docs are regenerated by script** (`file-structure.md`, `dev-stages.md`, `page-features.md`, `database.md`, `workflow.html`, install SQL). A test fails if they drift from the code.
- **Plain English**, short sentences, tables for anything with more than three attributes, real URLs and file names.
- **No secrets** in any doc; demo logins only for local and staging.

## Part 2. The product brief template (fill this in first)

The brief is the single input every later prompt reads. Section 2.1 is the blank template; section 2.2 is the same template **filled with the ideal information for IQSkool**, showing the level of detail each answer needs. Save it as `docs/product-brief.md` before running any prompt.

### 2.1 Blank template

```text
{{SAAS_NAME}} — product brief (docs/product-brief.md)
1. Product name, domain and one-line promise
2. Problem: 3–6 real pains, each with who has it and what it costs them today
3. Target customers and markets (segments, sizes, launch country, currencies, languages)
4. Users and roles (role, who, goal, pays or not, home dashboard)
5. Modules (module, job to be done, key features for version 1, depends on, launch wave)
6. Value pathways (3–4 journeys from first visit to a result the user values)
7. Business model and prices (plans, one-off purchases, B2B seats, commissions, sponsors)
8. Competitors and our edge (who, their strength, why customers choose us)
9. Launch waves (what is live first; what stays behind feature switches; early-access pilots)
10. Success metrics (north star + 5–7 KPIs with targets for month 3 and month 12)
11. Brand (personality, tone, colours, fonts, reading level)
12. Technology and integrations (stack, hosting, payments, email, SMS, AI, analytics)
13. Constraints (legal, children's data, budget, team, deadlines)
14. Risks and how we reduce them
15. Out of scope for version 1
```

### 2.2 Filled brief: IQSkool (ideal example)

| # | Section | IQSkool |
|---|---|---|
| 1 | Name, domain, promise | **IQSkool**, EdTech. *Learn, practise, compete and teach better, in one safe account for families and schools.* |
| 2 | Problems | Children meet technology late and only in theory (parents, schools; lost future earnings). Revision is unstructured and homework help unreliable (students 9–18; poor grades, stress). Exam practice is scattered and not personalised (WAEC, NECO, JAMB, Common Entrance, IGCSE, SAT candidates; repeated sittings cost ₦20,000–₦50,000 each). Screen time is passive (parents; no skill gain). Competitions are local and paper-based (schools; limited visibility, no sponsors). Teachers lack time, tools and recognised growth (teachers; 10+ hours a week on planning and marking). |
| 3 | Customers and markets | Families with children 5–18 in Nigerian cities (Lagos, Abuja, Port Harcourt, Ibadan, Kano) first; private and mission schools (200–2,000 learners); public schools through sponsors; then Ghana, Kenya and the diaspora. Currencies ₦ and $. English first; Yoruba, Hausa, Igbo and French later |
| 4 | Roles | Junior student (5–12, parent-controlled), student (13–18), parent, teacher, school admin, tutor, judge, creator, sponsor; staff: admin, admin v2, learning admin, safeguarding officer, support, finance admin (full table in Part 3.3) |
| 5 | Modules | TechKids (coding, robotics, AI by age band 5–18; Wave 1). StudyMate (daily study plans, notes, practice, AI homework hints; Wave 1). ExamPrep (past and original questions, timed CBT mocks, topic analytics, readiness score; Wave 1). EdNet core (planner, AI lesson and quiz generator, gradebook, CPD; Wave 1). MindGames (chess, an original word-tile game, Sudoku, logic and maths puzzles, leagues; Wave 2). Olympiad (online competitions with secure exam mode, judging, rankings, certificates, sponsor prizes; Wave 2). EdNet marketplace (Wave 3) |
| 6 | Value pathways | Learn and build (TechKids → project → badge → showcase → club leader). Study and pass (StudyMate → practice → mock → readiness → exam success). Think and compete (MindGames → rating → Olympiad qualifier → finals → certificate). Teach and grow (EdNet planner → AI tools → class results → CPD certificate) |
| 7 | Business model and prices | **Individual learner plans (per month):** Free ₦0; Pro ₦4,500; Elite ₦6,500; Genius ₦9,000 (6 months −10%, 12 months −20%). **Bulk plans:** Family (2 children) ₦7,500/month; Family Plus (3–5 children) ₦12,500/month; Teacher Pro ₦5,000/month; School ₦3,500 per learner per year. Olympiad entries ₦2,500–₦10,000; tutor sessions (20% commission); creator marketplace (30% commission); sponsor-funded seats and prizes. Diaspora ($) prices are a pending decision |
| 8 | Competitors and edge | Global coding and learning apps (great content, not local exams or prices); local exam-prep apps (questions only, no learning path or safety controls); chess and puzzle apps (not tied to learning or school); paper olympiads (no online reach). **Edge:** one safe account for learning, exams, games and competitions, priced in naira, built with schools, with parent and teacher views and verified certificates |
| 9 | Launch waves | Wave 1 pilot: 10 schools, 500 families, TechKids, StudyMate, ExamPrep, EdNet core, parent dashboard. Wave 2: MindGames, Olympiad national round, tutor reviews. Wave 3: marketplace, sponsor portal, school leagues, international exams. Hidden modules use feature switches with early access for pilot schools |
| 10 | Success metrics | North star: weekly active learners completing a practice session (month 3: 1,000; month 12: 5,000). Paying families (300; 1,500). Paying schools (10; 40). Mock readiness improvement after 6 weeks (+10; +15 points). Teacher weekly active rate (30%; 40%). Monthly family retention (85%; 90%). Parent satisfaction (4.3; 4.5 of 5) |
| 11 | Brand | Friendly, encouraging, never shaming; reading age 9 on learner screens; deep blue `#1E3A8A`, sunshine `#F59E0B`; Nunito or Poppins headings, Inter body; rounded cards and progress rings |
| 12 | Technology | PHP 8.3 + MariaDB, server-rendered pages, no framework, strict CSP; Paystack (cards, transfer, USSD) then Stripe; transactional email and SMS; **self-hosted open-weight AI models** on IQSkool GPUs through an internal AI gateway (no third-party AI APIs); privacy-friendly analytics; CDN for media; nightly off-site backups |
| 13 | Constraints | NDPA 2023, GDPR and the UK Children's Code where relevant, COPPA for US users; parental consent under 13; no ads to children; licences for past questions; budget ₦20m for the first year; one founder-engineer with an AI assistant plus part-time content experts; pilot in 8 weeks |
| 14 | Risks | Children's safety (moderation, no free chat, safeguarding queue). Exam content licensing (original questions where unlicensed). Low willingness to pay (school and sponsor channels). AI errors (hints not answers, human review for grades). Founder overload (narrow waves, written procedures) |
| 15 | Out of scope for v1 | Native mobile apps (responsive web first), live video classes at scale, international curricula beyond IGCSE and SAT samples, marketplace payouts to creators |

## Part 3. Worked example: IQSkool

### 3.1 Product brief

**One-line promise:** *IQSkool helps children and teenagers learn, practise, compete and grow, and helps educators teach better and faster, in one safe account for families and schools.*

| Problem | Who has it |
|---|---|
| Children learn tech late or only in theory | Parents, schools |
| Revision is unstructured; homework help is unreliable | Students (9–18), parents |
| Exam practice is scattered and not personalised | Students sitting WAEC, NECO, JAMB, Common Entrance, IGCSE, SAT |
| Screen time is passive; few safe, skill-building games | Parents |
| Competitions are paper-based, local and hard to join | Schools, students, sponsors |
| Teachers lack time, tools and recognised growth | Teachers, school leaders |

### 3.2 Modules

| Module | Job to be done | Key features (version 1) | Live in |
|---|---|---|---|
| **TechKids** | Children (5–18) learn coding, robotics, AI and digital skills by building | Age-banded tracks (5–7, 8–11, 12–14, 15–18); block coding → Python; projects; badges; parent progress reports; live clubs | Wave 1 |
| **StudyMate** | Daily study companion for school subjects | Timetable, topic notes, practice questions, homework helper (AI, with safeguards), streaks, revision plans, parent view | Wave 1 |
| **ExamPrep** | Pass the exams that matter | Past-question banks by exam and subject, timed mock exams, CBT simulation, analytics by topic, readiness score, tutor review | Wave 1 |
| **MindGames** | Safe brain-training games | Chess (vs computer, puzzles, friendly matches between approved friends), an original word-tile game, Sudoku, maths puzzles, memory and logic games, ratings and leagues | Wave 2 |
| **Olympiad** | Fair, online academic and mind-sport competitions | School and open olympiads (maths, science, coding, chess, spelling), rounds, secure exam mode, judging, rankings, certificates, sponsor prizes | Wave 2 |
| **EdNet** | Educator growth and productivity | Lesson planner, AI lesson and quiz generator, gradebook, class management, CPD courses and certificates, teacher community, resource marketplace, school admin dashboard | Wave 1 (core), Wave 3 (marketplace) |

**MindGames naming and content rule.** Chess is in the public domain and can be built freely (use an open-source engine with a licence that suits the product). Brand-name word games are trademarks of their owners: IQSkool builds its **own original word-tile game** with its own name, board, tiles and scoring, and never uses another company's game name, artwork or rules text.

### 3.3 Roles and dashboards

| Role | Who | Home dashboard | Pays? |
|---|---|---|---|
| `student_junior` | Learner aged 5–12 (account created and controlled by a parent or school) | `/dashboard/student` (simplified) | Parent or school pays |
| `student` | Learner 13–18 | `/dashboard/student` | Parent, school or self (16+) |
| `parent` | Parent or guardian; links children | `/dashboard/parent` | Yes (family plans) |
| `teacher` | Classroom teacher | `/dashboard/teacher` (EdNet) | Free tier; Pro for advanced tools |
| `school_admin` | School owner, head or IT lead | `/dashboard/school` | School licence per learner |
| `tutor` | Private tutor or exam coach | `/dashboard/tutor` | Commission on sessions |
| `judge` | Olympiad marker or invigilator | `/dashboard/judge` | Paid per round |
| `creator` | Writes lessons, questions, games content | `/dashboard/creator` | Revenue share |
| `sponsor` | Company or foundation funding prizes and seats | `/dashboard/sponsor` | Yes |
| `admin`, `admin_v2` | Platform and growth administrators | `/dashboard/admin`, `/dashboard/admin-v2` | Staff |
| `learning_admin`, `safeguarding`, `support`, `fin_admin` | Staff roles | Own dashboards | Staff |

### 3.4 Value pathways

| Pathway | Journey | For |
|---|---|---|
| Learn and build | TechKids track → project → badge → showcase → club leader | Children 5–18 |
| Study and pass | StudyMate plan → daily practice → ExamPrep mock → readiness score → exam success | Students 5–18 |
| Think and compete | MindGames → rating → Olympiad qualifier → finals → certificate and prizes | Students, schools |
| Teach and grow | EdNet planner → AI tools → classroom results → CPD certificate → recognised educator | Teachers, schools |

### 3.5 Pricing

**Individual learner plans** (per learner, per month; 6-month tenure −10%, 12-month tenure −20%)

| Plan | Price | Includes |
|---|---|---|
| Free | ₦0 | TechKids taster, StudyMate basic, 2 mock exams a month, daily puzzles |
| Pro | ₦4,500 | All StudyMate subjects, TechKids Pro track library, ExamPrep mocks, MindGames, parent reports |
| Elite | ₦6,500 | Everything in Pro + TechKids Elite tracks, priority cert prep, tutor-reviewed submissions |
| Genius | ₦9,000 | Everything in Elite + TechKids Genius tracks, first access to new features, price locked for 12 months |

**Bulk plans**

| Plan | For | Price | Includes |
|---|---|---|---|
| Family | Parents with 2 children | ₦7,500 / month | Learner modules for both children, parent dashboard and weekly reports, safe friend games |
| Family Plus | Parents with 3–5 children | ₦12,500 / month | Family + live clubs and tutor review of mocks |
| Teacher Pro | Individual educators | ₦5,000 / month | EdNet: AI lesson and quiz drafts, gradebook, report comments, CPD courses |
| School | Schools | ₦3,500 per learner per year | All learner modules, EdNet for the school's teachers, school dashboard, Olympiad entries |
| Olympiad entry | Students or schools | ₦2,500–₦10,000 per event | Competition entry, certificate |

### 3.6 Launch waves and feature switches

| Wave | Switched on | Hidden (feature switches, early access for pilot schools) |
|---|---|---|
| 1: Pilot (10 schools, 500 families) | TechKids, StudyMate, ExamPrep, EdNet core, parent dashboard | MindGames, Olympiad, marketplace |
| 2: Public launch | MindGames, Olympiad (first national round), tutor reviews | Marketplace, sponsor portal |
| 3: Scale | Resource marketplace, sponsor portal, school leagues, international exams | — |

### 3.7 Success metrics

| Metric | Target (end of Year 1) |
|---|---|
| North star: weekly active learners completing a practice session | 5,000 |
| Paying families | 1,500 |
| Paying schools | 40 |
| Mock exam → readiness improvement | +15 points average after 6 weeks |
| Teacher weekly active rate | 40% of registered teachers |
| Parent-reported satisfaction | ≥ 4.5 / 5 |

## Part 4. Build sequence and stage gates

| Stage | Goal | Main outputs | Done when |
|---|---|---|---|
| 0. Docs first | Agree what to build | Product brief, system design, roles, value pathways, brand, safeguarding, business plan, doc tree | Founder signs off the brief; every doc in 1.2 exists with an owner |
| 1. Foundation | Skeleton that runs | `scaffold.py`, config, bootstrap, auth, roles, layout, migrations 001–010, CI, test harness | Sign up, verify, sign in, role dashboards load; CI green |
| 2. Frontend | Every public page | Home, module landing pages, pricing, about, legal, help, design system components | Every public URL in the sitemap renders, passes accessibility and mobile checks |
| 3. Backend | Every dashboard and module engine | Dashboards per role, module features, payments, admin, support, notifications | Each module's workflow runs end to end with demo data; feature tests pass |
| 4. API and integrations | Apps, partners, AI | REST API v1, webhooks, auth API, AI services, partner integrations | API reference complete; every endpoint tested; AI guardrails evaluated |
| 5. Operations | Run it safely | Servers, backups, monitoring, status page, runbooks, security review | Restore test passes; alerts reach a person in 10 minutes; pen test fixed |
| 6. Launch and business | Charge customers | Launch checklist, pilot, business plan, CEO roadmap, reviews | Launch checklist signed; pilot customers paying |

## Part 5. The prompt pack

The prompts come in two layers. **Three sequential tracks** build the product file by file: Track 1 writes every doc (D01–D30), Track 2 builds every public frontend page (F01–F25), Track 3 builds the backend's initial pages and the API (B01–B20, A01–A10). **Phase prompts** (5.6 onwards) then cover the cross-cutting work. Replace placeholders first. Every prompt ends with the same **standing rules** (5.1), which the assistant must follow on every change.

### 5.1 Standing rules (append to every prompt)

```prompt
STANDING RULES
- Follow docs/build-guide.md conventions: {{STACK}}; one <subject>_functions.php per feature; SQL only in includes/
  with ? placeholders; every page escapes output; every form has CSRF; handlers are POST-only and redirect.
- Security: no inline JavaScript or styles (strict CSP); hashed passwords; 2FA for staff; rate limits; signed links.
- Children: follow docs/safeguarding-and-child-safety.md for any feature a learner under 18 can see.
- Tests first or alongside: a unit test for each function, a feature test for each page/handler; run the full suite.
- Static analysis and code style must pass. Never commit secrets, .env, vendor/ or storage/.
- Update every doc the change touches in the same commit; regenerate generated docs; never hand-edit them.
- New migration = next number; never edit an applied migration; regenerate schema/install/upgrade SQL.
- Keep code simple and readable for a junior developer. Prefer small, safe, verified steps.
- At the end: summarise what changed, what was verified (tests, screenshots) and anything left to do.
```

### 5.2 How to run the three tracks

Run the prompts **in number order**: Track 1 (docs, D01–D30), then Track 2 (public frontend pages, F01–F25), then Track 3 (backend pages and API, B01–B20 and A01–A10). Each prompt is self-contained: paste it, replace the `{{placeholders}}` from the filled brief (Part 2.2), and append the standing rules (5.1). Do not start the next prompt until the current one's checks pass. After Track 3, continue with the phase prompts (5.6 onwards) for payments, AI, admin, quality, DevOps, launch and business.

| Placeholder | Meaning | IQSkool value |
|---|---|---|
| `{{MODULE_1}}` … `{{MODULE_6}}` | The modules in launch order | TechKids, StudyMate, ExamPrep, EdNet, MindGames, Olympiad |
| `{{ROLE_LEARNER}}`, `{{ROLE_GUARDIAN}}`, `{{ROLE_EDUCATOR}}`, `{{ROLE_ORG}}` | The main customer roles | student (and student_junior), parent, teacher, school_admin |
| `{{ROLE_EXTRA}}` | Other external roles | tutor, judge, creator, sponsor |
| `{{SEGMENT_PAGES}}` | Audience landing pages | For parents, For schools, For teachers |
| `{{EVENTS_MODULE}}` | The module with public events or competitions | Olympiad |

### 5.3 Track 1: all docs (D01–D30)

Each prompt writes one document from the product brief and the docs before it. Header for every doc: title, owner, last-reviewed date, status, purpose, related docs (template 8.1).

```prompt
D01 — README.md
Write README.md for {{SAAS_NAME}}: what it is (one paragraph from the brief), who it is for, the modules
{{MODULES}} in a table (module, what it does, main URLs, status), quick start (requirements, install, .env,
migrate, seed, run, test), demo logins per role (local and staging only), the feature table, and an index that
links every file in docs/ with one line each. Keep it under 300 lines.
```

```prompt
D02 — docs/product-brief.md
Turn the filled brief into docs/product-brief.md with the 15 sections of the template, each as a short
section or table. Add a "Decisions still open" list at the end.
```

```prompt
D03 — scaffold.py, docs/file-structure.md and docs/dev-stages.md
Create scaffold.py as the single source of truth for every folder and file of {{SAAS_NAME}}, by phase (MVP, P2,
P3, P4), with a one-line description per file; it must create the skeleton without overwriting files. Generate
docs/file-structure.md (the tree) and docs/dev-stages.md (files per stage, with a "Done when" check per stage).
```

```prompt
D04 — docs/system-design.md
Write the system design: functional requirements per module, non-functional requirements (performance, uptime,
security, privacy, accessibility), architecture ({{STACK}}), request lifecycle, data model overview, money flows
({{PAYMENTS}}), notifications, search, files and media, caching, background jobs, observability, scaling path,
and risks with mitigations.
```

```prompt
D05 — docs/architecture.md
One page: diagram in text of browser → web server → app (pages, handlers, API, webhooks) → database, cache, queue,
storage, payment provider, email/SMS, self-hosted AI gateway and GPU model servers; where each folder fits; the rules that keep it simple.
```

```prompt
D06 — docs/roles.md
Every role {{ROLES}}: who it is, home dashboard URL, what it can see and do, what it can never do, how it is
granted, demo login (local/staging), and the staff roles. Include a permissions matrix (role × area).
```

```prompt
D07 — docs/value-pathways.md
The 3–4 value pathways from the brief: steps, URL of each step, what proves the step is done (data), which plan
includes it, and where the pathway is shown (home, module pages, dashboards, pricing).
```

```prompt
D08 — docs/brand-and-design-system.md
Brand personality and tone, reading level per audience, colour tokens (primary, accent, success, warning,
danger, neutrals, dark mode), typography scale, spacing, radius, shadows, icons, illustration style, and every
component with its states (buttons, inputs, cards, tables, tabs, badges, alerts, modals, toasts, progress,
empty states). Include accessibility rules (contrast, focus, motion).
```

```prompt
D09 — docs/content-guide.md
How content is written, reviewed and published for each module: structure of a lesson, question, project,
game puzzle, competition paper and teacher resource; style rules; difficulty levels; licensing and sources;
review workflow (draft → review → approved → published → retired); quality checklist.
```

```prompt
D10 — docs/safeguarding-and-child-safety.md
Rules for any learner under 18: account creation and parental consent, age bands, data minimisation, display
names, communication limits, moderation and reporting, safeguarding officer and response times, staff checks,
AI limits, retention, incident steps, and the laws that apply in {{MARKETS}}.
```

```prompt
D11 — docs/build-guide.md
Coding conventions and the step-by-step build per stage: folders, naming, includes/<subject>_functions.php,
pages and handlers, templates and partials, migrations, seeds, tests, security rules, how to add a page, a
handler, a module, an API endpoint, a cron job and a feature switch. Leave a "Backend notes per module" section
to fill as modules are built.
```

```prompt
D12 — docs/database.md
Database conventions (naming, keys, money in minor units, UTC times, soft vs hard delete, audit), migrations
how-to, seeds (reference vs demo), ledger rules if money moves, retention, and a generated data dictionary
section produced by scripts/db-docs.php.
```

```prompt
D13 — docs/auth-guide.md
Registration, email verification, sign-in, email code, two-factor for staff, password reset, social sign-in,
parent-created child accounts, sessions and remember-me, account lock and rate limits, auth API for apps,
and what is not built yet.
```

```prompt
D14 — docs/workflows.md
Part A: every module start to finish as flows (who acts, what happens, what is notified, data touched). Part B:
every user type's journey. Part C: the full sitemap (every URL with a one-line purpose), generated from the tree.
```

```prompt
D15 — docs/page-features.md (generated)
Create scripts/docs-pages.php that reads every page's header comment and builds docs/page-features.md: each
frontend and backend page, what it shows and does, and the partials and anchors it uses.
```

```prompt
D16 — docs/dashboards.csv and docs/dashboards-backend.csv
Master lists: every dashboard, inner page and feature with ID, URL, role, release (MVP/P2/P3), status, owner and
ideal features, so progress can be filtered in a spreadsheet.
```

```prompt
D17 — docs/api.md
API reference skeleton: base URL, authentication, scopes, rate limits, errors, paging, versioning, and one
section per planned endpoint (method, scope, parameters, response example, errors). Mark planned ones clearly.
```

```prompt
D18 — docs/api-guide.md
Developer and business guide: concepts, quick start, webhooks and signature checks, reference clients in PHP,
JavaScript and Python, CI and integration recipes, use cases for developers and businesses, security, business
terms, roadmap and troubleshooting.
```

```prompt
D19 — docs/ai-integration.md
Proposed AI features per module with value, risk and phase; architecture (internal gateway to self-hosted models, prompts, retrieval,
safety, quotas, metering, evaluation); guardrails; children's rules; cost controls; evaluation thresholds; roadmap.
```

```prompt
D20 — docs/tdd-guide.md and docs/qa-guide.md
TDD recipes with a worked example; QA: quality bar, environments, automated checks, module × role matrix,
security, money, privacy, accessibility, mobile, bug template, regression pack and release checklist.
```

```prompt
D21 — docs/accessibility.md and docs/security.md
Accessibility: WCAG 2.2 AA targets, how to test, known gaps. Security: threat model, controls per OWASP area,
secrets handling, dependency updates, incident response steps, and the security review checklist.
```

```prompt
D22 — docs/deployment.md, docs/cpanel-guide.md, docs/cpanel-vps-setup-guide.md
Every hosting option (Docker, VPS, cPanel, cloud): install, configure, migrate, seed, cron jobs, email, SSL,
smoke tests, upgrades and rollback, with copy-paste commands.
```

```prompt
D23 — docs/devops-guide.md, docs/devops-roadmap.md, docs/cicd-guide.md
Infrastructure as code, monitoring and alerts, backups and restore tests, SLOs, runbooks for the top incidents,
branches and pull requests, CI checks, release tagging and auto-deploy.
```

```prompt
D24 — docs/user-guide.md
Quick guides for every user type, features in the order they meet them, with "✅ built / 🚧 coming" markers and
a shareable short box per role.
```

```prompt
D25 — docs/launch-checklist.md and docs/remaining-work.md
What must be true before charging customers (money, security, legal, content, operations, support), and the
open work per stakeholder with priority (P0–P2) and status.
```

```prompt
D26 — docs/business-plan.md (+ Word)
Business plan, financial plan (assumptions, three scenarios, cash flow, funding need, unit economics) and
marketing plan (positioning, personas, channels, 90-day launch, funnel, budget). Build the Word file with
scripts/md-to-docx.js. Then run the business guide's BZ01–BZ10 (docs/new-saas-business-guide.md, Part 16) so
the business docs in docs/business/ exist from day one.
```

```prompt
D27 — docs/ceo-roadmap.md (+ Word)
Five-year roadmap, operating rhythm, decision workflow, delegation levels with or without supervision mapped to
roles, spending limits, hiring triggers, governance, profit approaches, metrics, risks and playbooks, first 100 days.
```

```prompt
D28 — docs/saas-review.md and docs/project-rating.md
Honest product and market review and a rating against standard and exceptional projects: built vs proven,
readiness by layer, launch phases.
```

```prompt
D29 — docs/prompts.md and docs/prompt-feedback.md (hooks)
Set up the hooks: every prompt is appended to docs/prompts.md (numbered, dated, word for word) and the final
reply to docs/prompt-feedback.md under the same number. Test both scripts.
```

```prompt
D30 — docs/decisions/ADR-000-template.md and docs/changelog.md
Create the ADR template (8.5) and write ADR-001 (stack), ADR-002 (payments), ADR-003 (self-hosted AI models). Start
docs/changelog.md with "Unreleased".
```

### 5.4 Track 2: all public frontend pages (F01–F25)

Every page prompt follows the page spec (8.3): URL, file, who can open it, sections top to bottom, components, data, actions, empty and error states, mobile and accessibility notes, tests. Pages are server-rendered, use only the design system, and have no inline scripts or styles.

```prompt
F01 — Layout and design system
Build templates/header.php (logo, main menu {{MODULES}} as a "Products" menu, Pricing, For {{SEGMENT_PAGES}},
Log in, Start free), templates/footer.php (product, company, help, legal links, social, language and currency),
cookie notice, and public/assets/css with the design tokens and every component from
docs/brand-and-design-system.md. Add a component gallery page for staff (/admin/ui).
```

```prompt
F02 — Home page (/)
Sections: hero (promise, two calls to action, product preview), trust strip (schools, partners, numbers only if
true), module cards ({{MODULES}}), value pathways, how it works in 3 steps, audience blocks (learners, parents,
educators, schools), pricing preview, testimonials (real only), FAQ, final call to action. Signed-in visitors
see a "Continue" button to their dashboard.
```

```prompt
F03–F08 — One landing page per module (/{{module-slug}}), run once per module {{MODULE_1}}…{{MODULE_6}}
Sections: hero with the module promise and the age or audience range, what you get (features), how it works
(steps), a sample (lesson, question, puzzle or tool preview), outcomes (badges, certificates, readiness), which
plans include it, safety notes for children, FAQ, call to action. Link the module's value pathway.
```

```prompt
F09 — Pricing (/pricing)
Tabs: Individuals and families, Teachers, Schools. Plan cards with prices in {{MARKETS}} currencies (IQSkool: the individual and bulk plans in Part 3.5) (currency
toggle), monthly/annual switch, what each plan adds per module, comparison table, school quote form, FAQ about
billing, refunds and cancellations. Prices come from the database, never hard-coded.
```

```prompt
F10 — How it works (/how-it-works)
The journey for each audience in steps, with screenshots, what is free, how progress and safety work, and
calls to action per audience.
```

```prompt
F11 — Audience pages ({{SEGMENT_PAGES}}: /parents, /schools, /teachers)
Each: the audience's problems, how {{SAAS_NAME}} solves them, features that matter to them, proof, pricing for
them, onboarding steps, FAQ and a form (school demo request, teacher sign-up).
```

```prompt
F12 — About (/about) and Careers (/careers)
Mission, story, team, values, partners, press; careers with open roles (from the database) and how to apply.
```

```prompt
F13 — Contact and sales (/contact)
Contact options, sales form (organisation, role, size, need), support link, office hours, response time,
WhatsApp link; spam protection without inline scripts.
```

```prompt
F14 — Help centre (/help, /help/article?slug=)
Search, categories, popular articles, article page with related articles and "Was this helpful?", contact support.
```

```prompt
F15 — Blog (/blog, /blog/post?slug=)
List with categories and search, post page with author, reading time, share links and related posts; RSS.
```

```prompt
F16 — Events and competitions ({{EVENTS_MODULE}}: /olympiad, /olympiad/event?slug=)
Upcoming events with dates, levels, fees, sponsors and rules; event page with rounds, syllabus, sample paper,
how to enter (individual or school), prizes, results when published.
```

```prompt
F17 — Public leaderboards and results (/leaderboard)
Leaderboards for games and competitions with filters (level, age band, school); display names only, never
children's full names or photos; opt-out respected.
```

```prompt
F18 — Certificate verification (/verify-certificate)
Enter a code; show genuine/not found, holder display name, achievement, date, issuer, and identity or school
verification status without personal data.
```

```prompt
F19 — Legal pages (/terms, /privacy, /cookies, /children-privacy, /refunds, /acceptable-use)
Plain-language summaries at the top, full text below, version and date; children's privacy page written for
parents; link from footer and sign-up.
```

```prompt
F20 — Authentication pages (/register, /login, /forgot-password, /reset-password, /verify-email, /parent-consent)
Register with role choice (learner 13+, parent, teacher, school), age gate (under 13 → parent flow), email
verification, sign-in with email code option, password reset, and the parent consent page for child accounts.
```

```prompt
F21 — Search (/search)
Site search across modules, help articles and blog with grouped results and filters; no personal data in results.
```

```prompt
F22 — Status and changelog (/status, /changelog)
Service status per component with incident history; changelog by release with plain-language notes.
```

```prompt
F23 — Error pages (404, 403, 419, 500, 503 maintenance)
Friendly, branded, helpful links, no technical details; tests for each status.
```

```prompt
F24 — SEO and sharing
Titles and descriptions per page, Open Graph and social images, canonical URLs, sitemap.xml, robots.txt,
structured data (Organization, Course, Event, FAQ), clean URLs.
```

```prompt
F25 — Frontend quality pass
Run accessibility checks (labels, contrast, focus, headings), mobile checks at 360/768/1280 px, performance
(images, caching, no blocking scripts) and broken-link checks on every public page; fix all issues; take
screenshots of each page for the docs.
```

### 5.5 Track 3: backend initial pages (B01–B20) and API (A01–A10)

```prompt
B01 — Auth handlers and sessions
Handlers for register, login (password and email code), logout, verification, password reset, two-factor for
staff, parent-created child accounts and consent records; secure sessions, rate limits, audit log entries.
```

```prompt
B02 — Dashboard shell
templates/dashboard-header.php, sidebar (per role, grouped, collapsible, short labels), top bar (home, search,
notifications, messages, user menu), breadcrumbs, flash messages and the "Back to site" link. Role menus are
data (one array per role), not repeated markup.
```

```prompt
B03 — Account pages (/account/*)
Profile, settings (password, email, two-factor), notifications, messages, billing (plans, invoices, payment
history), privacy (download data, delete request, consents), achievements (badges, certificates), sessions and
devices, API tokens (for adults only).
```

```prompt
B04 — Learner dashboard (/dashboard/student, simplified for {{ROLE_LEARNER}} under 13)
Today's plan, continue where you left off per module, streaks, badges, upcoming events, safe notifications;
large tap targets and simple language for the junior view.
```

```prompt
B05 — Guardian dashboard (/dashboard/parent)
Link or create child accounts, consent management, each child's progress per module, weekly report, screen-time
and spending limits, approve friends and events, billing for the family.
```

```prompt
B06 — Educator dashboard (/dashboard/teacher)
Classes, invite students (school-verified), lesson planner, assignments and quizzes, gradebook, class analytics,
CPD progress, messages to the school and parents.
```

```prompt
B07 — Organisation dashboard (/dashboard/school)
School profile and verification, seats and licences, teachers and classes, learner roster import (CSV), reports
by class and subject, olympiad entries, billing and invoices.
```

```prompt
B08 — Other role dashboards ({{ROLE_EXTRA}})
Tutor (sessions, reviews, earnings), judge (assigned papers, marking, appeals), creator (drafts, review status,
sales), sponsor (funded seats and prizes, impact report). Each with its own sidebar and empty states.
```

```prompt
B09 — Module workspace pages, run once per module {{MODULE_1}}…{{MODULE_6}}
The learner (and teacher) pages of the module from docs/workflows.md: catalogue inside the dashboard, item page
(lesson, mock, game, event), attempt/submit handler, results and feedback, progress record, certificate or badge
when earned. Respect plan limits and feature switches.
```

```prompt
B10 — Admin console (/dashboard/admin, /admin/*)
Overview (key numbers, queues, alerts), users and roles, schools and verification, content management per module
(create, edit, review, publish, hide), orders and finance, coupons, site pages and feature switches with
dependencies and early access, settings, audit log, previews of every role.
```

```prompt
B11 — Second admin (growth and partners) and management views
Dashboards for partners, sponsors, institutions, community and compliance, with owner-scoped data and
platform-wide views for admins; two dropdowns; every action audited.
```

```prompt
B12 — Support desk
Tickets (create, assign, reply, close), customer lookup, refunds within limits, help articles management, canned
replies, safeguarding escalation, satisfaction score.
```

```prompt
B13 — Notifications and messaging
In-app notifications, email and SMS templates, queue and retries, preferences per user, unsubscribe links,
parent copies for child notifications.
```

```prompt
B14 — Cart, checkout and payments
Cart, checkout with {{PAYMENTS}}, webhook (exactly-once fulfilment), invoices, refunds, renewals and reminders,
family and school seats, sponsor-funded seats, coupons; ledger checks.
```

```prompt
B15 — Safeguarding queue (/admin/safeguarding)
Reports from users and filters, triage, actions (hide, warn, suspend, escalate), notes, response timers, audit.
```

```prompt
B16 — Reports and analytics
Admin reports (sign-ups, activation, retention, revenue, module usage, learning outcomes), school and parent
reports, CSV exports, privacy-friendly event tracking.
```

```prompt
B17 — Feature switches and demo pipeline
Every module behind a switch with dependencies and early-access grants; a demo pipeline page that runs one item
of each module end to end for a demo account before each release.
```

```prompt
B18 — Background jobs and cron
Queue worker, email/SMS sender, renewals, reminders, leaderboard sync, report generation, backups trigger, data
retention cleanup; each listed in deployment.md with its schedule.
```

```prompt
B19 — Seeds and demo data
Reference data (subjects, exams, levels, age bands, plans) and demo data per role and module so every dashboard
shows realistic content locally and on staging; demo logins in README.
```

```prompt
B20 — Backend quality pass
Feature tests for every dashboard and handler per role (allowed and denied), money flows, consent rules and
feature switches; static analysis; screenshots of each dashboard; update user-guide, workflows and QA rows.
```

```prompt
A01 — API foundation (/api/v1/)
Token model (personal and app tokens, hashed, prefix, expiry), scopes, authentication helper, JSON responses
and stable error codes, paging, rate limits with Retry-After, request logging without secrets, idempotency keys
for writes, CORS rules (none by default).
```

```prompt
A02 — Auth API for apps
POST /register, /login (with email code or 2FA), /logout, /forgot-password, /resend-verification; app tokens per
device with 90-day expiry; no child self-registration through the API.
```

```prompt
A03 — Me and account endpoints
GET /me (profile, plan, progress summary), GET /me/certificates, GET /me/notifications; for guardians
GET /children and GET /children/{id}/progress with the child-link check.
```

```prompt
A04 — Catalogue endpoints per module
GET /{{module-slug}}/items (paged, filters by level, subject, age band) and GET /{{module-slug}}/items/{id};
public information only.
```

```prompt
A05 — Progress and results endpoints
GET /progress?module= for the token owner (or a linked child), GET /results/{attempt}; read-only.
```

```prompt
A06 — Events and competitions endpoints ({{EVENTS_MODULE}})
GET /events, GET /events/{id}, POST /events/{id}/entries (school tokens, idempotency key), GET /events/{id}/results.
```

```prompt
A07 — Organisation endpoints
For school tokens: GET /org/classes, GET /org/learners (pseudonymised), GET /org/reports, POST /org/learners
(CSV-equivalent import with validation and idempotency).
```

```prompt
A08 — Webhooks out
Event catalogue (order.paid, user.registered, certificate.issued, event.result_published, …), subscription
management, signed deliveries (HMAC-SHA256), retries with back-off, delivery log and replay.
```

```prompt
A09 — Developer portal (/developers)
Public pages: overview, quick start, authentication, endpoint reference (from docs/api.md), webhooks, client
libraries, changelog and status; token management link for signed-in adults.
```

```prompt
A10 — API quality pass
Feature tests for every endpoint, scope, error code, rate limit, paging and idempotency; an OpenAPI 3.1 file
generated or written and validated; update docs/api.md and docs/api-guide.md.
```

**Phase prompts.** P0–P4 below are one-step summaries of Tracks 1–3 (use them for a quick first pass, or skip them when you ran the tracks); P5–P14 cover the cross-cutting work after the tracks; P15–P20 complete the production areas in Part 12.

### 5.6 P0. Bootstrap the doc system

```prompt
You are the lead engineer for {{SAAS_NAME}}, a {{DOMAIN}} SaaS for {{MARKETS}}.
Using docs/product-brief.md, create the complete documentation structure in docs/ exactly as listed in the
"New SaaS Doc Guide" Part 1.2. For each file write: title, owner, last-reviewed date, purpose, and a filled first
version where the brief gives enough information (product, roles, value pathways, brand, safeguarding, business
plan outline). Create scaffold.py with the full folder/file tree by phase (MVP, P2, P3, P4) and generate
docs/file-structure.md and docs/dev-stages.md from it. Add README.md with the doc index.
Install hooks that log every prompt to docs/prompts.md and every final reply to docs/prompt-feedback.md.
```

### 5.7 P1. System design and data model

```prompt
Write docs/system-design.md for {{SAAS_NAME}}: functional and non-functional requirements, modules {{MODULES}},
roles {{ROLES}}, architecture ({{STACK}}), request lifecycle, data model (every table with columns, keys, indexes,
foreign keys), money flows ({{PAYMENTS}}, ledger, refunds), notifications, search, files, security model,
privacy and children's data, scaling and caching, observability, and the risks. Then write migrations 001–0NN
for the foundation tables (users, roles, sessions, consents, settings, audit_logs, notifications) and the
docs/database.md conventions. Seed reference data separately from demo data.
```

### 5.8 P2. Frontend: public site and design system

```prompt
Build the public frontend for {{SAAS_NAME}} following docs/brand-and-design-system.md:
1) layout (header with module menu, footer, cookie notice), design tokens and components (buttons, cards,
   tables, forms, badges, tabs, modals) in public/assets/css; no inline styles or scripts;
2) pages: home (hero, module cards, value pathways, pricing preview, trust, FAQ), one landing page per module
   ({{MODULES}}), pricing (individual / family / school tabs), how it works, about, contact, help centre,
   legal (terms, privacy, cookies, children's privacy), login/register;
3) every page responsive (360px to 1440px), WCAG 2.2 AA (contrast, labels, focus, keyboard), fast (no blocking
   scripts). Add each URL to the sitemap in docs/workflows.md and a row to docs/page-features.md (generated).
Feature-test every page for 200, title, main sections and no PHP warnings. Take screenshots of each page.
```

### 5.9 P3. Backend: auth, roles and dashboards

```prompt
Implement authentication (register, email verification, sign-in, email code, 2FA for staff, password reset,
social sign-in optional), the roles in docs/roles.md and one dashboard per role with its sidebar, top bar,
user menu and inner pages. For learners under 13, accounts are created and controlled by a parent or school
(docs/safeguarding-and-child-safety.md). Add the admin console (users, roles, settings, audit log, previews of
every role) and a second admin for growth and partners if the brief needs it. Feature-test every dashboard
for each role, including access denied for the wrong role.
```

### 5.10 P4. Module engines (one prompt per module)

```prompt
Build the {{MODULE}} module of {{SAAS_NAME}} end to end:
- data: migrations and seeds (reference + demo);
- functions: includes/{{module}}_functions.php with unit tests;
- learner/parent/teacher/admin pages and handlers, with the workflow in docs/workflows.md (start to finish);
- progress, certificates or badges where the module leads to them (docs/value-pathways.md);
- admin content management (create, edit, review, publish, hide) and the learning-admin queue;
- feature switch entry (SITE_FEATURES) so the module can be hidden and given early access;
- notifications and analytics events; safeguarding checks for any user-to-user interaction.
Update user-guide.md, workflows.md, qa-guide.md (regression rows), build-guide.md and README.
```

### 5.11 P5. Payments, plans and billing

```prompt
Implement plans and prices from docs/product-brief.md in {{MARKETS}} currencies with {{PAYMENTS}}: cart,
checkout, webhook verification (exactly-once fulfilment), double-entry ledger, VAT invoices and credit notes,
refunds, renewals with reminders, family and school seats, coupons and sponsor-funded seats. Tests must cover
paid, failed, duplicate webhook, refund and renewal. Document in build-guide.md and launch-checklist.md.
```

### 5.12 P6. API, webhooks and developer docs

```prompt
Add a versioned REST API (/api/v1/) for {{SAAS_NAME}}: personal and app tokens with scopes, rate limits, JSON
errors with stable codes, pagination, idempotency keys for writes, signed outgoing webhooks, an auth API for
mobile apps, and endpoints for each module's read data (and write data where the brief needs it). Shape every
response through api_* functions (never return raw rows). Write docs/api.md (reference) and docs/api-guide.md
(developer guide with use cases, SDK snippets in PHP, JavaScript and Python, security and business
considerations). Feature-test every endpoint, scope and error.
```

### 5.13 P7. AI integration

```prompt
Write docs/ai-integration.md and implement the AI features the brief marks for version 1 (for IQSkool: homework
helper with Socratic hints, lesson and quiz generator for teachers, ExamPrep explanations and readiness
coaching). Use only self-hosted open-weight models through the internal AI gateway (config/ai.php points to internal
endpoints only; no third-party AI APIs), server-side calls only, prompt templates in files, input and
output safety filters, age-appropriate policies, no training on children's data, per-user and per-plan quotas,
cost logging, human review for anything graded, and an evaluation set with pass thresholds run in CI.
```

### 5.14 P8. Admin, progressive release and support

```prompt
Add module feature switches with dependencies and admin-granted early access, the launch board, support desk
(tickets, customer lookup, refunds), broadcasts, status page and changelog, data requests (export, delete),
safeguarding reports queue, and the demo pipeline that tests each module end to end for a demo account.
```

### 5.15 P9. Quality, accessibility and security

```prompt
Write docs/qa-guide.md (quality bar, module and role matrices, regression pack) and docs/security.md (threat model,
controls). Add browser end-to-end tests for the money and trust journeys, accessibility checks for every page,
load tests for the busiest pages, and a security review checklist (OWASP ASVS level 2). Fix everything found.
```

### 5.16 P10. DevOps and deployment

```prompt
Write deployment.md, devops-guide.md, cicd-guide.md and the hosting guides. Provide Docker for local work,
Terraform and Ansible for servers, CI (lint, static analysis, tests, docs drift check), staging and production,
nightly off-site backups with monthly restore tests, monitoring and alerts, a status page, and runbooks for
the top 10 incidents. Add every cron job to deployment.md.
```

### 5.17 P11. Documentation refresh

```prompt
Measure the current facts (pages, tables, tests, roles, modules) and update every doc in docs/ and the README so
nothing is out of date. Regenerate all generated docs. Add any missing doc from the New SaaS Doc Guide Part 1.2.
```

### 5.18 P12. Launch readiness

```prompt
Write docs/launch-checklist.md and docs/remaining-work.md. Rate the project honestly (docs/project-rating.md):
built vs proven, readiness by layer, launch phases, and what is not code (legal, payments live, content review,
people). Produce the plan to reach a paid pilot.
```

### 5.19 P13. Business documents

```prompt
Write the business plan, financial plan (3 scenarios, cash flow, funding need, unit economics) and marketing
plan (docs/business-plan.md + Word), then the CEO roadmap for years 1–5 with operating rhythm, delegation with
or without supervision, controls, hiring triggers and risks (docs/ceo-roadmap.md + Word). For the full business
system (every department's playbook, finance, legal, people, risk, board) run BZ11–BZ45 from
docs/new-saas-business-guide.md.
```

### 5.20 P14. Continuous improvement (repeat)

```prompt
Read docs/remaining-work.md, the latest metrics and customer feedback. Propose the next 3 changes with the
highest value for the lowest risk, build them with tests and docs, and report what changed and what remains.
```

### 5.21 P15. Release management, environments and team workflow

```prompt
Write docs/release-management.md and set it up in the repo: environments (local, CI, staging, production) with
what differs; branch and pull request rules (short-lived branches, required checks, one reviewer, PR template with
"docs updated" and "tests" boxes); semantic versioning and the release train (weekly); release checklist; feature
switches for unfinished work; database migrations that are backwards-compatible (expand, migrate, contract);
rollback steps; release freeze windows for {{BUSY_SEASONS}} (IQSkool: exam weeks); changelog and in-app release
notes. Add the PR template and a CI check that fails when a migration is edited after release.
Done when: a release and a rollback have both been rehearsed on staging and recorded.
```

### 5.22 P16. Observability, SLOs and incident management

```prompt
Write docs/observability.md and docs/runbooks/: define SLOs per user journey (sign-in, learn, pay, API) with error
budgets; structured logs with request IDs; error tracking; uptime checks; business alerts (payments failing, sign-ups
drop, queue backlog, AI cost spike); dashboards for engineering and leadership; on-call rota and paging rules;
incident severity aligned with the business guide (11.2); status page updates; blameless postmortem template.
Write one runbook per alert (what it means, how to check, how to fix, who to call).
Done when: every alert links to a runbook, a test alert reaches the on-call person in under 10 minutes, and a
mock incident has been run end to end.
```

### 5.23 P17. Privacy engineering and the data lifecycle

```prompt
Write docs/privacy-engineering.md and build the controls: a data inventory generated from the schema (personal
fields tagged), retention rules enforced by a scheduled job, self-service data export (machine-readable) and account
deletion with a grace period, consent records with version and time (parental consent for minors), audit log of
staff access to personal data, admin impersonation only with a reason and logged, pseudonymised analytics, and a
DPIA checklist for new features. Add tests for export, deletion and retention.
Done when: a test user can export and delete their data end to end, and the inventory matches the schema in CI.
```

### 5.24 P18. Billing engineering and revenue data

```prompt
Write docs/billing.md and harden billing for {{PAYMENTS}}: plan catalogue in config; subscriptions (monthly, yearly,
termly), trials, upgrades and downgrades with proration rules, seat-based billing for organisations, coupons with
expiry, dunning (retry schedule, reminders, grace period, suspension), invoices and receipts with tax (VAT), credit
notes and refunds with approval, webhook handling that is signed, idempotent and replay-safe, a double-entry ledger
for every money movement, and daily reconciliation against the provider. Export MRR movements (new, expansion,
contraction, churn) for Finance using the business guide metric definitions (Part 6).
Done when: every billing path has a feature test, reconciliation shows zero differences on staging, and Finance
signs off the MRR report.
```

### 5.25 P19. Analytics instrumentation and experiments

```prompt
Write docs/tracking-plan.md and instrument the product: event naming (object_action), required properties, the
activation event and North Star from the business brief, funnels per segment, server-side events for money and
learning outcomes, no personal data or children's data sent to third parties, consent respected; build the
leadership KPI dashboard and the per-module dashboards; add an experiments table (hypothesis, metric, variants,
sample size, start/end, result) and a simple feature-switch-based A/B helper.
Done when: every KPI in the business guide's KPI tree can be produced from the data without manual work.
```

### 5.26 P20. Scale, performance, localisation, mobile and cost

```prompt
Prepare {{SAAS_NAME}} for growth: load-test the top 5 journeys at 3× expected peak and fix the bottlenecks
(indexes, caching, queues for slow work, pagination); set performance budgets (core pages under 1 second server
time, Core Web Vitals green); make the app installable as a PWA with offline lesson packs and a low-data mode;
add localisation (translation files, languages {{LANGUAGES}}, currency and date formats); write docs/integrations.md
for SSO (Google, Microsoft), class rostering and LMS links (LTI); and write docs/cost-and-capacity.md with cost per
active user (hosting, AI, email/SMS, payments) and alerts when it rises.
Done when: load-test results, Web Vitals and cost per user are recorded in the docs and within budget.
```

## Part 6. IQSkool module specifications (ready for the P4 prompts)

### 6.1 TechKids

| Area | Specification |
|---|---|
| Pages | `/techkids` (public), `/learn/techkids`, `/learn/techkids/project`, `/parent/techkids` |
| Data | `tk_tracks`, `tk_levels`, `tk_lessons`, `tk_projects`, `tk_submissions`, `tk_badges`, `tk_progress` |
| Workflow | Choose age band → lesson → build in the sandbox (blocks or Python) → submit project → auto-check + mentor review → badge → showcase (visible to family and school only) |
| Safety | No public showcase for under-13s; projects visible to parent and school only; no free-text chat |
| API | `GET /api/v1/techkids/tracks`, `GET /api/v1/techkids/progress?child=` (parent token) |

### 6.2 StudyMate

| Area | Specification |
|---|---|
| Pages | `/studymate`, `/learn/studymate`, `/learn/studymate/plan`, `/learn/studymate/helper` |
| Data | `sm_subjects`, `sm_topics`, `sm_notes`, `sm_questions`, `sm_plans`, `sm_sessions`, `sm_streaks` |
| Workflow | Pick class and subjects → weekly plan → daily session (notes + questions) → homework helper gives hints, not answers → weekly parent summary |
| AI | Socratic hint mode by default; full worked solutions only after an attempt; topic-restricted; logged for parent review |

### 6.3 ExamPrep

| Area | Specification |
|---|---|
| Pages | `/examprep`, `/learn/examprep`, `/learn/examprep/mock`, `/learn/examprep/report` |
| Data | `ep_exams`, `ep_subjects`, `ep_questions` (with source and licence), `ep_mocks`, `ep_attempts`, `ep_answers`, `ep_readiness` |
| Workflow | Choose exam and date → diagnostic → plan → timed mock (CBT mode) → topic analytics → readiness score → tutor review (paid plans) |
| Content | Past questions only where the licence allows; otherwise original questions written to the syllabus |

### 6.4 MindGames

| Area | Specification |
|---|---|
| Pages | `/mindgames`, `/play/chess`, `/play/words`, `/play/sudoku`, `/play/puzzles`, `/play/leagues` |
| Data | `mg_games`, `mg_matches`, `mg_moves`, `mg_puzzles`, `mg_ratings`, `mg_leagues`, `mg_friendships` |
| Workflow | Daily puzzle → play vs computer → rated games with approved friends or classmates → leagues → Olympiad qualifier |
| Safety | Friends only by parent or school approval; preset messages only (no free chat) for under-16s; fair-play checks |
| Rule | Original word-tile game with its own name and rules; open-source chess engine with a compatible licence |

### 6.5 Olympiad

| Area | Specification |
|---|---|
| Pages | `/olympiad`, `/olympiad/event`, `/learn/olympiad`, `/judge/olympiad`, `/school/olympiad`, `/sponsor/olympiad` |
| Data | `ol_events`, `ol_rounds`, `ol_entries`, `ol_papers`, `ol_attempts`, `ol_marks`, `ol_rankings`, `ol_prizes` |
| Workflow | Event published → schools and students enter (paid or sponsored) → qualifier round (secure exam mode) → marking (auto + judges) → appeals → rankings → finals → certificates and prizes |
| Integrity | Question randomisation, time windows, focus loss logging, identity check by school, judge double-marking for open answers |

### 6.6 EdNet

| Area | Specification |
|---|---|
| Pages | `/ednet`, `/teach`, `/teach/planner`, `/teach/classes`, `/teach/gradebook`, `/teach/ai`, `/teach/cpd`, `/teach/community`, `/school` |
| Data | `en_classes`, `en_enrolments`, `en_lessons`, `en_plans`, `en_assessments`, `en_grades`, `en_cpd`, `en_posts`, `en_resources` |
| Workflow | Teacher creates class → invites students (school-verified) → plans lessons (AI-assisted) → sets quizzes → gradebook → reports to parents and school → CPD hours and certificate |
| Productivity | AI lesson plan, quiz and rubric generator with teacher approval; reusable templates; bulk marking for objective questions |

## Part 7. Premium professional SaaS: extra parts every new SaaS should include

### 7.1 Safeguarding and children's data (critical for EdTech)

| Requirement | How |
|---|---|
| Parental consent for under-13s (and per local law) | Parent creates or approves the child account; consent recorded with time and version |
| Data minimisation | No public profiles, no precise location, no photos of children by default; pseudonymous display names |
| Communication | No private messaging between unrelated users; preset messages for games; teacher messages visible to the school |
| Moderation | Filters on all text; report button everywhere; safeguarding queue answered within 24 hours |
| Staff | Background-checked staff and tutors; safeguarding officer named; training recorded |
| Laws to check | Nigeria Data Protection Act 2023, GDPR (Article 8) and UK Age Appropriate Design Code, COPPA in the US |
| AI | No training on children's data; age-appropriate prompts; human review for anything graded |

### 7.2 Brand and design system

| Token | IQSkool example |
|---|---|
| Primary | Deep blue `#1E3A8A` |
| Accent | Sunshine `#F59E0B` |
| Success / warning / danger | `#16A34A` / `#D97706` / `#DC2626` |
| Fonts | Headings: Nunito or Poppins (rounded, friendly); body: Inter |
| Tone | Encouraging, simple, never shaming; reading age 9 for learner screens |
| Components | Buttons, cards, progress rings, badges, tabs, steppers, tables, modals, toasts, empty states |

### 7.3 Further premium practices

| Area | Practice |
|---|---|
| Accessibility | WCAG 2.2 AA, keyboard paths, captions, dyslexia-friendly font option, text size controls |
| Performance | Pages under 1 second on 3G-class networks for core screens; images lazy-loaded; caching |
| Offline and low data | Download lessons and practice sets; sync later; light mode for low-end phones |
| Localisation | English first, then Yoruba, Hausa, Igbo, French; currencies ₦ and $ |
| Observability | Error tracking, uptime checks, business metrics dashboard, audit logs |
| Feature switches | Every module behind a switch, with dependencies and early access for pilots |
| Trust | Public status page, changelog, security page, privacy centre, certificates anyone can verify |
| Support | Help centre, in-app support, response targets, parent and school onboarding guides |
| Analytics | Privacy-friendly event tracking; cohort retention; learning outcomes, not only usage |
| Governance | Two-admin model, four-eyes on money and data, quarterly access reviews |
| Docs and history | Every prompt and reply logged; ADRs for big decisions; generated docs checked in CI |

## Part 8. Templates

### 8.1 Doc header

```text
# {{Doc title}}
Owner: {{name/role}} · Last reviewed: {{date}} · Status: Draft | Current | Superseded
Purpose: one sentence. Related: links to the 2–4 closest docs.
```

### 8.2 Module spec

```text
## {{Module}}
Job to be done · Users and roles · Pages (public, dashboard, admin) · Data (tables) · Workflow (steps, who acts,
what is notified) · Rules (access by plan and role, limits) · Safety · API · Analytics events · Tests · Open questions
```

### 8.3 Page spec

```text
URL · Who can open it · Purpose · Sections (top to bottom) · Components · Actions (handler, validation, result)
· Empty and error states · Mobile notes · Accessibility notes · Tests
```

### 8.4 API endpoint spec

```text
METHOD /api/v1/{{path}} · Scope · Query/body parameters (type, required, limits) · Response example ·
Errors (status, code, when) · Rate limit · Idempotency · Pagination · Webhook events emitted · Tests
```

### 8.5 Architecture decision record (ADR)

```text
ADR-NNN: {{title}} · Date · Status (proposed/accepted/superseded) · Context · Decision · Options considered ·
Consequences (good, bad) · Follow-up
```

### 8.6 Release notes entry

```text
{{version}} · {{date}} · New (for whom, where) · Improved · Fixed · Known issues · Docs updated
```

## Part 9. Definition of done and quality gates

| Gate | Check |
|---|---|
| Code | Static analysis clean; code style fixed; no secrets; junior-readable |
| Tests | Unit + feature tests for every new function, page, handler and endpoint; full suite green |
| Security | CSRF, escaping, access checks, rate limits on new actions; reviewed for the OWASP top 10 |
| Children | Safeguarding checklist (7.1) passed for anything a learner can see |
| Accessibility | Labels, contrast, keyboard path, screen-reader names checked |
| Docs | README, user guide, workflows, QA rows and build guide updated; generated docs regenerated |
| Data | Migration numbered and reversible in plan; install/upgrade SQL regenerated; seeds split |
| Verification | Screenshots of new screens; end-to-end run of the touched workflow |
| Privacy | Personal fields tagged in the inventory; export and deletion still work; retention rules applied |
| Analytics | Events in the tracking plan fire with the right properties; KPIs unaffected or updated |
| Operations | Alerts and runbooks for new failure modes; cost per user checked for AI or messaging changes |
| Business | Support, CS, Sales and Marketing told (release notes); pricing book and legal pages updated if affected |
| Release | Changelog entry; feature switch set as agreed; launch board updated |

## Part 10. Automation that keeps the system honest

| Automation | What it does |
|---|---|
| Prompt-log hook | Appends every prompt, numbered and dated, to `docs/prompts.md` |
| Reply-log hook | Writes the final reply for each prompt to `docs/prompt-feedback.md` |
| Docs drift tests | Fail CI when page features, data dictionary, file structure or sitemap counts are out of date |
| `scripts/db-migrate.php` | Applies migrations and regenerates schema, install and upgrade SQL |
| `scripts/docs-pages.php`, `scripts/db-docs.php`, `scripts/docs-workflow.php` | Regenerate page features, data dictionary and workflow diagrams |
| `scripts/md-to-docx.js` | Builds the Word versions of business, roadmap and guide documents from Markdown |
| Demo pipeline | Admin page that runs each module end to end for a demo account before each release |
| Feature switches | Progressive release with dependencies and early access, so unfinished modules never show |

## Part 11. First 30 days for IQSkool using this guide

| Days | Run | Output |
|---|---|---|
| 1–4 | Track 1: D01–D30 | Every doc, the filled brief, scaffold and structure docs, hooks |
| 5–10 | Track 2: F01–F25 | Design system and every public page, tested and screenshotted |
| 11–20 | Track 3: B01–B20 (B09 for TechKids, StudyMate, ExamPrep and EdNet first) | Dashboards for every role, Wave 1 module workspaces, admin, support, payments shell |
| 21–23 | Track 3: A01–A10 | API foundation, auth API, read endpoints, webhooks, developer portal |
| 24–26 | P5 (payments), P7 (AI), P8 (admin and release) | Family, teacher and school plans live on staging; AI homework hints with guardrails; feature switches |
| 27–28 | P9, P10 | End-to-end, accessibility and security review; staging, backups, monitoring |
| 29–30 | P11, P12 | Docs refresh, launch checklist, pilot plan with 10 schools |

In the same 30 days the business team runs BZ01–BZ10 and the urgent department playbooks from the business guide (its Part 18.1 shows both tracks week by week). P15–P20 follow in days 31–60, before charging customers at scale.


## Part 12. Production areas every SaaS must complete

Tracks 1–3 and P0–P14 build the product. These areas turn it into a product that can be run safely for paying customers at scale. Each has a prompt (P15–P20), an owning department (business guide Part 5) and a doc.

### 12.1 Environments and release management (P15)

| Item | Standard |
|---|---|
| Environments | Local (seeded demo data), CI (fresh database per run), staging (copy of production config, fake payments and AI), production |
| Branches | Short-lived feature branches; main is always releasable; required checks before merge |
| Code review | One reviewer for normal changes, two for money, auth, security and data deletion; checklist in the PR template |
| Versioning | Semantic versions; tag every release; changelog entry in plain words |
| Migrations | Expand → migrate data → contract, so old and new code both work during a deploy; never edit an applied migration |
| Releases | Weekly train plus hotfixes; feature switches for unfinished work; freeze windows in busy seasons |
| Rollback | Previous release kept on the server; database changes reversible by plan; rehearsed each quarter |

### 12.2 Observability, SLOs and incidents (P16)

| Item | Standard |
|---|---|
| SLOs | Availability 99.9% monthly; core page server time p95 < 800 ms; payment success ≥ 98%; API error rate < 0.5% |
| Signals | Structured logs with request IDs; error tracking; uptime from two regions; queue and cron heartbeats; business alerts |
| On-call | Weekly rota; primary and secondary; paging only for user-facing impact; hand-over notes |
| Incidents | Severity from the business guide (11.2); incident channel; status page; postmortem within 5 days |
| Runbooks | One per alert and per routine task (restore, rotate keys, scale, block abuse) |

### 12.3 Security programme (secure development lifecycle)

| Stage | Practice |
|---|---|
| Design | Threat model for features that touch money, auth, children or personal data |
| Build | Standing rules (5.1); secrets in environment only; dependency pinning |
| Verify | Static analysis, dependency vulnerability scan in CI, security feature tests (CSRF, access, rate limits) |
| Release | Security review for high-risk changes; headers and CSP checked |
| Operate | Patching monthly (critical within 7 days); access reviews quarterly; pen test yearly; bug bounty or disclosure page |

### 12.4 Privacy engineering (P17)

Data inventory generated from the schema · retention jobs · self-service export and deletion · consent records (parental consent for minors) · staff access logging · impersonation with reason · pseudonymous analytics · DPIA for high-risk features · regional data location where the law requires it.

### 12.5 Billing engineering (P18)

Plan catalogue in config · subscriptions, trials, upgrades, downgrades and proration · seats for organisations · coupons · dunning and grace periods · invoices, receipts and VAT · refunds and credit notes with approval · signed, idempotent webhooks · double-entry ledger · daily reconciliation · MRR movement export for Finance.

### 12.6 Organisations and multi-tenancy

| Item | Standard |
|---|---|
| Model | Organisation (school) → sub-units (campus, class) → members with roles; a user can belong to several organisations |
| Isolation | Every query for organisation data filters by organisation ID in one helper; tests prove no cross-organisation leakage |
| Admin | Organisation admins manage seats, roles, rostering and billing; audit log visible to them |
| Data | Organisation-level export and deletion at contract end; data processing terms per organisation |

### 12.7 Notifications and deliverability

Email with SPF, DKIM and DMARC on the sending domain · separate streams for transactional and marketing mail · SMS and WhatsApp templates approved · user preferences per channel and type · quiet hours for children · bounce and complaint handling · every notification also visible in-app.

### 12.8 Analytics and experiments (P19)

Tracking plan · activation and North Star events · server-side events for money and outcomes · KPI dashboards · experiments table and feature-switch A/B helper · no personal or children's data to third-party tools.

### 12.9 Performance, scale and cost (P20)

| Item | Standard |
|---|---|
| Budgets | Server time p95 < 800 ms; Core Web Vitals green on mid-range phones; page weight < 1 MB for core pages |
| Scale | Indexes for every frequent query; caching for read-heavy pages; queues for email, reports and AI; pagination everywhere |
| Load tests | Top 5 journeys at 3× expected peak before each busy season |
| Cost | Cost per active user tracked monthly (hosting, AI, messaging, payments); alerts on spikes; AI usage limits per plan |

### 12.10 Localisation, accessibility and low-data use

Translation files from day one (no text in code) · languages added by a translation workflow with review · currency, date and number formats per locale · right-to-left ready layout if needed · WCAG 2.2 AA · PWA with offline packs and a low-data mode for emerging markets.

### 12.11 Integrations

Single sign-on (Google, Microsoft; SAML for large customers) · rostering (CSV import first, then standard APIs) · LMS links (LTI) · calendars · payment and messaging providers behind adapters · outbound webhooks and a public API with keys and scopes (Track 3 A01–A10).

### 12.12 Internal tools and support tooling

Admin console with search across users, organisations and payments · safe actions (resend, refund request, reset 2FA) with reasons and audit log · support view of a user's recent errors · content and moderation queues · feature switches · data fixes only through reviewed scripts, never by hand in production.

### 12.13 Maintenance and technical debt

Monthly dependency updates · runtime and database version plan (upgrade before end of life) · tech-debt list with cost of delay, 15–20% of each sprint · dead feature removal · docs drift tests (Part 10) · yearly architecture review.

### 12.14 What engineering gives each business department

| Department (business guide) | Engineering provides |
|---|---|
| Executive and board | KPI dashboard, uptime and security summary for the board pack |
| Product | Feature switches, analytics, experiment helper, release notes |
| Marketing | Fast public pages, SEO basics (titles, sitemap, structured data), referral and campaign tracking, consent banner |
| Sales | Demo environment with reset, pilot accounts that expire, quote-to-plan set-up |
| Customer success | Usage and health data per account, organisation admin tools, onboarding checklists in-app |
| Support | Admin console, safe actions, help-centre links in-app, status page |
| Content | Authoring and review workflow, item analytics, error reports |
| Trust and safety | Report buttons, moderation queues, filters, audit logs, sanctions |
| Finance | Ledger, invoices, reconciliation reports, MRR movements, VAT data |
| Legal and privacy | Consent records, export and deletion, data inventory, retention jobs |
| People and IT | SSO, access provisioning list, staff 2FA enforcement |
| Partnerships | Partner API keys, webhooks, co-branded pages, partner reports |


## Part 13. The whole SaaS on one page (both guides)

Tick every row before calling the SaaS "complete". Each row points to the guide part and prompt that produces it.

| # | Area | Product and engineering (this guide) | Business and operations (business guide) |
|---|---|---|---|
| 1 | Briefs | Product brief (Part 2, D02) | Business brief (Part 2, BZ01) |
| 2 | Strategy | System design, architecture (D04–D05) | Vision, market, business model, annual plan (BZ02–BZ05) |
| 3 | Organisation | Roles inside the product (D06) | Divisions, departments, decision rights, rhythm (BZ06–BZ08) |
| 4 | Measures | Tests, QA, SLOs (D20, P9, P16) | KPI tree and metrics handbook (BZ09, Part 6) |
| 5 | Front end | Public pages (F01–F25) | Messaging, ICP, launch plan (BZ35–BZ36) |
| 6 | Back end | Dashboards and modules (B01–B20, P4) | Department playbooks (BZ11–BZ30) |
| 7 | API and integrations | A01–A10, P6, Part 12.11 | Partnerships playbook (BZ27) |
| 8 | AI | P7, ai-integration.md | Responsible AI policy (Part 12), AI cost in the model (BZ31) |
| 9 | Money | Payments and billing (P5, P18) | Pricing book, financial model, budget, close (BZ31–BZ34) |
| 10 | Customers | Admin, support tools, in-app help (P8, Part 12.12) | Sales, CS and support playbooks (BZ37–BZ38) |
| 11 | Safety and privacy | Safeguarding (7.1), privacy engineering (P17) | Child safety policy, privacy programme (BZ22, BZ39) |
| 12 | Security | Secure SDLC (12.3), P9 | Security playbook and policies (BZ16, Part 12) |
| 13 | Operations | DevOps, observability, release management (P10, P15, P16) | Risk register, business continuity (BZ41) |
| 14 | People | Engineering playbook, on-call | Handbook, hiring plan, levels (BZ40) |
| 15 | Legal | Legal pages built and linked | Legal pack and compliance calendar (BZ39) |
| 16 | Data | Tracking plan, dashboards (P19) | Data playbook, MBR (BZ15, BZ44) |
| 17 | Scale | Performance, localisation, mobile, cost (P20) | Stage playbooks, country expansion (Part 14) |
| 18 | Launch | Technical launch checklist (P12) | Commercial launch gate (19.1) |
| 19 | Governance | ADRs, generated docs, prompt logs (Parts 8–10) | Decision records, board pack, investor updates (BZ42) |
| 20 | Renewal | Continuous improvement (P14) | Monthly review and yearly refresh (BZ44–BZ45) |

## Part 14. Prompt index (all prompts in both guides, in run order)

| Order | Prompts | Guide | Produces |
|---|---|---|---|
| 1 | BZ01 | Business | Business brief |
| 2 | D01–D30 | This guide, 5.3 | Every product and engineering doc |
| 3 | BZ02–BZ10 | Business, 16.2 | Strategy, organisation, rhythm, KPIs, policies |
| 4 | F01–F25 | This guide, 5.4 | Every public page |
| 5 | BZ31–BZ36 | Business, 16.4–16.5 | Model, budget, pricing, close, messaging, launch plan |
| 6 | B01–B20, A01–A10 | This guide, 5.5 | Backend pages and API |
| 7 | BZ37–BZ41 | Business, 16.5–16.6 | Sales, CS, support, legal, people, risk |
| 8 | P5–P14 | This guide, 5.11–5.20 | Payments, API docs, AI, admin, quality, DevOps, docs, launch, business docs, improvement |
| 9 | BZ11–BZ30 | Business, 16.3 | Department playbooks (start with the departments active at your stage) |
| 10 | P15–P20 | This guide, 5.21–5.26 | Release management, observability, privacy, billing, analytics, scale |
| 11 | BZ42–BZ43 | Business, 16.6 | Board pack, investor updates, data room |
| Monthly | BZ44, P14 | Both | Business review; next improvements |
| Yearly | BZ45 | Business | Full refresh of the business system |
