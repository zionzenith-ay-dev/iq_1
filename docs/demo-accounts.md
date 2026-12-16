# IQSkool — Demo Accounts and Demo Sign-in

> **Developers and testers only.** Don't link this file from the README, the website or anything users see. On a
> running copy the same details are on the developer hub, `/dev`, reached by the small **Developers** link at the bottom
> of the sign-in page (local and staging only; staging asks for the developer key, `DEV_ACCESS_KEY`).

How to sign in to a local or staging copy of IQSkool as any role — student, parent, tutor, teacher, school, finance, admin
and the rest — without fuss, while the real sign-in (passwords, guardian consent, staff two-step codes) keeps working
exactly as it will in production. Setup itself (Docker, XAMPP or Composer) is in [local-setup.md](local-setup.md).

**Never in production.** Demo data is refused by `scripts/db-seed.php` when `APP_ENV=production`, and the one-click
sign-in is switched off there whatever the environment says (`config/auth.php` → `demo_quick_login`).

---

## 1. Load the demo data

| Stack | Command |
|---|---|
| Docker | `make seed-demo` (or `docker compose -f infra/compose.yml exec app php scripts/db-seed.php --demo`) |
| XAMPP / Composer | `composer seed-demo` (or `php scripts/db-seed.php --demo`) |

Every demo account uses the password **`IQSkool-Demo-2026`**. Re-running the seed is safe: it refreshes the demo
records and dates (bookings, sessions and activity are relative to the day you run it).

## 2. Three ways to sign in

| Way | Where | When to use it |
|---|---|---|
| **Role buttons** | `/login` → **Developers** (small link at the bottom) → `/dev`: **Student, Parent, Tutor, Teacher, School, Specialist, Admin** | Fastest: one click, you land on that role's home |
| **Switch role bar** | Inside the app, top of every page, only in a session started by a demo sign-in: **You are the demo … · switch role** (Student, Parent, Tutor, Teacher, School, Specialist, Admin) | Jump between roles while testing a flow (e.g. parent pays → tutor sees the learner) |
| **All demo accounts** | `/dev/login` (from the developer hub) | Every account below, the demo children, and the two Paystack demo families |
| **Real sign-in** | `/login` with email + `IQSkool-Demo-2026` | Testing the real form, lockouts, the staff 2FA step |

What one-click sign-in does and does not do:

- **Same as a real sign-in:** the same session, roles, dashboards and permissions — minus the password and the staff
  two-step code.
- **Only demo accounts:** `@demo.iqskool.com` addresses and the demo children; every other account is refused.
- **Where it is on:** by default when `APP_ENV=local`; on staging only with `DEMO_QUICK_LOGIN=1` **and** a developer key
  (`DEV_ACCESS_KEY`, 16+ characters). Each developer enters the key once on `/dev`; access lasts 12 hours in a signed,
  HttpOnly cookie. Rotating the key ends everyone's access. Without a key, staging keeps `/dev` and `/dev/login` closed.
- **Hidden from users:** the sign-in page shows only a small **Developers** link; ordinary sessions never see the demo bar.
- **Never in production:** `/dev` and `/dev/login` return 404 and the link, buttons and bar are not rendered.

Staff signing in the real way are asked for a 6-digit code. Get it with `composer totp -- admin@demo.iqskool.com`
(or `php scripts/dev/totp.php <email>`); the first run enrols a secret and prints it, so you can also add it to an
authenticator app.

## 3. The accounts

