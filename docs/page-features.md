# IQSkool — Page Features

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current (from the plan; regenerated from page headers by `scripts/docs-pages.php` once pages are built)
> Purpose: what every frontend and backend page shows and does, and its building blocks. Related: [workflows.md](./workflows.md) · [dashboards.csv](./dashboards.csv) · [dashboards-backend.csv](./dashboards-backend.csv)

Every page uses the layout for its role (`templates/header.php` + `footer.php` for public pages; `templates/dashboard-layout.php` with the role menu for dashboards), escapes output with `e()`, shows empty and error states, and has a feature test in `tests/Feature/Pages/`.

## Public, auth and checkout

| URL | File | Shows and does | Main building blocks | Step |
|---|---|---|---|---|
| `/` | `public/index.php` | Home: hero, six modules, value pathways, pricing preview (individual + bulk), FAQ | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/2fa` | `public/2fa.php` | Second factor | header, footer, cards, call-to-action buttons, FAQ | 0.7 |
| `/about` | `public/about.php` | Mission, team, partners | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/blog` | `public/blog/index.php` | Blog list | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/blog/post` | `public/blog/post.php` | Blog post (?slug=) | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/careers` | `public/careers.php` | Open roles | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/changelog` | `public/changelog.php` | Release notes | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/checkout` | `public/checkout/index.php` | Checkout from the price book | dashboard layout, child switcher, charts, tables | 0.9 |
| `/checkout/return` | `public/checkout/return.php` | Payment return and verification | dashboard layout, child switcher, charts, tables | 0.9 |
| `/child-login` | `public/child-login.php` | Profile picker + PIN/picture password | header, footer, cards, call-to-action buttons, FAQ | 0.7 |
| `/children/add` | `public/children/add.php` | Guardian adds a child profile | header, footer, cards, call-to-action buttons, FAQ | 0.7 |
| `/class-login` | `public/class-login.php` | Class code + picture password | header, footer, cards, call-to-action buttons, FAQ | 0.7 |
| `/contact` | `public/contact.php` | Contact and sales form | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/developers` | `public/developers.php` | Developer portal | header, footer, cards, call-to-action buttons, FAQ | 3.5 |
| `/ednet` | `public/ednet.php` | EdNet landing page for educators and schools | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/examprep` | `public/examprep/index.php` | ExamPrep landing page | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/examprep/exam` | `public/examprep/exam.php` | Public exam page (?slug=): format, syllabus, sample, plans | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/forgot-password` | `public/forgot-password.php` | Request password reset | header, footer, cards, call-to-action buttons, FAQ | 0.7 |
| `/help` | `public/help/index.php` | Help centre home with search | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/help/article` | `public/help/article.php` | Help article (?slug=) | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/how-it-works` | `public/how-it-works.php` | Journeys per audience | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/leaderboard` | `public/leaderboard.php` | Public leaderboards (display names only) | header, footer, cards, call-to-action buttons, FAQ | 3.1 |
| `/legal/acceptable-use` | `public/legal/acceptable-use.php` | Acceptable use policy | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/legal/children-privacy` | `public/legal/children-privacy.php` | Children's privacy notice for parents | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/legal/cookies` | `public/legal/cookies.php` | Cookie notice | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/legal/privacy` | `public/legal/privacy.php` | Privacy notice | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/legal/refunds` | `public/legal/refunds.php` | Refund policy | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/legal/terms` | `public/legal/terms.php` | Terms of service | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/login` | `public/login.php` | Sign in (password or email code) | header, footer, cards, call-to-action buttons, FAQ | 0.7 |
| `/mindgames` | `public/mindgames.php` | MindGames landing page | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/notifications` | `public/notifications.php` | In-app notifications | dashboard layout, band theme, progress ring, badges, empty states | 1.4 |
| `/olympiad` | `public/olympiad/index.php` | Olympiad landing page | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/olympiad/event` | `public/olympiad/event.php` | Public Olympiad event (?slug=) | header, footer, cards, call-to-action buttons, FAQ | 3.1 |
| `/parent-consent` | `public/parent-consent.php` | Verifiable parental consent | header, footer, cards, call-to-action buttons, FAQ | 0.7 |
| `/parents` | `public/parents.php` | Audience page for parents | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/pricing` | `public/pricing.php` | Pricing tabs: individual (Pro/Elite/Genius), families, teachers, schools — from cat_prices | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/register` | `public/register.php` | Register: guardian, teacher, school, learner 13+ | header, footer, cards, call-to-action buttons, FAQ | 0.7 |
| `/reset-password` | `public/reset-password.php` | Set new password | header, footer, cards, call-to-action buttons, FAQ | 0.7 |
| `/schools` | `public/schools.php` | Audience page for schools + demo request form | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/search` | `public/search.php` | Site search (MariaDB FULLTEXT) | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/sitemap.xml` | `public/sitemap.xml.php` | Generated sitemap.xml | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/status` | `public/status.php` | Service status | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/studymate` | `public/studymate/index.php` | StudyMate landing page (Elementary, Middle School, High School, A-Level) | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/studymate/a-level` | `public/studymate/a-level.php` | StudyMate A-Level (A-Level (AS and A2), ages 16–18) public page | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/studymate/elementary` | `public/studymate/elementary.php` | StudyMate Elementary (Nursery 3 – Primary 6, ages 5–11) public page | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/studymate/high-school` | `public/studymate/high-school.php` | StudyMate High School (SSS 1–3, ages 14–18) public page | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/studymate/middle-school` | `public/studymate/middle-school.php` | StudyMate Middle School (JSS 1–3, ages 11–14) public page | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/teachers` | `public/teachers.php` | Audience page for teachers + sign-up | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/techkids` | `public/techkids/index.php` | TechKids landing page | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/techkids/course` | `public/techkids/course.php` | Public course detail (?slug=) | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/techkids/courses` | `public/techkids/courses.php` | TechKids course library by tier and age, from tk_courses | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `/verify-certificate` | `public/verify-certificate.php` | Public certificate and credential verification | header, footer, cards, call-to-action buttons, FAQ | 2.4 |
| `/verify-email` | `public/verify-email.php` | Email verification | header, footer, cards, call-to-action buttons, FAQ | 0.7 |
| `/verify-phone` | `public/verify-phone.php` | Phone OTP (SMS/WhatsApp) | header, footer, cards, call-to-action buttons, FAQ | 0.7 |

