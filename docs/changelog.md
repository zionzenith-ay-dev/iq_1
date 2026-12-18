# IQSkool — Changelog

> Owner: Tech lead · Last reviewed: 2026-12-03 · Status: Current
> Purpose: what changed in each release, in plain words. Format: [release-management.md](./release-management.md). Newest first.

## Unreleased

### Added (PL-086)
- ExamPrep Overview (/learn/examprep/overview): key concepts, formulas and rules, topics and subtopics, practicals, key points and tips for an exam and subject, with sample questions and three score cards (your mocks, IQSkool best and average from 5 sittings, last real exam with its source).
- Sample questions on public exam pages, and the latest real WAEC and NECO pass rates with links to their sources.
- End-of-term mock: choose the 1st, 2nd or 3rd term.
- Lesson files: a lesson can list pictures, video, audio, PDFs or links; the section only shows when it has files.
- Header bands with numbers and tabs on every ExamPrep, eTutoring (learner, parent, educator) and MindGames page.

### Changed (PL-086)
- Yoruba, Hausa and Igbo Sqrabble word lists roughly doubled (259, 291 and 219 words).
- StudyMate lessons and TechKids modules: a lesson map with "Got it" ticks and coloured boxes for each part, the worked example, key points and the finish.
- Sidebar links that open a sub-menu have their own icon colour.
- ExamPrep exam cards: Mocks and Overview side by side; "About this exam" opens the right page.

### Added (PL-085)
- Sqrabble language packs: English, French, Yoruba, Hausa, Igbo and Nigerian Pidgin, each with its own letters, tile values and bag. Letters with marks (ẹ, ọ, ṣ, ɓ, ɗ, ƙ, ị, ụ, ṅ) are one tile and have their own buttons. The non-English packs are beta word lists waiting for native-speaker review.
- A read-only TechKids portfolio link (/portfolio?t=…): first name, project stories, milestones and skills. A parent (or an adult learner) creates it for 7, 30 or 90 days, sees how often it was opened and can turn it off.
- /learn/techkids/activity: a TechKids activity timeline, under TechKids in the learner sidebar.
- `php scripts/stale-files.php --delete` removes old files that an upgrade left on a server.

### Changed (PL-085)
- Qcrabble is now called Sqrabble.
- Q-fit: a full-width media centre (photos, Facebook, YouTube) after the tracks, with a link to the photo page; events have their own section. A folder's index page now wins over an old file of the same name (this was why the live page showed "marketing.qfit.features_title").
- TechKids learner pages share one header with numbers and tabs; the course list is a compact photo grid with "Keep going" cards; course overview, what you will learn, projects and price fold away as accordions on the learner and public course pages; portfolio items show their story, milestones and skills.

### Added (PL-084)
- /pricing-v2: Super in the compare table, with a "StudyMate class categories" row.
- The add-ons modal is a checklist: tick a TechKids course, an EdNet course (3 months) or a Resource Hub item and it goes straight into the cart; untick to take it out.
- Learner sidebar: "My progress" (/learn/progress) groups Assignments, Rewards, My growth plan and My reports.
- /curriculum: a sidebar with Class, Subject and Game types; topics are numbered.
- Q-fit media card: a photo stage with 6 numbered thumbnails, and Facebook and YouTube media centres.

### Changed (PL-084)
- IQ-Word is now called Qcrabble.
- Every parent item in a dashboard sidebar opens and closes when its chevron is clicked.
- The Family & school plan button sits on the right edge of /pricing-v2 and opens as a drawer.
- /curriculum no longer shows its title and lead or the StudyMate/MindGames tabs.
- Footer: EdNet for educators, IQSkool for schools and Pricing removed.

### Added (PL-083)
- The Super plan can be bought: "Choose Super" on /pricing-v2 puts it in the cart; checkout offers 12 months only (₦349,250, $250). One student, everything in Genius, and every StudyMate class category from Elementary 1 to A-Level.