| Email | Lands on | Who they are |
|---|---|---|
| `learner@demo.iqskool.com` | `/learn` | Tolu, 14, Elite plan, linked to the demo parent with consent |
| `parent@demo.iqskool.com` | `/parent` | Ngozi, parent of Tolu and Ada; has a live-tutoring booking held in escrow |
| `teacher@demo.iqskool.com` | `/teach` | Teacher at Demo Academy; also a parent (shows the role switcher); sample lesson plans, assignments and a lesson in review |
| `tutor@demo.iqskool.com` | `/tutor` | Amina, **Platinum** tutor, approved **mentor** with three mentoring programmes, a mentee (Tolu) and a growth plan |
| `specialist@demo.iqskool.com` | `/specialist` | Halima, **Platinum** tutor approved as a **special-needs specialist**: the onboarding desk (Tolu done, Ada booked, Kemi waiting), two special-needs programmes |
| `leadtutor@demo.iqskool.com` | `/teach` | IQSkool lead tutor: teacher of every IQSkool Academy class |
| `school@demo.iqskool.com` | `/school` | Admin of Demo Academy, Lagos |
| `club@demo.iqskool.com` | `/school` | Lead of Demo Coding & Chess Club |
| `judge@demo.iqskool.com` | `/judge` | Olympiad judge |
| `sponsor@demo.iqskool.com` | `/sponsor` | Sponsor: "Sample Learning Foundation (demo)" with seats at the Academy and the Club, 5 prizes and an impact report |
| `author@demo.iqskool.com` | `/author` | Content author (reviews tutor subjects); has a lesson draft, an item in review with a note and an item draft |
| `admin@demo.iqskool.com` | `/admin` | Staff (2FA): platform admin, approves mentors |
| `finance@demo.iqskool.com` | `/finance` | Staff (2FA): refunds, escrow, payouts |
| `support@demo.iqskool.com` | `/support` | Staff (2FA): support desk |
| `safeguarding@demo.iqskool.com` | `/safeguarding` | Staff (2FA): safeguarding lead; 2 posts waiting in **Moderation**, a flagged AI conversation in **AI review** |
| `gamemgr@demo.iqskool.com` | `/game-manager` | Staff (2FA): MindGames and Olympiad — puzzles, quests, words, leagues, seasons, contests, integrity flags, ratings |
| `exammgr@demo.iqskool.com` | `/exam-manager` | Staff (2FA): ExamPrep |
| `paydemo1@demo.iqskool.com` | `/parent` | Chioma Okafor, parent of Ebuka (9), Free plan — Paystack demo |
| `paydemo2@demo.iqskool.com` | `/parent` | Ibrahim Bello, parent of Fatima (14), Free plan — Paystack demo |

**Children without email:**

| Child | How they sign in |
|---|---|
| Ada (6) | As `parent@demo…` open **Devices → Trust this device**, sign out, `/child-login`, tap **lion, moon, star, football** |
| Kemi (8) | Trust the device as `teacher@demo…`, then `/child-login` with PIN **4826** |
| Ebuka, Fatima | PIN **4826** (also one click on `/dev/login`) |
| Bisi, Zainab | `/class-login` → `DEM-P4B` → **Bisi** → star, ball, moon, lion; or `DEM-J2G` → **Zainab** → sunflower, orange, turtle, star |

## 4. Payments in the demo

| Setup | What checkout does |
|---|---|
| No `PAYSTACK_SECRET` (default) | Local test checkout `/dev/paystack`: choose **Payment succeeds** or **fails**. No money moves |
| Paystack **test** key (`sk_test_…`) | Paystack's real hosted test checkout. Card **4084 0840 8408 4081**, any future expiry, CVV **408**, PIN **0000**, OTP **123456** |
| Live keys | **Never** for demos |

**Paystack demo families:** on `/dev/login`, **Sign in and pay for Pro (3 months)** signs in Chioma or Ibrahim and opens
the Pro checkout for their child. Paying again extends the plan, so the demo can be repeated.

**Payouts in the demo:** with no Paystack key, educator bank accounts are "checked" by a mock (any 10 digits, any bank
in the list) and transfers succeed at once. `PAYOUT_PROVIDER=manual` shows the bank-file flow instead.
Full details: [paystack-integration.md](paystack-integration.md).

## 5. Ready-made walkthroughs

