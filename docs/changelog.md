# IQSkool — Changelog

> Owner: Tech lead · Last reviewed: 2026-12-03 · Status: Current
> Purpose: what changed in each release, in plain words. Format: [release-management.md](./release-management.md). Newest first.

## Unreleased

### Added
- **Developer hub, demo details for developers only:** demo accounts, passwords and one-click demo sign-in are no longer on the sign-in page or in the README. A small **Developers** link at the bottom of the sign-in page opens `/dev`: demo role buttons, credentials, walkthroughs, commands and facts about the machine. It exists only on local and staging machines; staging asks for a developer key (`DEV_ACCESS_KEY`) once, kept for 12 hours. The demo bar inside the app shows only in sessions started by a demo sign-in. Production has none of it.
- **Security and QA checklist:** [security-qa-checklist.md](security-qa-checklist.md) lists what to check, how and how often, with its status today. It covers code, sign-in, every role's scope, children and privacy, payments, data, APIs, the browser, DevOps, infrastructure, operations, the admin console, 25 attacks to try, AI, functional QA and accessibility. It ends with the open items to close before launch.
- **eTutoring add-on price list and tiered payouts:** IQSkool now sets eTutoring prices. A class cohort is ₦10,000–₦20,000 a month by level band (junior, middle and senior elementary; junior and senior high; A-Level). A private class is ₦40,000 (elementary) or ₦60,000 (high school), plus ₦20,000 for special needs. The add-on works with any main plan, including Free. Educators earn by tier (Tier 1 = platinum, 2 = gold, 3 = silver), with 20, 16 or 14 learners a cohort at most: 50/45/40% for their own learners and 40/35/30% for learners IQSkool assigns. An educator who only registered the learner earns 11/9/7% of the main plan and 14/12/10% of the add-on for the first 2 paid months. Educators with parent ratings of 70% or more get a 50% bonus every 5th month. Parents find classes in a new catalogue on **eTutoring** and rate each class once a month. Admins edit every price and share on **eTutor pricing**. Guide with worked examples: [etutor-payouts.md](etutor-payouts.md). Database: migrations 228–234.
- **Tutor identity check (KYC) before payouts:** educators give their legal name, date of birth, ID (NIN, BVN, passport, driver's licence or voter's card) and a photo of it. The number and the photo are stored encrypted. Finance reviews it on **Identity checks** (each download is audited; nobody checks themselves). Payouts go only to verified educators whose bank account name matches their legal name; others wait, and finance can see who and why. Database: migration 235.
- **Tutoring escrow:** what a family pays for live tutoring, eTutoring classes or mentoring is now **held**, not paid to the tutor up front. Each class the tutor actually delivers releases its share after a 48-hour window in which the family can **raise a problem**; finance then releases it or refunds the family. Classes never delivered are refunded when the booking ends. Families see it on **Payments held**, tutors on **Payouts** (held, releasing, released), finance on **Escrow** (problems, freeze, run releases). Amounts add up exactly to what was paid. Database: migrations 219–220.
- **Tutor payouts sent from IQSkool:** tutors add their bank account (checked with the bank, number stored encrypted). Finance approves payouts and a **different person** sends them: one transfer per tutor through Paystack Transfers, the Kuda Business API, or a bank file for manual upload (`PAYOUT_PROVIDER`). Transfer results come back by webhook or status check and are booked in the ledger. Database: migrations 221–222.
- **Premium mentoring for special students:** platinum and gold tutors, once approved by an admin, offer one-to-one programmes for special needs, gifted learners, exam-intensive preparation, careers and study skills at ₦8,000–₦60,000 an hour. Families buy 2–12 hours a month for 1 or 3 months; the money is held in escrow and released minute by minute as sessions are delivered. Pages: **Mentoring** for tutors and parents, **Mentors** for admins. Database: migrations 223–227.
- **Docs:** [demo-accounts.md](demo-accounts.md) (every demo sign-in, account and walkthrough) and [paystack-integration.md](paystack-integration.md) (payments, webhooks, refunds, disputes, transfers, escrow payout options including Kuda, go-live checklist).
- **Classic sidebar:** every dashboard's menu is now short labelled sections with one link per area (for a student: Home, Assignments, Rewards, My reports · StudyMate, TechKids, ExamPrep, eTutoring · MindGames, Olympiad · My library). An area's own pages (My roadmap, Practice, Chess, Word Duel…) open underneath it while you are there. Settings, Help, the public site and Sign out sit at the bottom with who is signed in. Every account page (profile, security, devices, billing, privacy…) is in the top-right account menu instead of the sidebar.
- **Demo sign-in in one click (local and staging only):** **Student, Parent, Tutor, Teacher, School** and **Admin** buttons on the sign-in page, and a slim **Demo sign-in** bar inside the app to switch role in one click. Real sign-in is unchanged; production never shows them.
- **Faster sign-up:** one password field with **Show** (no "type it again"), no terms box to tick (pressing Create account accepts them, stated by the button), and adults go **straight into their dashboard**. A banner asks them to confirm their email; paying and adding a child wait until they do. Students under 18 still need their guardian's approval, and the guardian is emailed at once. `VERIFY_EMAIL_BEFORE_USE=1` restores confirm-first.
- **MindGames in five sections:** the hub now shows Chess, Word Duel, IQ Ninja, League and the Olympiad.
  - **Word Duel (new, Pro):** IQSkool's own two-player word board game against the computer. It uses an 11 × 11 board with its own bonus squares (double letter, double word) and ten rounds. The computer plays at three levels. The server checks every word and keeps a win, loss and draw record. Database: migrations 216–217.
  - **IQ Ninja:** groups Q-Maths Quest, Q-Code Quest, word tiles, Word Grid and Q-Lang.
  - **League:** groups the Weekly Cup tournament and the weekly XP leagues.
  - **Olympiad:** contests are listed as the annual Olympiad (qualifier rounds, then the final), special competitions (a new contest kind for special days and events), and practice rounds. Demo data adds an annual qualifier and two Independence Day specials. Database: migration 218.