## Account

| URL | File | Shows and does | Main building blocks | Step |
|---|---|---|---|---|
| `/account/achievements` | `public/account/achievements.php` | Badges and certificates | dashboard layout, tables, forms | 0.8 |
| `/account/api-tokens` | `public/account/api-tokens.php` | App tokens (adults only) | dashboard layout, tables, forms | 2.6 |
| `/account/billing` | `public/account/billing.php` | Plan, invoices, change or cancel | dashboard layout, tables, forms | 0.8 |
| `/account/devices` | `public/account/devices.php` | Trusted devices | dashboard layout, tables, forms | 0.8 |
| `/account/notifications` | `public/account/notifications.php` | Notification preferences | dashboard layout, tables, forms | 0.8 |
| `/account/privacy` | `public/account/privacy.php` | Export, delete, consents | dashboard layout, tables, forms | 0.8 |
| `/account/profile` | `public/account/profile.php` | Profile | dashboard layout, tables, forms | 0.8 |
| `/account/security` | `public/account/security.php` | Password, 2FA, sessions | dashboard layout, tables, forms | 0.8 |

## Learner

| URL | File | Shows and does | Main building blocks | Step |
|---|---|---|---|---|
| `/learn` | `public/learn/index.php` | Learner home (shell in 0.8, content in 1.4): today's plan, continue, streak | dashboard layout, band theme, progress ring, badges, empty states | 0.8 |
| `/learn/assignments` | `public/learn/assignments.php` | Assignments from teachers | dashboard layout, band theme, progress ring, badges, empty states | 1.4 |
| `/learn/examprep` | `public/learn/examprep/index.php` | My exams and readiness | dashboard layout, band theme, progress ring, badges, empty states | 2.1 |
| `/learn/examprep/cbt` | `public/learn/examprep/cbt.php` | CBT simulator (?id=): server timer, navigator, autosave | dashboard layout, band theme, progress ring, badges, empty states | 2.1 |
| `/learn/examprep/mocks` | `public/learn/examprep/mocks.php` | Mock blueprints by exam | dashboard layout, band theme, progress ring, badges, empty states | 2.1 |
| `/learn/examprep/report` | `public/learn/examprep/report.php` | Mock report (?id=): sections, gaps, add to roadmap | dashboard layout, band theme, progress ring, badges, empty states | 2.1 |
| `/learn/olympiad` | `public/learn/olympiad/index.php` | Daily challenge, my contests | dashboard layout, band theme, progress ring, badges, empty states | 3.1 |
| `/learn/olympiad/contest` | `public/learn/olympiad/contest.php` | Live contest (?id=), secure mode | dashboard layout, band theme, progress ring, badges, empty states | 3.1 |
| `/learn/rewards` | `public/learn/rewards.php` | XP, coins, badges, leagues | dashboard layout, band theme, progress ring, badges, empty states | 1.4 |
| `/learn/studymate` | `public/learn/studymate/index.php` | My subjects by level (Elementary, Middle School, High School, A-Level) and progress | dashboard layout, band theme, progress ring, badges, empty states | 1.2 |
| `/learn/studymate/diagnostic` | `public/learn/studymate/diagnostic.php` | Adaptive placement test | dashboard layout, band theme, progress ring, badges, empty states | 1.2 |
| `/learn/studymate/helper` | `public/learn/studymate/helper.php` | Self-hosted AI Socratic tutor | dashboard layout, band theme, progress ring, badges, empty states | 2.3 |
| `/learn/studymate/labs` | `public/learn/studymate/labs.php` | Interactive labs and simulations | dashboard layout, band theme, progress ring, badges, empty states | 1.2 |
| `/learn/studymate/lesson` | `public/learn/studymate/lesson.php` | Lesson player (?id=), 240p option, read-aloud | dashboard layout, band theme, progress ring, badges, empty states | 1.2 |
| `/learn/studymate/practice` | `public/learn/studymate/practice.php` | Adaptive practice with hint ladder | dashboard layout, band theme, progress ring, badges, empty states | 1.2 |
| `/learn/studymate/review` | `public/learn/studymate/review.php` | Spaced-repetition review | dashboard layout, band theme, progress ring, badges, empty states | 1.2 |
| `/learn/studymate/roadmap` | `public/learn/studymate/roadmap.php` | Personal roadmap | dashboard layout, band theme, progress ring, badges, empty states | 1.2 |
| `/learn/studymate/subject` | `public/learn/studymate/subject.php` | Subject page (?code=): topics, mastery, next step | dashboard layout, band theme, progress ring, badges, empty states | 1.2 |
| `/learn/techkids` | `public/learn/techkids/index.php` | My courses by plan tier | dashboard layout, band theme, progress ring, badges, empty states | 1.3 |
| `/learn/techkids/course` | `public/learn/techkids/course.php` | Course (?slug=): modules, progress | dashboard layout, band theme, progress ring, badges, empty states | 1.3 |
| `/learn/techkids/lab` | `public/learn/techkids/lab.php` | Lab (?id=): Blockly, Scratch, Pyodide, HTML/JS sandbox | dashboard layout, band theme, progress ring, badges, empty states | 1.3 |
| `/learn/techkids/portfolio` | `public/learn/techkids/portfolio.php` | Portfolio | dashboard layout, band theme, progress ring, badges, empty states | 1.3 |
| `/learn/techkids/project` | `public/learn/techkids/project.php` | Project Kanban board (?id=) | dashboard layout, band theme, progress ring, badges, empty states | 1.3 |