### Changed (PL-083)
- StudyMate opens every class category for a learner on Super (other plans still open only the learner's own category).
- The cart names the plan's real term ("Super plan, 12 months"); /parent/billing lists Super with its yearly price. /pricing (v1 reference) does not show Super.

### Added (PL-082)
- A Share button on /curriculum (WhatsApp, X, Facebook, LinkedIn, email, Copy link, the phone's share sheet).
- /account/invite: an invite link with the products to show first (StudyMate, MindGames, TechKids, Resource Hub, EdNet), opening a new /invite page.
- MindGames Lab (/play/lab) for Elite and Genius: the game curricula level by level with practice links.
- /pricing-v2: a Super plan footnote ($250 a year, every StudyMate class category, reserved) and one add-ons modal with an accordion list.

### Changed (PL-082)
- /pricing-v2: Elite is Recommended, Genius is Special; the Family & school builder starts closed; IQ League tables are now Elite and Genius (Pro keeps the Weekly Cup).
- /curriculum: coloured class and subject filter bars.
- Footer: Q-fit Academy is last in Products; Blog → Study Forum; Specialists added to Services.
- Dashboard: the "At a glance" button is coloured.

### Added (PL-081)
- /curriculum (footer, Products): every StudyMate topic by class and term, and the MindGames curricula (Chess 7 professional + 5 extreme levels, the licensed word-board game, IQ Ninja belts).
- /admin/curriculum: switch subjects on/off and move or hide topics per class (migration 257 `cur_topic_settings`).
- A Studybox box with a count in the learner top bar (Planner, My Diary, Capacity Builder, Study Forum, Roadmap).
- ExamPrep: Set date for the next mock, Standard/Advanced/Genius/Super-kid levels with their own questions (`ep_items`), and one End-of-term mock card chosen by the learner's class and term.

### Changed (PL-081)
- ExamPrep: one self-started mock per calendar month.
- Learner sidebar: Chess, IQ-Word, IQ Ninja and Olympiad (with the weekly league) are their own MindGames links.
- /pricing (v1) is kept for reference in the developer dashboard; site links and the sitemap use /pricing-v2.

### Added (PL-080)
- /pricing-v2 is live: Free, Pro, Elite and Genius priced per class category from the price book, with a collapsible Family & school builder in the right sidebar (per-student plan and add-ons, group discounts) and a review-and-pay page (/group-plan).
- Payment-ready group subscriptions (migration 256): group plans, members, add-ons, discounts, USD transfer accounts (Grey, Cleva) for finance, and `bil_subscriptions.group_plan_id`. Paystack or Flutterwave online, or a USD invoice confirmed by finance.
- A collapsible right sidebar on dashboards, with the admin Layout manager (/admin/layout) to switch it off per dashboard.
- My Studybox (/learn/studybox): planner with study modes, reminders and a tracker; My Diary; Capacity Builder; a pre-moderated Study Forum; and the roadmap as a tab.
- The Final Round in Practice: an end-of-term test over every topic of a term, two attempts, 70% to pass.

### Changed (PL-080)
- Standard plan removed (split into Free and Pro); the nav Pricing link opens /pricing-v2.
- StudyMate: a premium hero per class category, subject pills with Basic/Advanced/Mastery %, and a learner card (name, age, class, plan, metrics, trackers) in the right sidebar.
- "My roadmap" in the menu is now "My Studybox"; Tutor subjects moved under eTutoring.

### Added (PL-079)
- A Free onboarding plan card on /pricing: StudyMate curriculum and subject outlines, and MindGames limited to 5 games a week in any 2 of Chess, IQ-Word, IQ Ninja and IQ League.
- A weekly MindGames allowance for Free learners (migration 255 `mg_free_plays`), with a "games left this week" banner on the MindGames pages.
- `/pricing-v2`: a static, noindex pricing proposal with Free, Standard, Pro, Elite and Genius priced for Elementary, Junior Secondary, Senior Secondary and A-Level. Term pickers work without JavaScript, and there is a simple comparison table and add-ons.

### Changed (PL-079)
- /pricing: the tenure, class category and age filters sit in one row on wide screens. Two banner sentences were removed.
- The Free plan is now outlines only in StudyMate (no lessons, practice, quizzes or placement test). IQ-Word, Q-Code, word tiles, Word Grid, Leagues and the Weekly Cup are open to Free learners within the weekly allowance.
- The StudyMate and MindGames nav links are no longer bold.

### Fixed (PL-078)
- **No more stuck 419/500 in developer mode:** a broken session file is replaced with a fresh session; sign-in, role switch and 2FA recover if the old session cannot be deleted; an out-of-date form from our own page goes back to that page to try again; sign-out works from a stale page; pages with forms are not cached by the browser.
- **After sign-in** the remembered page is used only if the new user can open it (no more admin 403 for the next person).
- **An error half-way through a page** now shows one clean error page instead of an error page inside a half-drawn one (which looked like broken styling). With `APP_DEBUG=1` on local/staging it names the cause.

### Changed (PL-078)
- /pricing: the "For families, teachers and schools" heading is gone; the family column lines up with the other plans.

### Changed (PL-077)
- **/pricing banner is back as before:** the "Subscription: StudyMate + MindGames" card and the "Premium add-ons" card with their text and chips (the PL-076 slim strip is gone).
- **Premium plan cards:** equal heights with buttons in line, a "Recommended" badge on Pro, filled buttons in each plan colour, a tidier family/teacher/school column, and a "Good to know" row (secure Paystack checkout, no auto-renewal, one class category per learner, start free).
- **Course fee table:** bolder names and fees, outline Select buttons, tighter rows.

### Added (PL-076)
- **IQ Ninja hub** (`/play/ninja`) and an IQ Ninja group in the learner sidebar with Q-Maths Quest, Q-Code Quest, Word tiles and Word Grid under it, so MindGames is shorter. Dashboard items can now set `nav_top` and `parent` in `config/dashboards.json`.
- **Specialist in the demo "switch role" bar:** one click signs in as specialist@demo and opens `/specialist`.

### Changed (PL-076)
- **Pricing page slimmed:** (the strip was replaced by the original banner again in PL-077) no "Who is it for?" guide, 4 features per plan, shorter copy, the fee table shows 8 rows with "Show all", prices full size.
- **Locked StudyMate categories are greyed** (not only disabled).
- **Q-Lang is out of IQ Ninja** and the menu; the page is hidden.
- **IQ-Chess is called Chess again.** The word game stays IQ-Word ("Sqrabble" was not used because it is too close to a trademark).

### Added (PL-075)
- **Class category and student age on /pricing:** after the 3 / 6 / 12 months toggle, two menus choose the class category (Elementary, Middle School, High School, A-Level, with their ages) and the student's age (4–19). An age picks the category. The choice goes into the cart with the plan, shows in the cart summary, and is kept on the child's profile at checkout of a single-learner plan (migration 254, `prf_learner_profiles.studymate_level`).
- **Special-kid onboarding (compulsory):** before any special-needs programme, the parent asks for a free 60-minute session with a specialist, the parent and the child. They list the child's needs and free times. The specialist books it, then records an evaluation, the confirmed needs, a weekly schedule map and the next step (subject-specific support, general learning training, or both). Table `en_special_onboarding` (migration 254), handler `/handlers/special-onboarding`.
- **Specialist dashboard** (`/specialist`, `/specialist/onboarding`, `/specialist/mentees`) for approved mentors with the special-needs specialism, and a demo account `specialist@demo.iqskool.com` with a one-click button on `/dev`.

### Changed (PL-075)
- **Specialists are the last section of eTutoring** for parents (`/parent/etutoring#specialists`), onboarding first, then programmes. `/parent/mentoring` redirects there.
- **StudyMate shows only the learner's class category.** The other categories are locked tabs; their pages say they are not in the subscription.
- **Educator course list (`/courses`):** hero with counts, "Continue learning" strip, course cards with audience tabs, search, show (all, mine, available, completed) and sort.
- **Tutor resources (`/teach/resources`):** kind tabs with counts, search, level, subject and sort filters, rows grouped by subject, 30 a page with page links.
- The demo specialist has a signed-off appraisal and the required courses like every listed tutor, so the tier check keeps her listed.

### Added (PL-074)
- **Canadian dollar and Egyptian pound** in the currency menu (C$ and E£), with market rates against the naira. Naira stays the billing currency; other currencies are shown for reference.
- **Add to cart on listing cards:** every TechKids course card (`/techkids`, `/techkids/courses`) and every priced IQSkool resource card on `/resource-hub` has its own Add to cart button and returns to the same list.
- **Resources tab on /pricing:** the course-fees section is now two tabs, "TechKids course fees" and "Resources". The Resources tab lists every IQSkool eBook, eWorkbook, Ed-tool and software item with its one-off price, a type filter and a sort (featured, price low–high, price high–low, A–Z). It works without JavaScript and updates instantly with it.
- **Specialist programmes managed in the database:** migration 253 adds a short card summary (140 characters) and a display order to `en_mentor_offers`. Mentors write the summary at `/tutor/mentoring`; admins can edit it, reorder, pause or close any programme at `/admin/mentors` (`/handlers/mentoring-offer-admin`). Three more demo programmes (`tutoring_samples_specialists.sql`).
- **HeidiSQL install steps** for XAMPP on Windows in `docs/local-setup.md`, with fixes for the common errors.

### Changed (PL-074)
- **Resource Hub items are one-off purchases:** an eBook, eWorkbook, Ed-tool or software item is bought once at `rs_items.price_minor` and is the buyer's to keep (no 3/6/12-month terms, no end date).
- **EdNet:** "Book a specialist or eTutor" is its own section before "How it works", three cards a row, each with one line of text, at most two area chips and a compact Add to cart. A link under the cards leads to weekly eTutor classes.
- **MindGames:** the Flagship competition card is split in two — the text and button on one half, a photo on the other.
- **Names:** the word game is **IQ-Word** and chess is **IQ-Chess**; only the IQ-Ninja games keep the Q- prefix.
- **Navigation:** StudyMate and MindGames are bold in the main menu to mark them as the subscription modules.

### Fixed (PL-074)
- Saving a mentoring programme for an audience that the database does not accept (talent, skills, course and field, leadership) failed. The programme form now offers only the five programme audiences the table accepts; a mentor's specialisms still use the full list.
- Contrast of the course count on the active fee tab.

### Fixed (PL-073)
- **Database on XAMPP:** five tables added in migrations 249–250 (sponsor members, seats and prizes; growth plans and their items) took the server's default collation. On XAMPP's MariaDB (`utf8mb4_general_ci`) a join between them and older tables failed with error 1267 "Illegal mix of collations". Migration 252 converts them to `utf8mb4_unicode_ci`, like every other table, and `install.sql`, `schema.sql` and `upgrade.sql` include it.
- **School OneRoster download without PHP's zip extension:** it crashed with `Class "ZipArchive" not found` on PHP builds without zip (some XAMPP set-ups). It now uses a built-in zip writer when the extension isn't loaded.

- **Accessibility:** the audience label on specialist cards (EdNet → Schools) is readable in dark mode, and the growth-plan and escrow links on the parent mentoring page are full-size buttons with space between them for touch.

### Changed (PL-073)
- **PHP 8.2 supported:** `composer.json` now needs PHP 8.2 or newer (production still runs 8.3), so `composer install` works on XAMPP's PHP 8.2 without extra flags. The whole site and every sign-in journey were tested on PHP 8.2 with XAMPP's MariaDB 10.4 settings.
- **Local set-up guide:** the XAMPP section covers PHP 8.2, the `zip` extension, using root with an empty password, importing `install.sql` in phpMyAdmin, and what was tested.

### Added (PL-073)
- `tests/Unit/MigrationRulesTest.php`: every migration must give each new table `utf8mb4` / `utf8mb4_unicode_ci` and avoid syntax that only one database server understands (`ADD COLUMN IF NOT EXISTS`, `UUID`/`INET` column types, `RETURNING`, MySQL-only or MariaDB 11-only collations). `tests/Unit/ZipBytesTest.php` checks the built-in zip writer.

### Added (PL-072)
- **TechKids levels and new course fees:** courses are grouped as **Pro-1, Pro-2, Elite-1, Elite-2 and Genius** (migration 251, `tk_courses.level`) with the client's fees: from ₦25,000 (Computer Literacy) and ₦50,000 (the other Pro courses) to ₦60,000–₦80,000 (Elite) and ₦80,000–₦100,000 (Genius). Course cards, course pages, the /pricing fee table and the cart show the level.

### Changed (PL-072)
- **Subject diary in strict order:** a lesson opens only when every earlier lesson in the diary has been read. Later weeks show "Not yet open"; opening one by link, or marking it read, is refused with a pointer to the lesson to read first.
- **Q-Word is the English vocabulary game:** MindGames and the game page say it builds English vocabulary and that more languages are coming. It keeps its own name; it is not branded with another game's trademark.
- **Dashboards look more finished for every role:** stat cards fill their rows with no gaps and carry a quiet accent; tables have a calm header and row hover; outcome lists run in two columns; the "Continue where you left off" card is one clear call to action; locked badges and weeks are easy to read.

### Fixed (PL-072)
- **Broken shortcut cards on dashboards:** the dashboard link card and the word-game letter tile shared the class `tile`, so on dashboard pages the shortcut cards (learner "Continue", parent and school shortcuts, rewards badges) were squeezed to 52 px. The dashboard card is now `nav-tile`.
- The rewards page shows this week's XP with thousands separators.

### Added (PL-071)
- **Subject diary — lessons start here:** each StudyMate subject page opens with a diary: three terms of weekly lessons, a revision week and a test week per term. Every week shows Done, This week, Open, Locked (not in your plan) or Coming soon, with a "Start lesson" button; lesson pages show "Subject diary · Term X · Week Y" with the previous and next lesson. A subject can set its own terms in `subject.json` (`diary.terms`).
- **Mentoring for development:** mentoring programmes now name their development areas — strengths, talent, skills, career choices, course or field selection, study and learning, confidence and wellbeing, leadership — each with its topics. A mentor keeps a **growth plan** per mentee (`/tutor/growth-plan`): strengths rated across eight domains with evidence, interests and aspirations, and steps by kind (training, opportunity, activity, reading, milestone) with status and dates. Families see it read-only at `/parent/growth-plan`, and the learner sees it at **My growth plan** (`/learn/growth`). Migration 250.
- **Real consoles for game managers, sponsors and safeguarding:** the game-manager pages (overview, puzzles, quests, words, leagues, tournaments, seasons, contests, integrity, ratings), the sponsor pages (overview, seats, prizes, impact with a CSV download — counts under 5 are hidden) and safeguarding moderation and AI review now show real data and actions instead of placeholders. Migration 249 adds sponsor members, seats and prizes.
- **Demo content for every role:** labelled sample lesson plans and assignments for the teacher and tutor, author drafts and items in review, a sponsor with seats and prizes, posts waiting for moderation, an AI conversation flagged for review, and a mentoring subscription with a full growth plan.

- **Add to cart from every offer's own page:** a TechKids course, a paid Resource Hub item, an EdNet course and each specialist programme now have one clean "buy box" (price in your currency, term or hours, Add to cart, then "In your cart"). The /pricing pop-ups add to the cart too, and the cart pays for everything in one checkout. Children never see it.
- **Specialists on /ednet:** Ed-specialists work with a child one to one, by the hour, for academic, skill or ability development. Open programmes are listed with hours a month and 1 or 3 months, ready to add to the cart.
- **Testimonials in the database:** `mkt_testimonials` and an admin page (`/admin/testimonials`). The six samples stay labelled; a real testimonial needs the person's consent.
- **Currency button in the social bar:** a `$` button between search and the cart opens a row of currencies to the side; prices across the page switch at once.
- **Order pop-ups on /pricing:** an add-ons section shows TechKids, EdNet and the Resource Hub side by side. EdNet courses and Resource Hub items open order forms in a pop-up (pick the item and 3, 6 or 12 months, see the price, go to checkout), and a "Who is it for?" guide points families, schools, teachers and coders to the right place.
- **Testimonials on /ednet:** parent and student testimonials replace the school demo section. They are labelled samples until launch; the demo request form now opens in a pop-up from the Specialists hero.
- **Architecture and live-development guide** for the dev team: `docs/architecture-guide.md` (also at `/dev/guides`) — what the front end and back end are built with (a modular PHP monolith with server-rendered pages and small JavaScript modules, not microservices), module boundaries, safe changes on the live site (feature switches, expand-only migrations, canary deploys, rollback, freeze windows), quality gates and the upgrade path.
- **Choose a plan adds it to the cart:** every plan card's "Choose this plan" puts the plan (Pro, Elite, Genius, Family or Family Plus) in the cart; checkout then asks the visitor to sign in or sign up and returns them to checkout to pay, or they can continue free. Family plans in the cart cover the children you tick.
- **Announcement bar managed in the database:** admins add, schedule, edit, end, archive and restore announcements at `/admin/announcements` (migration 246, `ntf_announcements`). Several live announcements rotate in the top bar by priority, with pause and next buttons; expired ones stay on record.
- **Prices in your currency on every page:** the currency menu now converts prices across the whole site (pricing, home, course pages, Get a Tutor, eTutoring, mentoring, Resource Hub, plan copy, help and FAQ answers) and there is a compact menu in the footer. Exchange rates were reviewed on 15 Dec 2026 and `scripts/currency-check.php` warns when they are more than 30 days old.
- **Tutoring prices on /pricing:** a short section with "from" prices for Get a Tutor (per hour), eTutor group and private classes (per month) and special-learner training (special-needs class per month, mentoring per hour).
- **Cart icon** at the end of the floating social bar, after search, with a count badge.
- **Pricing: subscription vs add-ons, Select buttons and a cart:** the pricing page opens with a clear banner — a plan is the subscription for StudyMate and MindGames; TechKids, Resource Hub and EdTech are premium add-ons you pay for only if you want them. Each TechKids course in the fee table has a **Select** button that puts it in a new `/cart`, where you can add a plan and pay for everything in one checkout. A bought course is the learner's to keep; module 1 of every course stays free.
- **TechKids course fees set from the market:** a weekly rate × course length (Pro ₦3,000, Elite ₦3,500, Genius ₦4,500 a week, rounded to ₦5,000), in line with Nigerian kids' coding classes; for example Python (12 weeks) is ₦35,000.
- **Currency menu:** prices on `/pricing` and `/cart` can be shown approximately in US dollars, euros, Ghanaian cedis, South African rand or Kenyan shillings; payment stays in naira.
- **Pictures and names:** the home StudyMate and TechKids pictures are swapped, StudyMate has a new photo beside its steps, and the EdNet tabs now read Specialists and eTutors. Tab bars have a tinted background and a rule beneath them so they stand out.

### Changed
- **Q-Word:** the word board game is now called Q-Word (the classic crossword-style tile word game), alongside Q-Maths, Q-Code and Q-Lang.
- **Premium cart:** item count, steps to checkout, item cards with pictures, plans as cards that update the cart straight away, a summary card with trust notes, and an empty state with three next steps.
- **Pricing top:** only a currency menu sits above the plan banner, with no text around it.
- **TechKids track cards** on /techkids use the same card format as the course library (photo, tier badges, fee).
- **MindGames "What you get":** a premium card per game (Chess, Word Duel, IQ Ninja, League) with the skills it builds and its own play button, then the Olympiad.
- **Pricing page starts with the plans:** the heading, intro line and currency menu above the subscription and add-ons banner are gone, so the two banner cards sit at the top. Prices can still be shown in another currency from the menu at the foot of every page; the 6- and 12-month discounts show on the period switch.
- **WhatsApp support number:** now +234 803 066 0006, the same as the phone line.
- **CI runs once per push:** a push to a branch with an open pull request used to start CI twice (once for the push, once for the pull request), about 40 Actions minutes each time. CI now runs on pull requests and pushes to `main`, and can be started by hand for other branches.
- **Launch date:** IQSkool now launches in Nigeria on **1 January 2027** (was April 2027); the announcement bar, FAQ, help and planning docs are updated (migration 247 updates the stored announcement).
- **Contact details:** support email is now info@iqskool.com and the phone number 0803 066 0006, everywhere on the site and in the docs.
- **Signing in keeps your cart and brings you back:** signing in (or signing up) used to start an empty session, so the cart and the page you were heading to were lost; both are now kept.
- **Footer:** Resource Hub, Service status and What's new moved from the footer's Product list into the developer dashboard (`/dev`) Tools menu.
- **StudyMate pictures:** IQSkool's own classroom and home-study photos on the StudyMate page and the home StudyMate spotlight.
- **EdNet page:** all four heroes (Main EdTech, Parents, Specialists, eTutors) are on the page one after another; the tabs now hold only "What you get", and the school demo form follows the tabs.
- **Home page:** the "Popular TechKids skill tracks" section is removed; the tracks stay on `/techkids`.
- **Plans no longer unlock TechKids courses.** Pro, Elite and Genius cover StudyMate and MindGames; each TechKids course is bought on its own (migration 245 allows the new invoice line type).

- **EdNet hub:** one `/ednet` page with Main EdTech, Parents, Schools and Teachers tabs, each with its own hero and "What you get"; the school demo form sits in the Schools tab, and `/parents`, `/schools` and `/teachers` redirect to their tab.
- **Q-fit Academy media and Event Hub:** a media card (sample photo library, Facebook, YouTube) beside the Event Hub (upcoming events and the archive), a full media page with a photo viewer, an events page, and club registration for Akobo or the University of Ibadan (`qf_events`, `qf_registrations`). "What every Q-fit member gets" is removed.
- **Get a Tutor:** `/get-a-tutor` with student categories, special classes in English, Yoruba, Mathematics, Science and Commercial subjects billed per hour (confirmed rates in `en_class_rates`), and bookings stored in `en_class_bookings`.
- **`composer db:reset -- --yes`** (local only): drops and re-creates an empty database; `composer migrate` now explains MariaDB's "Tablespace is missing for a table" error (a damaged XAMPP data folder) and points to it.
- **Navigation:** search moved from the header bar to the end of the floating social bar; EdNet now comes before Pricing.
- **TechKids course fees:** every TechKids course has its own one-off fee in the price book (`techkids.<slug>`, proposed amounts to confirm), shown on course cards, course pages, home tiles and a new course fee table on `/pricing`. The TechKids page no longer has the course library section or the "Included in" plans line.
- **StudyMate class categories:** Elementary, Junior High School, Senior High School and A'Level cards replace "What you get".
- **MindGames leaderboards and flagship card:** tabbed top-10 boards for the Weekly Challenge, Monthly League and Olympiad from real results; the IQSkool Olympiad is a special flagship card. "Weekly Cup" is now "Weekly Challenge", "Word-tile game" is now "Monthly League", and "What each game builds" is removed.
- **Home page:** the "Find the right courses" finder is removed.
- **Start Free and free onboarding:** the header button now says "Start Free" and opens a new `/start` page with a limited launch offer, what the free account includes and the four onboarding steps.
- **One-row pricing with group tabs:** Pro, Elite, Genius, then a Family card whose mini tabs switch to Family Plus, Teacher Pro and School. The Free plan is no longer listed on the pricing page.
- **EdNet tabs:** Main EdTech, Parents, Schools and Teachers switch with a tab bar instead of a header drop-down.
- **Developer dashboard:** `/dev` has a sidebar with demo sign-in, environment and commands, and 14 user guides readable in place.
- **TechKids looks like the other product pages:** a learner photo hero with sample app cards, "why young makers keep coming back" and a first-term journey. The same photo now leads the home page's StudyMate section.
- **More breathing room:** pages are a little narrower with wider side margins, and the home icon in the menu has a coloured background.
- **Resource Hub sample resources:** after “A library that grows with your child” the page now shows sample eBooks, eWorkbooks, ed-tools and software from IQSkool and partner picks, and ends there. Partner cards have no shop links.
- **Q-fit Academy photos and belts:** the club’s own chess-and-taekwondo photo leads the page, and the taekwondo track now runs White, Yellow I & II, Blue I & II, Brown I & II, Red I & II, Black (1+).
- **Q-fit Academy is a chess and taekwondo club for kids, from zero to hero:** chess levels from Pawn to King and taekwondo belts from White to Black, with photos, what members get, how it will work and the waitlist. A round belt icon after the theme switch in the header opens it.
- **Pages built to keep families coming back:** StudyMate, MindGames, the Resource Hub, EdNet, and the Parents, Schools and Teachers pages each open with a photo and sample app cards, then show why learners (or families, schools, teachers) come back and what the first term looks like.
- **One FAQ page (`/faq`):** every question from every page, grouped by topic. Pages now link to their topic instead of listing questions. The footer links to it under Company.
- **Premium footer:** a one-line newsletter, Products (with Q-fit Academy and the other new features, without the products already in the main menu), Services, Company and a Contact us column.
- **Light theme by default:** the site opens in the light theme on every device; dark mode is only used when a visitor picks it with the switch.
- **New main menu order:** StudyMate, MindGames, TechKids, Resources, Pricing, then the "EdNet" drop-down (Parents, Schools, Teachers).
- **New Features in the footer:** the "Help" column became "New Features", with a link to the new **Q-fit Academy** page (since merged into Products, see above). The footer search link was removed (search stays in the header).
- **Q-fit Academy page (`/q-fit-academy`):** a coming-soon page for short daily brain workouts, movement breaks and study habits, with what it will include, how it will work, who it is for, questions and the waitlist.
- **Home page without prices:** the plan cards moved off the home page; the nav's Pricing link goes to the full pricing page. The TechKids course finder stays on the home page.
- **Fuller StudyMate and MindGames pages:** StudyMate shows how a topic works (learn, practise, prove it, remember) and the curricula it follows; MindGames shows the six thinking skills it trains. StudyMate, MindGames, ExamPrep, EdNet, Resources and TechKids each end with an FAQ.
- **Light and dark mode switch:** a sun and moon button in the site header and the dashboard top bar. Without a choice the site uses the light theme; a chosen theme is remembered (cookie `iq_theme`) and applies before the page paints.
- **Plan cards that always show:** Free, Pro, Elite, Genius, Family, Family Plus, Teacher Pro and School now appear even when the database is not installed, seeded or reachable, from a built-in copy of the price book ([config/price_book.php](../config/price_book.php), checked against the seed by a test). The cards have a coloured head, a large price, the tagline and a ticked feature list.
- **EdNet Lab menu:** the main menu is StudyMate, TechKids, MindGames, Resources and Pricing, with Parents, Schools and Teachers in an "EdNet Lab" drop-down. Products moved to the footer.
- **Full Parents, Schools and Teachers pages:** each has a hero, what you get, its plans with the 3/6/12-month toggle, getting started and an FAQ.
- **TechKids page order:** "What you get" now follows the course list.
- **Clean, classic navigation:** Products, TechKids, Resources, Pricing | Parents, Schools, Teachers, with a gradient underline on hover, an outlined "Log in" and a gradient "Start free" button. "Ed-Tech", "For" and "Hub" are gone from the header.
- **Platform roadmap page:** [/roadmap](../public/roadmap.php) now holds the "More is coming" section, linked from the footer and the home hero. On the home page it is replaced by 12 TechKids skill tracks with photos.
- **Every plan on the home page:** Free, Pro, Elite and Genius for one learner, plus Family, Family Plus, Teacher Pro and School, all with the 3, 6 and 12-month toggle.
- **Skill tracks and course photos in the database:** new tables `tk_tracks` and `tk_track_courses` and a new column `tk_courses.photo_url` (migrations 239–240, seed `tk_tracks.sql`). Run `php scripts/db-migrate.php` and `php scripts/db-seed.php`.
- **Wider audience line:** "Built for families, tutors and schools across Nigeria, Ghana, Kenya and the diaspora (US, UK, CA, EU and more)".
- **Home page matched to the client's full-page mock-up:** real photos in the hero and the StudyMate and TechKids spotlights (self-hosted, with illustrations as a fallback), a navy numbers band, regions with map pins, feature tiles with round coloured icons, course cards with level badges, ribbons, chips and a weeks and plan footer, roadmap cards with "Coming soon" corner ribbons, a centred course finder, "Recommended" and "Founding members" plan badges, a pink promise panel beside an accordion FAQ, a boxed "Why StudyMate and TechKids come first" banner and a gradient call to action. Placeholder figures and testimonials from the mock-up are not shown, and plan prices still come from the price book. The mock-up is kept in [design/home-page-client-mockup-v3.webp](./design/home-page-client-mockup-v3.webp).
- **Course photos and 24 skill tracks:** the TechKids page now shows the client's 24 skill tracks, each with a photo and its courses (tracks without a course yet say "coming soon"), followed by all 23 courses with photos. Course cards, course pages and the home page's nine featured courses use the same photos, served from the site (`public/assets/img/courses/`, copied by `scripts/fetch-course-images.php`), with IQSkool's illustrations as a fallback. The home page's "View all courses" button now goes to the full list on the TechKids page.
- **Home page from the second approved design:** a "Two flagship platforms, one mission" hero with an illustration and floating chips, special-offer strip, a dark numbers band, regions bar, StudyMate and TechKids spotlights with images, "Inside the TechKids course library" (nine illustrated cards, a level filter and a "View all courses" dialog with Pro, Elite and Genius tabs), "More is coming", pricing with a course finder and Free, Pro, Elite and Genius cards, our promise to families with an FAQ, "Why StudyMate and TechKids come first", three audiences and a final call to action. Nav links use the design's gradient text, with TechKids as a pill. Every image is an original illustration hosted on the site (`public/assets/img/home/`), and only real figures are shown. The mock-up is kept in [design/home-page-client-approved-v2.html](./design/home-page-client-approved-v2.html).
- **Support phone +234 (0)80 3066 0006** in the footer, with a working `tel:` link. The footer newsletter box now takes an email address.
- **Link and image checker:** `composer links` ([scripts/link-check.php](../scripts/link-check.php)) follows every link, image, stylesheet, script, icon and `#anchor` on the public site and runs in CI.
- **New home page from the client-approved design:** a typing hero ("Raising tomorrow's Great Thinkers…"), special-offer strip, StudyMate and TechKids spotlights, Mind Games, featured TechKids courses with a level filter, the four platforms, and an ecosystem banner, in the client colours (`#ee22e7`, `#f9b0f7`, `#ffb9fd`). It is built with IQSkool's own templates, CSS and JavaScript, uses real figures, and works without JavaScript. The approved mock-up is kept in [design/home-page-client-approved.html](./design/home-page-client-approved.html).
- **New navigation:** a home icon, Products, TechKids and Resource Hub as their own links, a search icon instead of the Search link, and a floating vertical social bar (Facebook, X, LinkedIn, Instagram, TikTok; set the pages with `SOCIAL_*` in `.env`). The footer is redesigned with the newsletter, contact details and "Powered by Bipnnov Dev-Lab".
- **One Products page:** [/products](../public/products.php) replaces the Products drop-down and covers all seven products: what each does, its plans and its launch date.
- **StudyMate quizzes and more practice:** every one of the 916 topics in all 38 subjects now has an 8-question end-of-topic quiz (no hints, 80% to pass, results saved and shown on the subject page) and 15 practice questions, answered in rounds of 5. That is 16,488 new questions: 13,740 practice and 7,328 quiz questions in total. Database: migration 238.
- **Demo data with Composer:** [local-setup.md](./local-setup.md) shows how to set up, migrate, seed the demo and serve with Composer scripts.
- **Runs on MySQL and older MariaDB:** IDs are now `CHAR(36)` instead of the `UUID` type, so the database can be MariaDB 10.4+ or MySQL 8.0.19+ (XAMPP, cPanel, Amazon RDS, Azure Database for MySQL). Existing databases convert automatically on the next `php scripts/db-migrate.php`; no data changes. CI now also tests MySQL 8.4.
- **Hosting guide for cPanel, VPS, AWS and Azure:** step-by-step installs for cPanel shared hosting (with or without a terminal), cPanel/WHM on a VPS, a plain Ubuntu VPS, and AWS and Azure (one server or managed services). See [hosting-guide.md](./hosting-guide.md).
- **Cloud settings:** `DB_SSL_CA` for encrypted database connections, `rediss://` for Redis over TLS, and `TRUSTED_PROXIES` so rate limits see the real visitor behind a load balancer.
- **Security checklist items closed:** the code and settings for every open item in [security-qa-checklist.md §18](security-qa-checklist.md) are in place. What is left needs an account, a console or a server, and is listed there by who does it.
  - **Bot protection:** sign-up, sign-in, password reset, phone sign-in, contact and newsletter forms have a hidden trap field and a minimum time before posting. With Cloudflare Turnstile keys set, a check appears on sign-up and after 3 failed tries. Children's sign-in pages never show it.
  - **Rate limits shared across servers:** on staging and production the counters live in the database when Redis is not set. Nginx limits sign-in and code endpoints at the edge, and Cloudflare WAF rules and edge rate limits are written in Terraform.
  - **Phone codes:** at most 10 codes a day to one number, a lock after 10 wrong codes in an hour across new codes, and codes only to allowed country codes (`OTP_COUNTRIES`, Nigeria by default).
  - **Session and caching:** on HTTPS the session cookie uses the `__Host-` prefix, and signed-in pages are never cached (`Cache-Control: no-store`).
  - **Spreadsheet-safe exports:** every CSV export (school reports, gradebook, partner, audit and the payout bank file) escapes cells that a spreadsheet would run as a formula.
  - **Bank account changes:** educators get an email whenever their payout bank account is added or changed.
  - **Scheduled jobs and alerts:** every cron job runs through `scripts/cron.php`, which records a heartbeat. `scripts/ops-check.php` emails `OPS_ALERT_EMAIL` about late or failing jobs, failed payouts, stuck payments, failed webhooks, low disk and error spikes. `/healthz` answers load balancers.
  - **Retention:** the daily job also removes log files after 90 days, expired rate-limit counters, rejected identity checks after 90 days, and identity documents of erased accounts.
  - **Tenant isolation test:** sign-in journey 41 has families, a school and an educator ask for another tenant's child, class or organisation in pages and forms. Every request is refused or falls back to their own data.
  - **Code and repository:** the architecture check refuses `eval`, shell commands, backticks and unsafe `unserialize`. Static analysis and code style now block the build. Gitleaks scans the whole history on every push. Dependabot updates Composer, npm, Actions and the PHP image weekly.
  - **Servers and database:** the playbook adds SSH through a bastion with named admins and hardware keys, fail2ban, automatic security updates, HTTPS only from Cloudflare, and production PHP settings. `scripts/db-grants.php` creates least-privilege database accounts: the app cannot edit or delete the audit log.
  - **Load testing:** `scripts/load-test.php` gives a quick baseline (1,314 requests a second, p95 28 ms on a development container), and k6 scenarios in `infra/load-tests/k6/` are for staging.
  - **New runbooks:** [production access](runbooks/production-access.md) and [repository protection](runbooks/repo-protection.md).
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
- Counts read naturally: "1 place left" / "3 places left", "1 item" / "4 items", "1 month" / "3 months" (new `t_count()` helper picks a `_one` copy key when the count is 1).
- Paying for a cart now empties it whatever it held (before, only carts with a TechKids course were emptied).
- **"Get an eTutor"** in the footer went to a page that does not exist; it now opens the contact form with a new "Find an eTutor for my child" topic.
- **Canonical URLs** for course, exam, help article, Olympiad event and Resource Hub item pages now keep `?slug=`, so search engines see each one as its own page.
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