- **Every StudyMate subject now has at least 24 topics (916 in all, up from 269):** each new topic has a lesson, a worked example, key points and 5 practice questions with hints. That makes 4,580 practice questions.
  - **Elementary:** 24 topics in each of the 7 subjects, 8 in each class group (Primary 1–2, 3–4, 5–6). 168 topics.
  - **Middle School:** 24 topics in each of the 9 subjects. 216 topics.
  - **High School:** at least 24 topics in each of the 14 subjects. 340 topics.
  - **A-Level:** 24 topics in each of the 8 subjects. 192 topics.
- **Every EdNet course is complete (20 of 20):** AI in the Classroom, Differentiated Instruction and Teaching Coding were added. That makes 82 modules and 246 quiz questions.
- **A-Level complete (8 of 8):** Mathematics, Further Mathematics, Physics, Chemistry, Biology, Computer Science, Economics and English Literature now have lessons and practice: 47 topics and 235 practice questions.
  - Every one of the 38 StudyMate subjects is now complete: 269 topics and 1,345 practice questions.
  - **A-Level mock:** turned on automatically, with 80 questions from the 8 subjects.
- **All subjects in each Elementary class group:**
  - **StudyMate page:** a tab for each group (Primary 1–2, 3–4, 5–6), plus a whole-subject tab. Each tab lists all 7 Elementary subjects with that group's topics, how many are mastered, and a gap check.
  - **More topics:** eleven new topics give every subject at least 3 in each group: modelling with clay, pattern and print making, design and textiles, sorting and matching, measures and money reasoning, number machines and codes, our school and neighbourhood, occupations and work, government and leadership, alphabetical order, and hidden words. That makes 67 Elementary topics.
- **Every TechKids course is complete (23 of 23):** AI Engineering, Business Intelligence, Cloud Computing, IoT and Robotics, System Administration and Web3 were added. That makes 171 modules and 513 quiz questions.
  - **AI Engineering:** uses self-hosted models only.
  - **Web3:** uses test networks only, with no real money.
  - **IoT and Robotics:** builds circuits in a simulator first and uses low-voltage power only.