## MindGames

| URL | File | Shows and does | Main building blocks | Step |
|---|---|---|---|---|
| `/play` | `public/play/index.php` | MindGames hub | dashboard layout, band theme, progress ring, badges, empty states | 2.2 |
| `/play/chess` | `public/play/chess/index.php` | Chess lobby: vs AI, casual, rated | dashboard layout, band theme, progress ring, badges, empty states | 2.2 |
| `/play/chess/game` | `public/play/chess/game.php` | Chess game (?id=) over WebSocket | dashboard layout, band theme, progress ring, badges, empty states | 2.2 |
| `/play/chess/puzzles` | `public/play/chess/puzzles.php` | Daily and themed puzzles | dashboard layout, band theme, progress ring, badges, empty states | 2.2 |
| `/play/leagues` | `public/play/leagues.php` | Weekly leagues | dashboard layout, band theme, progress ring, badges, empty states | 2.2 |
| `/play/qcode` | `public/play/qcode.php` | Q-Code Quest worlds and levels | dashboard layout, band theme, progress ring, badges, empty states | 3.3 |
| `/play/qlang` | `public/play/qlang.php` | Q-Lang: phonics, spelling, Yoruba, Igbo, Hausa, French | dashboard layout, band theme, progress ring, badges, empty states | 3.3 |
| `/play/qmaths` | `public/play/qmaths.php` | Q-Maths Quest arcade and duels | dashboard layout, band theme, progress ring, badges, empty states | 2.2 |
| `/play/tournaments` | `public/play/tournaments.php` | Tournaments | dashboard layout, band theme, progress ring, badges, empty states | 2.2 |
| `/play/words` | `public/play/words.php` | Original word-tile game | dashboard layout, band theme, progress ring, badges, empty states | 3.3 |

