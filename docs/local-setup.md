# IQSkool — Local Setup and How to Test

> Owner: Tech lead · Last reviewed: 2026-11-18 · Status: Current (steps verified on 2026-11-18)
> Purpose: run IQSkool on your own computer and check that it works. Three ways: **A** Docker, **B** plain PHP + MariaDB, **C** Composer scripts. Related: [README](../README.md) · [build-guide.md](./build-guide.md) · [qa-guide.md](./qa-guide.md)

## 1. What you get today

- The public website (home, all module pages including the Resource Hub, pricing from the database, StudyMate levels, 23 TechKids courses, exams, help, legal, contact and school-demo forms).
- **Working sign-up and sign-in:** email + password with email verification, Google / Facebook / LinkedIn (when keys are set), a local "Dev sign-in" provider for testing social sign-in, guardian approval for students aged 13–17, password reset, account lockout, and two-step verification (authenticator app) for staff.
- **Dashboards for every role** with a premium sidebar: learner, parent, teacher, tutor, school or club, judge, sponsor, author, game manager, exam manager, admin, safeguarding, support and finance, plus shared account pages — 164 pages in all. Each inner page already checks sign-in and role and shows its purpose and planned features; the tools themselves arrive in the steps of [a0_dev.md](./a0_dev.md).
- The database (64 tables) with reference data and **demo accounts for every role** (section 5), and tools to migrate, seed and test.

## 2. Option A — Docker (recommended)

**You need:** Git, Docker Desktop (Windows/macOS) or Docker Engine with Compose v2 (Linux), and `make`. On Windows, use WSL2 (Ubuntu) and run the commands inside it.

```bash
git clone https://github.com/zionzenith-ay-dev/iq_1.git iqskool
```

```bash
cd iqskool
```

```bash
cp .env.example .env
```

```bash
make up
```