- **Elementary class groups:** StudyMate Elementary is organised as Primary 1–2, 3–4 and 5–6.
  - **Content:** every topic belongs to a group. Nine new topics fill the early and late classes, for 56 Elementary topics in all: counting to 100, adding within 20, shapes and measures, simple sentences, summary writing, electricity and magnetism, Nigerian art and artists, counting and comparing groups, and rhyming words.
  - **Subject page:** topics are grouped by class with progress for each group, and the learner's own group is marked.
  - **Gap check:** tests a group and the groups before it. The roadmap closes earlier gaps first, then teaches the group.
  - **Roadmaps and Free plan:** a roadmap can be made for one group alone. The Free taster opens the first topic of each group.
  - **Database:** migration 215.
- **High School complete:** Further Mathematics, Literature in English, Geography, Agricultural Science and Financial Accounting.
  - All 14 High School subjects now have lessons and practice: 30 complete subjects and 1,010 practice questions overall.
  - Mocks now draw on all of them: WAEC and NECO 140 questions each, JAMB 120.
- **Six more TechKids courses:** Java Programming, Game Development, Mobile App Development and Computer Networking (Elite), and Cybersecurity and Data Science (Genius). That makes 17 complete courses with 375 quiz questions.
- **More content:**
  - **High School:** Physics, Chemistry, Economics, Government and Computer Science are complete. That makes 9 of 14 High School subjects, 25 complete subjects and 850 practice questions.
  - **TechKids:** every Pro course is now complete (Business Development, Media Production and Project Management were added), for 11 complete courses.
  - **Mocks:** WAEC and NECO mocks now have 90 questions and JAMB 80.
- **Word Grid:** IQSkool's own word board game in MindGames (Pro).
  - Build words across and down an 11 × 11 board from a rack of seven tiles, crossing the words already there.
  - Every word, including any formed sideways, is checked against the reviewed word list.
  - It has its own letter values, and practice games are unlimited.
- **The Weekly Cup:** MindGames' weekly tournament for each age group, now a lead feature on the MindGames hub and in the menu.
  - **Three events:** the Q-Maths sprint, the week's Word Grid cup board (the same tiles for everyone in the age group) and chess puzzles solved that week.
  - **Standings:** combined, first names only; ages 5–7 see only their own points.
  - **Prizes:** each Monday the top three win gold, silver and bronze with bonus XP. Results and history are kept.
- **Demo one-click sign-in** (`/dev/login`, local and staging only, never production): sign in as any demo account (learners, parents, educators, the lead tutor, schools, judges, sponsors, authors, staff) or demo child in one click, with the same dashboards and permissions as a real sign-in.
- **Paystack demo:** two new demo families on the Free plan, Chioma Okafor with Ebuka and Ibrahim Bello with Fatima. One button signs the parent in and opens a Pro checkout, completed by the local test checkout or Paystack test mode.
- **`docs/progress.md`** now lists every StudyMate subject, TechKids course, EdNet course, mock and game with its status.
- **More content for everyday use:**
  - **Middle School complete:** all 9 subjects are now complete; Basic Technology, Business Studies, French and Social Studies were added.
  - **High School:** Mathematics, English Language, Biology and Civic Education are complete. That makes 20 complete subjects and 670 practice questions with hints.
  - **TechKids:** App Design and Digital Marketing are complete, for 8 complete courses.
  - **Exam mocks:** WAEC, NECO and JAMB mocks now work, built from the High School subjects. BECE mocks cover all 9 Middle School subjects.

### Fixed
- High School mocks were never offered: exam names such as "WAEC WASSCE" did not match subject labels such as "WAEC (WASSCE)". They now match whatever the punctuation.
- **Every learner has a class:** families that buy a plan directly (no eTutor link needed; every plan is still on sale at `/pricing`) are placed in an IQSkool Academy class for their plan tier and level. The IQSkool lead tutor teaches those classes, setting work and following progress with the usual class tools. A learner taught by a school class or an eTutor educator moves to that educator's class, and comes back if they leave.
- **The Olympiad is part of MindGames:**
  - The MindGames hub leads with the Olympiad (daily streak, contests for you, latest result) and links every game.
  - The MindGames page has an Olympiad section, and the Olympiad page shows it belongs to MindGames.
  - The learner menu groups them together.