## Parent

| URL | File | Shows and does | Main building blocks | Step |
|---|---|---|---|---|
| `/parent` | `public/parent/index.php` | Parent home (shell in 0.8, content in 1.5) | dashboard layout, child switcher, charts, tables | 0.8 |
| `/parent/ai` | `public/parent/ai.php` | Enable/disable AI tutor, usage | dashboard layout, child switcher, charts, tables | 2.3 |
| `/parent/approvals` | `public/parent/approvals.php` | Portfolio, friends, events | dashboard layout, child switcher, charts, tables | 1.5 |
| `/parent/billing` | `public/parent/billing.php` | Family / Family Plus plan management | dashboard layout, child switcher, charts, tables | 1.5 |
| `/parent/child` | `public/parent/child.php` | Child progress per module (?id=) | dashboard layout, child switcher, charts, tables | 1.5 |
| `/parent/children` | `public/parent/children.php` | Children list and add child | dashboard layout, child switcher, charts, tables | 1.5 |
| `/parent/consent` | `public/parent/consent.php` | Consents per child | dashboard layout, child switcher, charts, tables | 1.5 |
| `/parent/devices` | `public/parent/devices.php` | Trusted devices | dashboard layout, child switcher, charts, tables | 1.5 |
| `/parent/reports` | `public/parent/reports.php` | Weekly reports | dashboard layout, child switcher, charts, tables | 1.5 |
| `/parent/tutors` | `public/parent/tutors.php` | Find and book Ed-Connect tutors | dashboard layout, child switcher, charts, tables | 4.x |
| `/parent/wellbeing` | `public/parent/wellbeing.php` | Screen time, bedtime, chat settings | dashboard layout, child switcher, charts, tables | 1.5 |

## Teacher / EdNet

