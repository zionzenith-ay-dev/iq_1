# IQSkool — Roles and Permissions

> Owner: Tech lead · Last reviewed: 2026-11-19 · Status: Current
> Purpose: every role, its home, what it can and can never do, and how it's granted. Related: [auth-guide.md](./auth-guide.md) · [API.md §4](./API.md) · roles, homes and menus: `config/dashboards.json` (read by `includes/dashboard_functions.php`) · a person's roles: `auth_user_roles()` in `includes/auth_functions.php`

## 1. Customer roles

| Role (`code`) | Who | Home | Can | Can never | Granted by |
|---|---|---|---|---|---|
| Learner, junior (`student_junior`) | Ages 5–12 | `/learn` (simplified by band) | Learn, play, compete in band; see own progress | Free-text chat; public profile; buy anything; change settings | Guardian or school creates the profile |
| Learner (`student`) | Ages 13–18 | `/learn` | Everything above + text chat where enabled, AI tutor if guardian allows, portfolio requests | See other learners' data; buy without a payer | Guardian, school, or self-registration at 13+ with consent rules |
| Guardian (`guardian`) | Parent or legal guardian | `/parent` | Add children, consent, pay, see progress and reports, set limits, approve portfolio/friends | See other families' children | Sign-up |
| Teacher (`teacher`) | Classroom teacher | `/teach` | Classes, assignments, results of own classes, EdNet tools, CPD | See learners outside own classes; change school billing | Sign-up or school invite |
| School admin (`school_admin`) | Owner, head, IT lead | `/school` | Seats, rosters, teachers, reports, billing, appraisal set-up, data exports | See households' private data beyond school consent | School verification by staff |
| Appraiser (`appraiser`) | Vice-principal, head of department | `/school/appraisal/*` | Run appraisal cycles and observations for assigned staff | See appraisals outside assignment | School admin |
| Tutor (`tutor`) | Verified external expert | `/tutor` (phase 4) | Listing, bookings, sessions, reviews, payouts | Contact learners outside booked sessions; private messages to minors | Verification pipeline (OPERATIONS.md P17) |
| Judge (`judge`) | Olympiad marker or invigilator | `/judge` | Mark assigned papers, handle appeals | See learner identities beyond what marking needs | Game master |
| Creator (`creator`) | Content contributor | `/creator` (phase 4) | Drafts, review status, sales | Publish without review | Staff |
| Sponsor (`sponsor`) | Company or foundation | `/sponsor` | Fund seats and prizes, see impact reports (aggregated) | See individual learner data | Staff |

## 2. Staff roles (2FA and IP allow-list required)

| Role | Can | Can never |
|---|---|---|
| `admin` | Users, organisations, settings, feature switches, audit log | Delete audit records |
| `content` | Author, review, publish content | Change prices |
| `game_master` | Contests, tournaments, integrity review | Change billing |
| `safeguarding` (DSL) | Safeguarding cases, evidence, escalation | Close a case without a recorded outcome |
| `support` | Tickets, customer lookup, refunds within limit | Read safeguarding cases; impersonate with write access |
| `finance` | Orders, refunds above limit, reconciliation, invoices | Change content |
| `ml` | AI deployments, prompts, evals | Read raw learner conversations except in the safety queue |

## 3. Permission matrix (✔ allowed · ◐ own/related only · — no)

| Area | Junior | Learner | Guardian | Teacher | School admin | Tutor | Staff |
|---|---|---|---|---|---|---|---|
| Learning content | ✔ | ✔ | preview | ✔ | preview | — | ✔ |
| Own progress | ◐ | ◐ | children ◐ | class ◐ | school ◐ | booked ◐ | ✔ (audited) |
| Billing | — | — | ✔ | own Teacher Pro | school ✔ | payouts ◐ | finance ✔ |
| Consent | — | — | ✔ | — | school-agent ◐ | — | view |
| Chat / community | presets | moderated (opt-in) | — | Ed-Connect | Ed-Connect | Ed-Connect | moderation |
| Appraisal | — | — | — | own ◐ | ✔ | — | — |
| Admin console | — | — | — | — | — | — | ✔ by role |

## 4. Rules