- **Live lessons in one list:** a learner's home page lists tutoring sessions and eTutor class lessons together. The same rule applies to both: under-13s join with a parent.
- **eTutor in EdNet:** teachers and tutors can bring their own students.
  - **Registration links:** an educator shares a link. Families and students sign up or sign in, choose the learner, join the educator, and start any plan or one of the educator's live classes.
  - **Referral share:** plans a family buys in its first year through the link earn the educator a share.
  - **Direct eTutoring:** educators sell live classes at a monthly price for a set number of lessons a month; families prepay 1, 3 or 6 months.
  - **Live classroom:** a month view per class (lessons promised, scheduled and delivered). The educator starts a lesson so learners can join the room, marks attendance, and adds notes and homework.
  - **Families:** they see each month's lessons and homework, with a Join button while a lesson is live.
  - **Payouts:** each month educators are paid for the lessons they delivered; anything not delivered is listed for finance as owed back to the family.
  - **Safeguarding:** a class opens to families only after the educator completes Safeguarding Essentials.
- **More learning content:**
  - **StudyMate:** every Elementary subject is now complete with lessons and practice, including Basic Science and Technology, Social Studies, Verbal Reasoning and Quantitative Reasoning.
  - **Middle School:** English Language and Computer Studies are complete.
  - **New subjects:** Cultural and Creative Arts (Elementary) and Civic Education (Middle School). That is 12 complete subjects and 400 practice questions with hints.
  - **TechKids:** Computer Literacy and Microsoft Office, and Graphics Design are complete (6 complete courses).
  - **Mocks:** BECE and Common Entrance mocks now include every prepared subject.
- **Stage 3 — learning core to launch and the rest of the role pages:**
  - **Parents:** a page per child, class approvals, consents, wellbeing limits, the AI helper switch, a weekly report email, and appeals against Olympiad results.
  - **Offline:** the app keeps working without a connection; practice answered offline is sent when the connection returns, never counted twice.
  - **Schools:** classes, staff invitations, roster import with picture passwords, seats bought on a bank-transfer invoice, reports, data exports (including OneRoster), a data-processing agreement, signed webhooks, Olympiad teams, vacancies.
  - **Teachers:** profile, planner, gradebook, report-card comments drafted from real progress, a worksheet builder, collections, shared resources, class mocks, communities, mentoring, events and jobs; CPD practicums.
  - **Exams:** an ExamPrep console (exams, item bank and analysis, blueprints, national mocks, results) and predicted scores.
  - **Olympiad:** written problems marked by judges who see codes not names, integrity checks, publishing, parent appeals, public event pages and leaderboards (first names only).
  - **Finance and payments:** school invoices, affiliate partners and commission, Flutterwave and Stripe alongside Paystack.
  - **Developers:** a developer portal, a public leaderboard API and webhooks.
  - **Page extras (optional JavaScript):** CBT and contest timers with autosave, practice answers kept while you work, read-aloud lessons, charts, drag-and-drop project boards, word tiles you can tap, Q-Code command buttons, listen buttons in Q-Lang, keyboard play on the chess board, offline notes for observations. Every page still works without JavaScript.
  - **Operations:** background workers for events and notifications, nightly backups, server configuration (Ansible), cloud buckets and DNS (Terraform), a CI test stack; certificate and Olympiad-result emails.
  - **Data:** every planned database table now exists (202 migrations, 3 for the AI database); the prompt feedback log keeps every reply word for word.
- **Stage 2 — quality and design system:**
  - **Tests:** every public and sign-in page is rendered and checked in a test (layout, headings, security rules, forms, content); new unit tests for search, email, social sign-in and child PIN rules; 8 browser journeys on desktop and phone run on every change.
  - **Design system:** ready-made pieces for alerts, badges, breadcrumbs, buttons, cards, choice fields, level cards, pop-up panels that work without JavaScript, page numbers, progress rings, steppers, tables, tabs and one-time messages; a short cookie notice (only essential cookies).
  - **Forms:** no more double submits, focus moves to the first mistake, character counters.
  - **Newsletter** for parents and educators (`/newsletter`): adults only, confirm by email, unsubscribe any time, unconfirmed sign-ups deleted after 30 days.
  - **Docs:** `page-features.md` now built from the pages themselves; `composer docs:check` checks every generated doc at once.