| URL | File | Shows and does | Main building blocks | Step |
|---|---|---|---|---|
| `/teach` | `public/teach/index.php` | Teacher / EdNet home (shell in 0.8) | dashboard layout, tables, filters, modals, AI draft panel | 0.8 |
| `/teach/ai/worksheet` | `public/teach/ai/worksheet.php` | AI worksheet/quiz draft | dashboard layout, tables, filters, modals, AI draft panel | 2.4 |
| `/teach/appraisal` | `public/teach/appraisal.php` | My appraisal: self-review, evidence, sign-off | dashboard layout, tables, filters, modals, AI draft panel | 3.4 |
| `/teach/assignments` | `public/teach/assignments.php` | Cross-module assignments | dashboard layout, tables, filters, modals, AI draft panel | 1.7 |
| `/teach/certificates` | `public/teach/certificates.php` | My credentials | dashboard layout, tables, filters, modals, AI draft panel | 2.4 |
| `/teach/class` | `public/teach/class.php` | Class (?id=): roster, join code, progress | dashboard layout, tables, filters, modals, AI draft panel | 1.7 |
| `/teach/classes` | `public/teach/classes.php` | My classes | dashboard layout, tables, filters, modals, AI draft panel | 1.7 |
| `/teach/collections` | `public/teach/collections.php` | Collections | dashboard layout, tables, filters, modals, AI draft panel | 2.4 |
| `/teach/connect` | `public/teach/connect.php` | Communities | dashboard layout, tables, filters, modals, AI draft panel | 3.4 |
| `/teach/cpd` | `public/teach/cpd/index.php` | CPD course catalogue | dashboard layout, tables, filters, modals, AI draft panel | 2.4 |
| `/teach/cpd/course` | `public/teach/cpd/course.php` | CPD course (?slug=) | dashboard layout, tables, filters, modals, AI draft panel | 2.4 |
| `/teach/events` | `public/teach/events.php` | Webinars and events | dashboard layout, tables, filters, modals, AI draft panel | 3.4 |
| `/teach/gradebook` | `public/teach/gradebook.php` | Gradebook | dashboard layout, tables, filters, modals, AI draft panel | 2.4 |
| `/teach/growth` | `public/teach/growth.php` | Growth dashboard | dashboard layout, tables, filters, modals, AI draft panel | 2.4 |
| `/teach/jobs` | `public/teach/jobs.php` | Job board | dashboard layout, tables, filters, modals, AI draft panel | 3.4 |
| `/teach/lesson-plans` | `public/teach/lesson-plans.php` | Lesson plans + AI draft | dashboard layout, tables, filters, modals, AI draft panel | 2.4 |
| `/teach/mentoring` | `public/teach/mentoring.php` | Mentoring | dashboard layout, tables, filters, modals, AI draft panel | 3.4 |
| `/teach/mocks` | `public/teach/mocks.php` | Schedule class mocks | dashboard layout, tables, filters, modals, AI draft panel | 2.1 |
| `/teach/planner` | `public/teach/planner.php` | Planner and timetable | dashboard layout, tables, filters, modals, AI draft panel | 2.4 |
| `/teach/profile` | `public/teach/profile.php` | Verified educator profile | dashboard layout, tables, filters, modals, AI draft panel | 3.4 |
| `/teach/report-comments` | `public/teach/report-comments.php` | Report-card comment drafts | dashboard layout, tables, filters, modals, AI draft panel | 2.4 |
| `/teach/resource` | `public/teach/resource.php` | Resource detail, download, assign (?id=) | dashboard layout, tables, filters, modals, AI draft panel | 2.4 |
| `/teach/resources` | `public/teach/resources.php` | Resource library | dashboard layout, tables, filters, modals, AI draft panel | 2.4 |

## School

