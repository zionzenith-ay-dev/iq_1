# IQSkool — Roles and Permissions

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current
> Purpose: every role, its home, what it can and can never do, and how it's granted. Related: [auth-guide.md](./auth-guide.md) · [API.md §4](./API.md) · `config/roles.php` · `templates/menus.php`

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
- Impersonation by staff is read-only, needs a reason and is audited.

## 5. Dashboards (built in step 0.8)

Every role has its own dashboard with a sidebar; the single source is [`config/dashboards.json`](../config/dashboards.json) (`includes/dashboard_functions.php` renders it; `scaffold.py` generates one page file per entry). People with more than one role switch with **Viewing as** in the sidebar. Account pages (`/account/*`, `/notifications`) are shared by every role; billing and app tokens are adults-only.

| Dashboard role | Home | Sidebar sections | Who |
|---|---|---|---|
| Learner | `/learn` | Overview · Learn (StudyMate, TechKids, ExamPrep) · Play and compete · Library | Learners 5–18 |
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