| # | Flow | Steps | What you should see |
|---|---|---|---|
| D1 | Escrow, family side | `parent@demo` → **Payments held** | The BECE booking: ₦75,000 paid, 2 sessions released, 1 releasing tomorrow with **Raise a problem** |
| D2 | Escrow, tutor side | `tutor@demo` → **Payouts** | Held / releasing / released totals, the booking row, **Where we pay you** (save any 10-digit number) |
| D3 | Book and hold | `parent@demo` → **Find a tutor** → WAEC → 3 months → pay | Booking **Active**; nothing paid to the tutor yet — the payment is held (26 sessions) |
| D4 | Deliver a class | `tutor@demo` → **Sessions** → complete a past session with notes | The family's **Payments held** shows it **Releasing soon** |
| D5 | Dispute | `parent@demo` → **Payments held** → **Raise a problem** | `finance@demo` → **Escrow** lists it: **Release to educator** or **Refund the family** |
| D6 | Release and pay | `finance@demo` → **Escrow** → **Release due classes** → **Payouts** → **Approve**; then `admin@demo` → **Payouts to send** → **Send** | Payouts move Pending → Approved → Paid (the approver cannot send) |
| D7 | Mentoring, family | `parent@demo` → **Mentoring** → a programme → 4 hours × 1 month → pay | Subscription **Active**; 4 h held in escrow |
| D8 | Mentoring, mentor | `tutor@demo` → **Mentoring** → schedule within the hours bought → complete with notes | The session's minutes release after the dispute window |
| D9 | Approve a mentor | `admin@demo` → **Mentors** | Amina is approved; suspend needs a note |
| D11 | Identity check (KYC) | `tutor@demo` → **Payouts** → *Identity check*: legal name **Amina Tutor Bello**, any date of birth over 18, NIN `12345678901`, any JPEG/PNG/PDF; then save the bank account again | Status **Being checked**; the bank account name now matches the legal name |
| D12 | Verify and pay | `finance@demo` → **Identity checks** → **Download ID** → **Verify**; then approve and send as in D6 | Amina leaves *Money waiting, cannot be paid yet*; her payouts are sent |
| D13 | eTutor prices and shares | `admin@demo` → **eTutor pricing** | Price per level band, private and special-needs prices; shares per tier (own, assigned, registered only); all editable |
| D14 | Find a class | `parent@demo` → **eTutoring** → *Find an eTutoring class* → choose a band → **Request a place** | The checkout shows IQSkool's price; the place is recorded as *assigned* |
| D15 | Rate a class | `parent@demo` → **eTutoring** → an active class → choose stars → **Rate** | "You rated this month …"; one rating per class a month |
| D16 | Subject diary | `learner@demo` → **StudyMate** → Mathematics | The diary first: Term 1 weeks Done, then **This week**, then *Not yet open* (lessons open in strict order), a revision and a test week; **Start lesson** opens the lesson with "Subject diary · Term 1 · Week N" and previous/next. Opening a later week by link says which lesson to read first |
| D17 | Growth plan, mentor | `tutor@demo` → **Mentoring** → Tolu (Future pathways) → **Open growth plan** | Strengths with evidence, interests, aspirations, focus areas; 13 steps (training, opportunities, milestones); change a step's status or add one |
| D18 | Growth plan, family and learner | `parent@demo` → **Mentoring** → **Growth plan**; `learner@demo` → **My growth plan** | The same plan, read-only, with top strengths and progress |
| D19 | Consoles | `gamemgr@demo` → **Integrity**; `sponsor@demo` → **Impact**; `safeguarding@demo` → **Moderation** | Flags to review, sponsor seats and a CSV, posts to approve or remove |
| D10 | Sign-up without a wait | `/register` as a parent with a new email | Signed in at once; a banner asks to confirm the email; paying asks for it first |

The automated version of these journeys is `scripts/auth-smoke.php` (journeys 13, 14, 33, 39 and 40); see
[local-setup.md §4](local-setup.md) for how to run it.

## 6. Turning the demo off

| Environment | Setting |
|---|---|
| Local | `DEMO_QUICK_LOGIN=0` in `.env` hides the buttons, the bar and `/dev/login` |
| Staging | Off unless `DEMO_QUICK_LOGIN=1` |
| Production | Always off; demo seeds refused |

Related: [auth-guide.md](auth-guide.md) (real sign-in, consent, 2FA) · [billing.md](billing.md) · [local-setup.md](local-setup.md)