- **Remaining role pages:**
  - **Account:** a notification centre with an unread count on the bell; app tokens for adults (scoped, expiring, revocable) and the first API endpoint.
  - **Admin configuration:** data requests, broadcasts (scheduled, by audience), AI settings, Resource Hub review, EdNet catalogue and credentials, demo pipeline; a daily retention job.
  - **Authors:** an authoring studio for lessons, questions and labs with versions, a skill graph and a two-person review; eBook and course drafts; earnings.
  - **Learners:** weekly leagues and tournaments, Q-Code Quest, a daily word-tile game, Q-Lang decks, StudyMate labs, a guided-hints study helper, a TechKids code lab, and the Olympiad daily challenge and contests with certificates.
- **Progress tracking index** (`docs/progress-tracking.md`): which doc shows what is built, what is left and how each stays current.
- **Stage 1 (foundation) complete:**
  - **Account pages:** profile, password change, optional two-step verification for every adult, notification choices, sign-ins with "sign out of other devices", data export, account deletion with a 14-day grace period; home pages for parents, teachers and schools.
  - **Billing operations:** see each plan period on the billing page, switch renewal reminders off or on, extend or change plan, download receipts; reminders 14 and 3 days before a plan ends; an email when a payment fails; daily reconciliation; VAT (7.5%) shown on every receipt.
  - **Admin and finance consoles:** users and staff roles, school verification, price book with history, feature switches, audit log search and export, role preview; finance overview, orders and refunds that need a second person to approve.
  - **Safeguarding and support:** "Report a concern" for children and adults; a safeguarding queue with 1-hour, 4-hour and 24-hour targets and paging for urgent reports; case actions and incidents; consent look-up and withdrawal; a support desk with replies, notes and canned answers, account look-up and school onboarding.
  - **Foundation extras:** one consent module with a granted/withdrawn trail; sign-in codes by email when an SMS can't be sent; Termii delivery reports; age-band names and descriptions; a two-child demo family on the Family bundle.
- **StudyMate:** placement test that builds your roadmap; roadmaps that tick off as you learn; spaced review that brings questions back before you forget them.
- **Assignments and rewards:** teachers set topics or modules for a class and see each learner's best score; learners see their work, XP, level and badges.
- **ExamPrep mocks:** timed CBT practice that feels like the real thing (one question at a time, flags, autosave, server clock) with a report of what to revise.
- **MindGames:** chess against the computer at three levels, checkmate puzzles, and Q-Maths Quest — no chat, no strangers.
- **Library and reader**, **TechKids project boards** and **portfolio**.
- **Lesson plans and resources** for teachers and tutors: plans drafted from any StudyMate topic, and printable worksheets for every lesson.
- **Ideal file set** (`docs/ideal-file-set.md`, generated): every planned file with its status and the files still needed.
- **Content tracker** (`docs/content-tracker.md`, generated): every subject, course, topic and module with its current title and how complete it is, for all modules; updated with `composer content` and checked in CI.
- **Build maps in the spec docs:** each canonical spec doc ends with its requirements, marked built, partly built or planned with the build step and the files that deliver them; a test keeps every "built" claim true, and the functionality summary shows spec coverage per doc.
- **Runbooks** for every alert and routine task (23 files in `docs/runbooks/`).
- **Functionality summary** (`docs/functionality-summary.md`, generated): live, described, shell and unbuilt counts for content, catalogue, pages, handlers and API.
- **a0_saas_dev.md and a0_saas_biz.md** replace the New SaaS guides: one workflow from brief to launch, a canonical-doc map, every integrated service with its local stand-in, every deployment option, and how each business process runs in the product.
- **Age-band themes (step 0.5):** learner pages adapt to Little Explorers, Junior Builders, Teen Innovators and Senior Achievers (larger type and tap targets, read-aloud for ages 5–11); `/admin/ui` design-system gallery; automated axe-core accessibility check in CI (light, dark and phone, no violations).
- **Phone codes (step 0.7):** adults verify a phone number by SMS code and can sign in with a texted code; numbers stored encrypted; Termii in production, a log driver locally.
- **Class-code sign-in (step 0.7):** teachers create classes with join codes and add learners with picture passwords (school-agent consent); learners sign in at `/class-login` on any school device.