| URL | File | Shows and does | Main building blocks | Step |
|---|---|---|---|---|
| `/school` | `public/school/index.php` | School home (shell in 0.8) | dashboard layout, tables, CSV upload, invoices | 0.8 |
| `/school/appraisal/cycles` | `public/school/appraisal/cycles.php` | Appraisal cycles | dashboard layout, tables, CSV upload, invoices | 3.4 |
| `/school/appraisal/frameworks` | `public/school/appraisal/frameworks.php` | Appraisal frameworks | dashboard layout, tables, CSV upload, invoices | 3.4 |
| `/school/appraisal/observe` | `public/school/appraisal/observe.php` | Lesson observation form (offline-capable) | dashboard layout, tables, CSV upload, invoices | 3.4 |
| `/school/billing` | `public/school/billing.php` | Invoices, PO, per-term billing | dashboard layout, tables, CSV upload, invoices | 2.5 |
| `/school/classes` | `public/school/classes.php` | Classes | dashboard layout, tables, CSV upload, invoices | 1.7 |
| `/school/data` | `public/school/data.php` | Exports and data-processing agreement | dashboard layout, tables, CSV upload, invoices | 2.5 |
| `/school/olympiad` | `public/school/olympiad.php` | Olympiad teams and entries | dashboard layout, tables, CSV upload, invoices | 3.1 |
| `/school/reports` | `public/school/reports.php` | Reports by class and subject | dashboard layout, tables, CSV upload, invoices | 2.5 |
| `/school/roster-import` | `public/school/roster-import.php` | CSV roster import | dashboard layout, tables, CSV upload, invoices | 1.7 |
| `/school/seats` | `public/school/seats.php` | Seats at ₦3,500 per learner per year | dashboard layout, tables, CSV upload, invoices | 2.5 |
| `/school/staff-cpd` | `public/school/staff-cpd.php` | Staff CPD | dashboard layout, tables, CSV upload, invoices | 3.4 |
| `/school/teachers` | `public/school/teachers.php` | Teachers | dashboard layout, tables, CSV upload, invoices | 1.7 |

## Judge

| URL | File | Shows and does | Main building blocks | Step |
|---|---|---|---|---|
| `/judge` | `public/judge/index.php` | Judge home | dashboard layout, tables, forms | 3.1 |
| `/judge/appeals` | `public/judge/appeals.php` | Appeals | dashboard layout, tables, forms | 3.1 |
| `/judge/marking` | `public/judge/marking.php` | Marking | dashboard layout, tables, forms | 3.1 |
| `/judge/papers` | `public/judge/papers.php` | Assigned papers | dashboard layout, tables, forms | 3.1 |

## Sponsor

| URL | File | Shows and does | Main building blocks | Step |
|---|---|---|---|---|
| `/sponsor` | `public/sponsor.php` | Funded seats and prizes, impact | dashboard layout, tables, forms | 3.1 |

## Tutor

| URL | File | Shows and does | Main building blocks | Step |
|---|---|---|---|---|
| `/tutor` | `public/tutor/index.php` | Tutor home | dashboard layout, tables, forms | 4.x |
| `/tutor/listing` | `public/tutor/listing.php` | Marketplace listing | dashboard layout, tables, forms | 4.x |
| `/tutor/payouts` | `public/tutor/payouts.php` | Payouts | dashboard layout, tables, forms | 4.x |
| `/tutor/schedule` | `public/tutor/schedule.php` | Schedule | dashboard layout, tables, forms | 4.x |
| `/tutor/sessions` | `public/tutor/sessions.php` | Sessions | dashboard layout, tables, forms | 4.x |

## Creator

| URL | File | Shows and does | Main building blocks | Step |
|---|---|---|---|---|
| `/creator` | `public/creator.php` | Creator drafts, review status, sales | dashboard layout, tables, forms | 4.x |

## Admin (staff)