`make up` builds the PHP image and starts five containers: `app` (PHP-FPM 8.3), `web` (Nginx on port 8080), `db` (MariaDB 11.8 on port 3307), `redis` and `mailpit` (catches every email the site sends — open **http://localhost:8025**). The first build takes a few minutes.

```bash
make migrate
```

```bash
make seed-demo
```

Expected: "ran 70 … placeholders skipped 108" and "Seeding complete." Then open **http://localhost:8080**.

```bash
make smoke
```

Expected last line: **"All checks passed (74 URLs)."** (it also checks that all 166 dashboard entries send visitors to the sign-in page). Then test sign-up, email links, guardian approval, 2FA and every role:

```bash
make smoke-auth
```

Expected last line: **"All auth checks passed."**

**Without `make`** (same steps):

```bash
docker compose -f infra/compose.yml up -d --build
```

```bash
docker compose -f infra/compose.yml exec app php scripts/db-migrate.php
```

```bash
docker compose -f infra/compose.yml exec app php scripts/db-seed.php --demo
```

```bash
docker compose -f infra/compose.yml exec app php scripts/smoke-test.php http://web
```

Emails (verification, password reset, guardian approval) appear in Mailpit at http://localhost:8025.

## 3. Option B — without Docker

**You need:** PHP 8.3 (extensions `pdo_mysql`, `mbstring`, `sodium`, `curl`; `redis` and `intl` optional), MariaDB 11.8, Git.

1. Create the database and user (in the MariaDB client as root):

```sql
CREATE DATABASE iqskool CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'iqskool'@'localhost' IDENTIFIED BY 'iqskool';
GRANT ALL ON iqskool.* TO 'iqskool'@'localhost';
```

2. Configure and load data. In `.env`, set `APP_KEY` to a long random string (Option C does this for you). Emails are written to `storage/mail/` (`MAIL_DRIVER=log`); read the newest one with `php scripts/dev/mail-last.php`.

```bash
cp .env.example .env
```

```bash
php scripts/db-migrate.php
```

```bash
php scripts/db-seed.php --demo
```

3. Start the site with the built-in server and the dev router (same clean URLs as Nginx):

```bash
php -S localhost:8080 -t public scripts/dev-router.php
```

4. In a second terminal:

```bash
php scripts/smoke-test.php http://localhost:8080
```

```bash
php scripts/auth-smoke.php http://localhost:8080
```

## 3a. Option C — Composer (one command per task)

**You need:** the same as Option B (PHP 8.3 + MariaDB 11.8) plus [Composer 2](https://getcomposer.org/download/). Composer runs IQSkool's own scripts and installs PHPUnit for tests; the app itself has no framework or runtime packages. Create the database and user as in Option B, step 1, then:

```bash
composer install
```

```bash
composer setup
```

`composer setup` creates `.env` from `.env.example` with a random `APP_KEY`, applies the migrations and loads reference + demo data. If your MariaDB user or password differs, edit `DB_*` in `.env` and run `composer migrate` and `composer seed-demo` again.

```bash
composer serve
```

Open **http://localhost:8080**. In a second terminal:

```bash
composer smoke
```

```bash
composer smoke:auth
```

```bash
composer test
```

| Composer script | Same as | What it does |
|---|---|---|
| `composer env` | — | Create `.env` with a random `APP_KEY` (no database needed) |
| `composer setup` | `env` + `migrate` + `seed-demo` | First run |
| `composer serve` | `php -S localhost:8080 -t public scripts/dev-router.php` | Run the site (no time limit) |
| `composer migrate` / `migrate:status` | `make migrate` / `make status` | Apply / list migrations |
| `composer seed` / `seed-demo` | `make seed` / `make seed-demo` | Reference data / plus demo accounts and samples |
| `composer smoke` / `smoke:auth` | `make smoke` | Public pages + dashboards need sign-in / full sign-in journeys |
| `composer test` | `vendor/bin/phpunit` | Unit and feature tests (no database needed) |
| `composer lint` / `check` | `make lint` | Syntax check / lint + scaffold check + tests |
| `composer mail:last` | `php scripts/dev/mail-last.php` | Show the newest email and its links (`MAIL_DRIVER=log`) |
| `composer totp -- admin@demo.iqskool.test` | `php scripts/dev/totp.php …` | Local only: the 2FA code for a demo staff account |
| `composer user:create -- --email=… --name=… --role=staff --staff=admin` | `php scripts/create-user.php …` | Create an invited account (staff, judge, sponsor, author) |

Arguments after `--` are passed to the script.
## 4. Test it by hand (10 minutes)

| # | Do | Expect |
|---|---|---|
| 1 | Open `/` on desktop and on a phone-sized window | Navigation bar (desktop) or Menu button (phone); seven module cards; pricing preview Pro ₦4,500, Family ₦7,500, School ₦3,500 |
| 2 | Open `/pricing`, click **12 months (−20%)** | Pro shows ₦3,600/month billed ₦43,200; Genius ₦7,200/month billed ₦86,400 |
| 3 | Open `/techkids/courses`, filter **Elite** and age **14** | Java, Mobile App Development, Game Development, IoT and Robotics, Computer Networking (Business Intelligence starts at 15) |
| 4 | Open a course, e.g. `/techkids/course?slug=data-analysis` | Ages, plan, duration, outcomes, modules, projects |
| 5 | Open `/studymate`, then **A-Level** | Four levels; A-Level subjects and linked exam |
| 6 | Open `/resource-hub`, then the **Sample: Partner coding robot kit** | Partner-pick badge, disclosure, "Partner links are shown to signed-in parents…" (no link for visitors) |
| 7 | `/contact`: submit with a bad email | Field errors under each field; your text kept |
| 8 | `/contact`: submit correctly | Green "Thank you" message |
| 9 | Check the ticket was stored (command below) | One row with your name and topic |
| 10 | `/schools`: send a demo request | Green message; a `school_demo` ticket |
| 11 | Open `/nope` and `/studymate/_level` | Branded 404 page |
| 12 | Open `/status` | All systems operational |
| 13 | Open `/learn` while signed out | Sent to **Sign in** with "Please sign in to continue" |
| 14 | `/register` → **Parent or guardian**, fill in, accept terms | "Check your inbox". Email in Mailpit (Docker) or `composer mail:last` |
| 15 | Try to sign in before clicking the email link | "Please confirm your email address first" (a new link is sent) |
| 16 | Click the link, then sign in | "Email confirmed", then the **parent dashboard** with the dark sidebar |
| 17 | Open `/learn` or `/admin` as that parent | Branded **403** page |
| 18 | `/register` → **Student aged 13–18**, born 15 years ago, add a guardian email | After confirming the email, sign-in says the guardian must approve; the guardian gets an approval email |
| 19 | Open the guardian's link, create the parent account, tick consent | Parent dashboard; the student can now sign in to `/learn` |
| 20 | `/register` → student born 10 years ago | "Students under 13 are added by a parent…" — no account created |
| 21 | **Forgot your password?** → email → link → new password | Old password stops working; new one works; a "password changed" email arrives |
| 22 | Wrong password 8 times | Account paused for 15 minutes (generic message) |
| 23 | Sign in as `admin@demo.iqskool.test` | Asked for a 6-digit code. Run `composer totp -- admin@demo.iqskool.test` (or scan the setup key on screen) |
| 24 | Sign in as `teacher@demo.iqskool.test` | Sidebar shows **Viewing as**: switch to Parent and back |
| 25 | **Continue with Dev sign-in** on `/register` | Fake provider form → choose role → signed in (local only; real Google / Facebook / LinkedIn need keys — section 5b) |
| 26 | Phone-sized window on any dashboard | **Menu** button opens the sidebar over the page; Escape closes it |
| 27 | `parent@demo` → **Add a child** with a picture password → **Devices** → **Trust this device** → sign out → `/child-login` | The child appears; tapping the 4 pictures opens the learner home; 5 wrong tries lock it and email the parent |
| 28 | `parent@demo` → **Reports** → Tolu → each report type → **Create link** | Charts and tables; the link opens in a private window without signing in, shows the first name only, and stops working after **Turn off** |
| 29 | `teacher@demo` → **Courses** → any course → finish all lessons (2 of 3 correct each) | Certificate with an IQS-… code; `/verify-certificate?code=…` says **Valid certificate** |
| 31 | `parent@demo` → **Family plan** → Ada → Pro → 3 months → Pay → **Simulate successful payment** | Receipt page; Ada's plan shows Pro until 3 months from today; the receipt is under **Billing** |
| 32 | Sign in as Ada (child login) → open **Mocks** or **TechKids** | Pages open; before paying they showed "This needs the Pro plan" |
| 33 | `teacher@demo` → **Courses** → an unbooked course → 3 months → pay | Course page shows "Your access runs until …" |
| 34 | `parent@demo` → **Find a tutor** → WAEC → book 3 months → pay | Booking **Active**; `tutor@demo` sees the learner under **Students** and three monthly payouts under **Payouts** |
| 30 | `school@demo` → **Appraisal cycles** → open a cycle → `teacher@demo` self-review → school **Review** and sign → teacher acknowledges | Status moves to **Signed off**; evidence, goals and observations show on both sides |

```bash
docker compose -f infra/compose.yml exec db mariadb -uiqskool -piqskool iqskool -e "SELECT kind, name, subject, created_at FROM sup_tickets ORDER BY created_at DESC LIMIT 5"
```

## 5. Demo accounts (after `seed-demo`)

Every demo account uses the password **`IQSkool-Demo-2026`**. They exist only in local and staging databases.

| Email | Dashboard | Notes |
|---|---|---|
| `learner@demo.iqskool.test` | `/learn` | Tolu, 14, linked to the demo parent with consent |
| `parent@demo.iqskool.test` | `/parent` | Parent of Tolu |
| `teacher@demo.iqskool.test` | `/teach` | Also a parent (shows the role switcher); teacher at Demo Academy |
| `tutor@demo.iqskool.test` | `/tutor` | Private tutor |
| `school@demo.iqskool.test` | `/school` | Admin of Demo Academy, Lagos |
| `club@demo.iqskool.test` | `/school` | Lead of Demo Coding & Chess Club |
| `judge@demo.iqskool.test` | `/judge` | Olympiad judge |
| `sponsor@demo.iqskool.test` | `/sponsor` | Sponsor |
| `author@demo.iqskool.test` | `/author` | Content author |
| `admin@demo.iqskool.test` | `/admin` | Staff: two-step verification required |
| `gamemgr@demo.iqskool.test` | `/game-manager` | Staff: MindGames and Olympiad |
| `exammgr@demo.iqskool.test` | `/exam-manager` | Staff: ExamPrep |
| `safeguarding@demo.iqskool.test` | `/safeguarding` | Staff: safeguarding lead |
| `support@demo.iqskool.test` | `/support` | Staff: support desk |
| `finance@demo.iqskool.test` | `/finance` | Staff: finance |

**Children without email (step 0.7b):** Ada (6) and Kemi (8). Sign in as `parent@demo…` (Ada) or `teacher@demo…` (Kemi), open **Devices** and choose **Trust this device**, sign out, then open `/child-login`: Ada taps **lion, moon, star, football**; Kemi's PIN is **4826**.

**Payments (mock):** without `PAYSTACK_SECRET`, checkout sends you to a local **Paystack test checkout** (`/dev/paystack`) where you choose success or failure — no money moves. With Paystack test keys (`sk_test_…`) you get Paystack's real hosted test checkout (test cards in Paystack's docs). Tolu has Elite for 12 months; Ada and Kemi are on Free, so their Pro pages show an upgrade panel.

**Tutor marketplace:** `tutor@demo…` is a Platinum tutor (appraised by `school@demo…` in the Demo Tutor Network, with the required courses) with a live WAEC/JAMB/BECE/NECO listing and one published subject. As `parent@demo…` open **Find a tutor**, pick WAEC, book 3 or 6 months and pay. `author@demo…` reviews tutor subjects under **Review queue**.

**Demo activity:** Tolu (via `parent@demo…` → **Reports**) has 90 days of study, MindGames and Olympiad data; Kemi has some. Demo Academy (`school@demo…`) can open an appraisal cycle for `teacher@demo…` under **Appraisal cycles**.

Staff codes: run `composer totp -- <email>` (or `php scripts/dev/totp.php <email>`). The first run enrols an authenticator secret and prints it with the current code; add the key to any authenticator app if you prefer.

## 5b. Real Google, Facebook and LinkedIn sign-in (optional)

Buttons appear only for providers whose keys are set in `.env`. For each provider, create an OAuth app and register this redirect URI (change the host for staging/production):

| Provider | Where | Redirect URI | `.env` |
|---|---|---|---|
| Google | Google Cloud Console → APIs & Services → Credentials → OAuth client (Web) | `http://localhost:8080/auth/oauth/callback` | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` |
| Facebook | Meta for Developers → App → Facebook Login → Settings | `http://localhost:8080/auth/oauth/callback` | `FACEBOOK_CLIENT_ID`, `FACEBOOK_CLIENT_SECRET` |
| LinkedIn | LinkedIn Developers → App → Auth (product: "Sign In with LinkedIn using OpenID Connect") | `http://localhost:8080/auth/oauth/callback` | `LINKEDIN_CLIENT_ID`, `LINKEDIN_CLIENT_SECRET` |

The same URI works for all three. Then run `php scripts/oauth-check.php --online` to confirm the redirect URI and the providers' endpoints. Google and LinkedIn sign-ins verify the signed ID token; in Meta, turn on **Require App Secret**. Never commit real keys.

## 5c. Everyday commands

| Command | What it does |
|---|---|
| `make up` / `make down` | Start / stop (data is kept in the `dbdata` volume) |
| `make status` | Applied, pending and placeholder migrations |
| `make migrate` | Apply new migrations and regenerate `database/*.sql` |
| `make seed` / `make seed-demo` | Reference data / plus demo data (both safe to re-run) |
| `make fresh` | Drop and rebuild the database with demo data |
| `make smoke` | Check every public URL and that dashboards require sign-in |
| `make smoke-auth` | Sign-up, email links, consent, 2FA, reset, every role, social (Dev provider) |
| `make totp EMAIL=admin@demo.iqskool.test` | Local only: current 2FA code for a demo staff account |
| `make lint` | Syntax-check all PHP |
| `make logs` / `make shell` | Follow logs / open a shell in the PHP container |
| `python3 scaffold.py --check` | Confirm every planned file exists |
| `python3 scaffold.py --orphans` | List old placeholder files no longer in the plan |

App logs (JSON lines with request IDs) are in `storage/logs/app-YYYY-MM-DD.log`.

## 6. Troubleshooting

| Problem | Fix |
|---|---|
| Port 8080 or 3307 already in use | Stop the other service, or change the ports in `infra/compose.yml` |
| "Prices are temporarily unavailable" / empty course list | The database isn't migrated or seeded: run `make migrate seed-demo` |
| `make migrate` can't connect | Wait for the `db` container to be healthy (`docker compose -f infra/compose.yml ps`), then retry |
| Image build fails at `pecl install redis` (restricted network) | Build with `docker compose -f infra/compose.yml build --build-arg WITH_REDIS=0 app`; sessions then use files |
| You ever see PHP code in the browser | The web server config is wrong — use `infra/docker/nginx/default.conf` as is; `make smoke` fails in this case |
| Changes to CSS/JS don't show | Hard refresh; asset URLs carry a version from the file time |
| "That email and password don't match" for a demo account | Run `make seed-demo` (or `composer seed-demo`) again — it resets demo passwords and unlocks accounts |
| No verification email | Docker: open http://localhost:8025. Without Docker: `composer mail:last` (files in `storage/mail/`) |
| "Sign-ups open with the pilot" on `/register` | Turn on the switch: `UPDATE sys_feature_switches SET enabled = 1 WHERE code = 'auth.registration';` (new databases have it on) |
| Staff 2FA code rejected | Codes change every 30 s and the clock must be right; run `composer totp -- <email>` again |
| Start completely clean | `docker compose -f infra/compose.yml down -v` (deletes the database volume), then step 2 again |

## 7. How this was verified

On 2026-11-18 (sign-in and dashboards): migrations 171–178 applied on MariaDB 11.8, `seed-demo` loaded, the site ran with the PHP built-in server and dev router, `scripts/smoke-test.php` passed (74 URLs + 166 dashboard entries), `scripts/auth-smoke.php` passed all 98 checks (parent sign-up and email verification, wrong password, role 403s, student + guardian approval, under-13 refusal, password reset, all 15 demo accounts including staff 2FA, role switcher, Dev sign-in and account linking, child PIN and picture sign-in, courses and certificates, report sharing, appraisal), `composer install` + `composer test` ran PHPUnit, and dashboards were checked in Chromium at desktop and phone sizes with no console errors. The Docker stack (Nginx, PHP-FPM, MariaDB, Redis, Mailpit) passed `make smoke` and `make smoke-auth` the same day, with emails read from Mailpit.

Earlier on 2026-11-18 the stack was started with Docker Compose. It ran `make migrate`, `make seed-demo`, `make smoke` (70 URLs, including returning visitors with a session cookie), `make fresh`, and Option B with the PHP built-in server. Pages were also rendered in Chromium at desktop and phone sizes with no console errors. In that sandbox, image builds couldn't reach Debian's package mirror or PECL, so it used a test image with the same PHP version and settings. On a normal network, `make up` builds `infra/docker/php/Dockerfile` as written.