### Fixed
- Money paid for something that could not be granted (for example a tutoring booking already paid on another invoice) is now booked as a refund due, so the ledger always balances and finance sees it.
- A price changed twice in the same second no longer fails; new prices apply straight away.
- `auth_decrypt()` returned an error instead of "no value" for damaged cipher text; dark-mode contrast of the pre-launch bar and form errors.
- **CI on every pull request and push** (`.github/workflows/ci.yml`): syntax, architecture check, scaffold check, dependency audit, fresh MariaDB migrate and seed, data-dictionary check, PHPUnit, smoke and end-to-end journeys.
- **Authorisation in one place:** `can()` checks role → relationship → entitlement → consent for StudyMate, TechKids, reports, billing and tutoring; minors need active guardian consent to study.
- **Architecture check** (`composer arch`) and unit tests for the core includes (bootstrap, database, security, validation, translation, views, features, audit, events, authorisation); generated data dictionary (`docs/data-dictionary.md`).
- **Docs consolidated:** one doc per topic — hosting-guide (VPS + cPanel), release-management (branches, CI, releases), devops-guide (with roadmap), saas-review (with rating); 20 ADR files; safeguarding rule IDs (SG-01–SG-14); docs that quote prices or course counts are tested against the sources.

### Changed
- **One domain: iqskool.com.** Contact and support email is support@iqskool.com (site, receipts, config); demo accounts use @demo.iqskool.com; user-made pages are served from usercontent.iqskool.com.
- Billing docs now describe prepaid terms with renewal reminders everywhere (they still described auto-renewal and dunning).
- **Every subject and course is ready to subscribe to:** all 200+ topics of the 32 outline subjects and all 140 modules of the 19 outline TechKids courses have a description and time estimate. Subject and course pages show the price and access panel (Free taster, plan prices for 3/6/12 months, family plans) and what comes later (lessons, labs, activities, quizzes). Public level and course pages list topics and modules with descriptions.
- **Build status, step by step:** `docs/a0_dev.md` §2b lists every step in order, marked done, partly done or not started, with what is built and what is left.
- **Learner dashboard core:** `/learn` home (plan, streak, minutes, accuracy, continue where you left off, subjects, courses, live sessions); StudyMate subjects by level, topic lessons with worked examples, practice with hints and explanations, mastery at 80%; TechKids catalogue for the learner's age, course pages and modules with code, a challenge and a quiz. Free opens the first topic and Module 1 everywhere.
- **Content:** 4 full StudyMate subjects (Elementary Mathematics and English, Middle School Mathematics and Basic Science: 33 topics, 165 practice questions) and 4 full TechKids courses (Scratch, Python, Web Design, Data Analysis: 29 modules, 87 quiz questions); summary, outcomes, exams and topics for the other 32 subjects.
- **Tutor dashboard core:** schedule, complete (notes, homework) and cancel live sessions; week schedule; learners' 30-day progress; reviews and ratings from parents. Migrations 074, 185, 186 and demo seeds.
- **Local setup Option B:** Nginx + PHP-FPM (`infra/nginx/iqskool-local.conf`) and XAMPP/Apache (`public/.htaccess`, `infra/apache/iqskool-local.conf`) configs, tested on real Apache and Nginx.