| URL | File | Shows and does | Main building blocks | Step |
|---|---|---|---|---|
| `/admin` | `public/admin/index.php` | Admin overview | dashboard layout, tables, filters, audit trail, confirmation modals | 0.10 |
| `/admin/ai` | `public/admin/ai.php` | Model deployments, prompts, evals, safety review | dashboard layout, tables, filters, audit trail, confirmation modals | 2.3 |
| `/admin/audit` | `public/admin/audit.php` | Audit log | dashboard layout, tables, filters, audit trail, confirmation modals | 0.10 |
| `/admin/broadcasts` | `public/admin/broadcasts.php` | Broadcasts | dashboard layout, tables, filters, audit trail, confirmation modals | L.1 |
| `/admin/catalog` | `public/admin/catalog.php` | Products and price book | dashboard layout, tables, filters, audit trail, confirmation modals | 0.10 |
| `/admin/content/courses` | `public/admin/content/courses.php` | TechKids courses | dashboard layout, tables, filters, audit trail, confirmation modals | 1.1 |
| `/admin/content/items` | `public/admin/content/items.php` | Items (questions) | dashboard layout, tables, filters, audit trail, confirmation modals | 1.1 |
| `/admin/content/labs` | `public/admin/content/labs.php` | Labs | dashboard layout, tables, filters, audit trail, confirmation modals | 1.1 |
| `/admin/content/lessons` | `public/admin/content/lessons.php` | Lessons | dashboard layout, tables, filters, audit trail, confirmation modals | 1.1 |
| `/admin/content/levels` | `public/admin/content/levels.php` | StudyMate levels and subjects | dashboard layout, tables, filters, audit trail, confirmation modals | 1.1 |
| `/admin/content/skills` | `public/admin/content/skills.php` | Skill graph | dashboard layout, tables, filters, audit trail, confirmation modals | 1.1 |
| `/admin/data-requests` | `public/admin/data-requests.php` | Export and deletion requests | dashboard layout, tables, filters, audit trail, confirmation modals | L.1 |
| `/admin/demo-pipeline` | `public/admin/demo-pipeline.php` | End-to-end demo pipeline | dashboard layout, tables, filters, audit trail, confirmation modals | L.1 |
| `/admin/ednet` | `public/admin/ednet.php` | CPD courses, credentials, resource review | dashboard layout, tables, filters, audit trail, confirmation modals | 2.4 |
| `/admin/exams` | `public/admin/exams.php` | Exam blueprints | dashboard layout, tables, filters, audit trail, confirmation modals | 2.1 |
| `/admin/features` | `public/admin/features.php` | Feature switches and early access | dashboard layout, tables, filters, audit trail, confirmation modals | 0.10 |
| `/admin/games` | `public/admin/games.php` | Puzzles and tournaments | dashboard layout, tables, filters, audit trail, confirmation modals | 2.2 |
| `/admin/moderation` | `public/admin/moderation.php` | Ed-Connect moderation | dashboard layout, tables, filters, audit trail, confirmation modals | 3.4 |
| `/admin/olympiad` | `public/admin/olympiad.php` | Seasons, contests, integrity review | dashboard layout, tables, filters, audit trail, confirmation modals | 3.1 |
| `/admin/orders` | `public/admin/orders.php` | Orders | dashboard layout, tables, filters, audit trail, confirmation modals | 0.10 |
| `/admin/orgs` | `public/admin/orgs.php` | Organisations and school verification | dashboard layout, tables, filters, audit trail, confirmation modals | 0.10 |
| `/admin/preview` | `public/admin/preview.php` | Preview any role | dashboard layout, tables, filters, audit trail, confirmation modals | 0.10 |
| `/admin/quests` | `public/admin/quests.php` | Quest level editor | dashboard layout, tables, filters, audit trail, confirmation modals | 3.3 |
| `/admin/refunds` | `public/admin/refunds.php` | Refunds | dashboard layout, tables, filters, audit trail, confirmation modals | 0.10 |
| `/admin/safeguarding` | `public/admin/safeguarding.php` | Safeguarding queue | dashboard layout, tables, filters, audit trail, confirmation modals | 0.10 |
| `/admin/support` | `public/admin/support.php` | Support desk | dashboard layout, tables, filters, audit trail, confirmation modals | 0.10 |
| `/admin/ui` | `public/admin/ui.php` | Design-system gallery | dashboard layout, tables, filters, audit trail, confirmation modals | 0.5 |
| `/admin/users` | `public/admin/users.php` | Users and roles | dashboard layout, tables, filters, audit trail, confirmation modals | 0.10 |

## Errors

| URL | File | Shows and does | Main building blocks | Step |
|---|---|---|---|---|
| `(error 403)` | `public/errors/403.php` | Branded 403 error page | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `(error 404)` | `public/errors/404.php` | Branded 404 error page | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `(error 419)` | `public/errors/419.php` | Branded 419 error page | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `(error 500)` | `public/errors/500.php` | Branded 500 error page | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
| `(error 503)` | `public/errors/503.php` | Branded 503 error page | header, footer, cards, call-to-action buttons, FAQ | 0.6 |