- Every check runs through `require_role()` and `can()` in `includes/authz_functions.php`: **role → relationship → entitlement → consent**.
- Wrong role → 403; not related → 404 (don't reveal existence).
- Demo logins exist **only** on local and staging (`database/seeds/demo/users_per_role.sql`); listed in README.
  - The one-click demo sign-in (`/dev/login`) accepts only `@demo.iqskool.com` accounts and demo children. It skips the password and staff 2FA but nothing else, so roles, relationships and consent still apply.
  - It is off in production whatever `DEMO_QUICK_LOGIN` says.
- Impersonation by staff is read-only, needs a reason and is audited.

## 4b. Default classes (IQSkool Academy)

Every learner is taught by someone:
- **A teacher of their own:** a learner in a school or club class, or joined to an eTutor educator, is taught by that person.
- **The Academy, otherwise:** any other learner, for example a family that buys a plan directly from `/pricing`, is in the IQSkool Academy class for their plan tier and StudyMate level, such as "IQSkool Pro · Middle School".
  - There are 12 classes: Free, Pro, Elite and Genius for Elementary, Middle School and High School.
- **The lead tutor:** set by `config app.lead_tutor_email`, the IQSkool lead tutor teaches every Academy class. They set assignments and see progress through the ordinary class tools (`/teach/classes`), so there are no separate Academy pages.
- **Moving between classes:** `class_default_sync()` does it.
  - It runs when a child is added, a plan is paid, or a learner joins or leaves an eTutor educator, and on the learner's home page.
  - Every night it runs for all learners, so a plan that ends moves the learner back to the Free class.
- **What the learner sees:** "Your class: … · your tutor is …, IQSkool lead tutor" on their home page.

## 5. Dashboards (built in step 0.8)

Every role has its own dashboard with a sidebar; the single source is [`config/dashboards.json`](../config/dashboards.json) (`includes/dashboard_functions.php` renders it; `scaffold.py` generates one page file per entry). People with more than one role switch with **Viewing as** in the sidebar. Account pages (`/account/*`, `/notifications`) are shared by every role; billing and app tokens are adults-only.

| Dashboard role | Home | Sidebar sections | Who |
|---|---|---|---|
| Learner | `/learn` | Overview · Learn (StudyMate, TechKids, ExamPrep, live lessons) · MindGames (games and the Olympiad) · Library | Learners 5–18 |
| Parent | `/parent` | Overview · Safety and control · Learning extras | Guardians |
| Teacher | `/teach` | Overview · Classroom · Plan and resources · Growth (EdNet) · Ed-Connect | Teachers |
| Tutor | `/tutor` | Overview · Marketplace · Teaching tools | Private tutors |
| School or club | `/school` | Overview · People · Programmes · Billing and data | School admins, club leads |
| Judge | `/judge` | Olympiad judging | Invited judges |
| Sponsor | `/sponsor` | Sponsorship | Invited sponsors |
| Author | `/author` | Overview · Curriculum · Publishing | Content authors (replaces `/creator` and `/admin/content/*`) |
| Game manager | `/game-manager` | Overview · MindGames · Olympiad | Staff (replaces `/admin/games`, `/admin/olympiad`, `/admin/quests`) |
| Exam manager | `/exam-manager` | Overview · ExamPrep | Staff (replaces `/admin/exams`) |
| Safeguarding | `/safeguarding` | Queue, reports, moderation, AI safety, consents, incidents | Staff (DSL team) |
| Support | `/support` | Tickets, user lookup, schools, help articles | Staff |
| Finance | `/finance` | Overview, orders, invoices, refunds, payouts, affiliates | Staff |
| Admin | `/admin` | Overview · People · Catalogue · Platform | Platform admins |

Demo accounts for each: [local-setup.md §5](./local-setup.md).

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| RL-01 | One list of roles, homes and menus | ✅ | 0.8 | `config/dashboards.json` · `includes/dashboard_functions.php` · `includes/auth_functions.php` · `tests/Unit/DashboardFunctionsTest.php` |
| RL-02 | Every page declares its roles; wrong role → 403, visitor → sign-in | ✅ | 0.8 | `includes/auth_functions.php` · `tests/Feature/DashboardPagesTest.php` · `scripts/smoke-test.php` |
| RL-03 | `can()`: role → relationship → entitlement → consent; not related → 404 | ✅ | 0.3 | `includes/authz_functions.php` · `tests/Unit/AuthzFunctionsTest.php` |
| RL-04 | "Viewing as" switch for people with several roles | ✅ | 0.8 | `public/handlers/switch-role.php` · `templates/dashboard-sidebar.php` |
| RL-05 | Staff are invited, never self-registered, and need 2FA | ✅ | 0.7 | `scripts/create-user.php` · `public/2fa.php` |
| RL-06 | Demo logins for every role on local and staging only | ✅ | 0.4 | `database/seeds/demo/users_per_role.sql` · `scripts/db-seed.php` |
| RL-07 | Teachers manage only their classes; school admins see their school's classes | ✅ | 0.7 | `includes/classroom_functions.php` · `public/teach/classes.php` · `public/teach/class.php` |
| RL-08 | Tutors see only learners they have an active booking with | ✅ | 4.1 | `includes/tutoring_functions.php` · `public/tutor/students.php` |
| RL-09 | Appraisers see only the appraisals they are assigned — built: access per appraisal and cycle; left: assigning the appraiser role on `/school/teachers` | ◐ | 3.4 | `includes/ednet_appraisal_functions.php` |
| RL-10 | Staff manage users, roles and organisations in the admin console | ✅ | 0.10 | `public/admin/users.php` · `public/handlers/admin-user-update.php` · `public/handlers/admin-org-verify.php` |
| RL-11 | Read-only impersonation with a reason, audited | ☐ | 0.10 | `includes/support_functions.php` |
| RL-12 | Staff IP allow-list | ☐ | 0.10 | `config/security.php` |
| RL-13 | Judge and sponsor tools behind their dashboards — built: judge pages; left: sponsor tools | ◐ | 3.1 | `config/dashboards.json` · `public/judge/index.php` |
| RL-14 | Quarterly access review report for staff roles | ☐ | 3.6 | `public/admin/audit.php` |
| RL-15 | Every learner has a teacher: a school or club class, an eTutor educator, or else the IQSkool Academy class for their plan tier and level, taught by the IQSkool lead tutor | ✅ | 1.7 | `includes/classroom_functions.php` (`class_default_sync()`) · `database/seeds/reference/academy_classes.sql` |