### Fixed
- Coloured chips (plan tier, results, medals) were overridden by the base chip style and showed grey.
- **Billing and Paystack checkout (step 0.9):** every plan, course, Resource Hub item and tutoring booking is bought for 3, 6 or 12 months (tutoring 3 or 6), paid upfront with no auto-renewal; Paystack verify + signed webhook, idempotent confirmation, ledger, receipts, billing pages; local mock gateway.
- **Plans now control access** to StudyMate, ExamPrep, MindGames, Olympiad and TechKids pages (upgrade panel when the plan is too low; plan and end date in the top bar).
- **Courses are booked individually** with an access end date; **eBooks and software** are one-off purchases for a child or an adult.
- **Tutor marketplace:** top 3% / 10% / 20% appraised tutors with the required courses can be matched for live tutoring for any exam (3 or 6 months) and publish StudyMate subjects that earn monthly royalties.
- **Child sign-in (step 0.7b):** parents add children with a PIN or picture password, trust family devices, and children sign in from a profile picker; lockout emails the parents.
- **Social sign-in hardened:** verified ID tokens (Google, LinkedIn), Facebook `appsecret_proof`, one redirect URI, link and unlink providers on `/account/security`, `scripts/oauth-check.php`.
- **Reports:** study, MindGames and Olympiad reports for parents and learners with charts, tables, print, and expiring read-only share links (`/report`).
- **EdNet appraisal:** IQSkool Educator Standards, school cycles, self-review, evidence, goals, lesson observations, appraiser sign-off, educator acknowledgement, private self-appraisal.
- **EdNet courses:** 17 courses (68 lessons, 204 quiz questions) for educators, parents, school leaders, children’s homes, special-needs carers and managers; signed Ed25519 certificates; CPD log; staff course progress; public certificate verification (EdNet and Olympiad codes).
- Real tables for learning events, MindGames, Olympiad, appraisal, courses and credentials; migrations 179–181; demo activity data.
- **Sign-up and sign-in:** email + password with email verification; Google, Facebook and LinkedIn sign-in; students 13–17 approved by a parent by email; password reset; lockout and rate limits; two-step verification (authenticator app) for staff; local "Dev sign-in" for testing. Migrations 171–178.
- **Dashboards for every role** (learner, parent, teacher, tutor, school or club, judge, sponsor, author, game manager, exam manager, admin, safeguarding, support, finance) with a premium sidebar, top bar, role switcher and 164 inner pages that show what each page will do; all from `config/dashboards.json`.
- **Demo accounts** for every role (`seed-demo`), `scripts/auth-smoke.php`, `scripts/create-user.php`, Composer scripts (**Option C** local setup), Mailpit in the Docker stack by default.
- `docs/efficiency-and-qa.md`: duplicates and overlaps to merge or rework, and the QA checks to run before every push.
- **Public website** built: home, every module page, the Resource Hub catalogue, StudyMate levels, TechKids course library (23 courses), exam pages, pricing from the price book, audience pages, help centre, legal drafts, search, status, contact and school-demo forms.
- **Database foundation:** 62 MariaDB tables, migrate and seed scripts, reference data (price book, levels and subjects, courses, exams, Resource Hub categories).
- **Local development:** Docker stack, Makefile, dev router for PHP's built-in server, smoke test.
- **Resource Hub** module (eBooks, software, ed-tools; own and affiliate) and TechKids courses: Data Analysis, Computer Networking, Project Management, Business Development, Business Intelligence, IoT and Robotics.
- Full documentation set: architecture, database (MariaDB), API, client requirements, operations, prompt log, dev timeline and supporting docs.
- `scaffold.py` and the complete placeholder file tree (pages, handlers, API, migrations, tests, content folders).
- Landing page: bulk plans row (Family, Family Plus, Teacher Pro, School).

### Changed
- Admin tools split into team dashboards: `/author` (was `/creator`, `/admin/content/*`), `/game-manager`, `/exam-manager`, `/safeguarding`, `/support`, `/finance`; `/parent/library` merged into `/library`.
- Product renamed from IQBoom to **IQSkool**.
- Landing page prices: Elite ₦6,500, Genius ₦9,000; FAQ ages 5–18; EdNet card.

### Known issues
- Dashboard pages show their purpose and planned features until each step in `docs/a0_dev.md` builds the tools; checkout, API endpoints and handlers for later steps still return 501.
