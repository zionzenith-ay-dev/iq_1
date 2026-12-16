# IQSkool — Local Setup and How to Test

> Owner: Tech lead · Last reviewed: 2026-11-19 · Status: Current (steps verified on 2026-11-18)
> Purpose: run IQSkool on your own computer and check that it works. Three ways: **A** Docker, **B** plain PHP + MariaDB, **C** Composer scripts. Related: [README](../README.md) · [build-guide.md](./build-guide.md) · [qa-guide.md](./qa-guide.md)

## 1. What you get today

- The public website (home, all module pages including the Resource Hub, pricing from the database, StudyMate levels, 23 TechKids courses, exams, help, legal, contact and school-demo forms).
- **Working sign-up and sign-in:** email + password with email verification, Google / Facebook / LinkedIn (when keys are set), a local "Dev sign-in" provider for testing social sign-in, guardian approval for students aged 13–17, password reset, account lockout, and two-step verification (authenticator app) for staff.
- **Dashboards for every role** with a premium sidebar: learner, parent, teacher, tutor, school or club, judge, sponsor, author, game manager, exam manager, admin, safeguarding, support and finance, plus shared account pages — 164 pages in all. Each inner page already checks sign-in and role and shows its purpose and planned features; the tools themselves arrive in the steps of [a0_dev.md](./a0_dev.md).
- The database (64 tables) with reference data and **demo accounts for every role** (section 5), and tools to migrate, seed and test.



Windows (via PowerShell / Winget)

    Open PowerShell as Administrator and run the following commands to install all three prerequisites:
    1. Git: winget install --id Git.Git -e --source winget
    2. Docker Desktop (includes Compose v2): winget install --id Docker.DockerDesktop -e --source winget (Make sure WSL 2 is enabled during setup, then launch Docker Desktop to start the engine).
    3. Make: winget install --id GnuWin32.Make -e --source winget (Note: You may need to add C:\Program Files (x86)\GnuWin32\bin to your System PATH environment variable so make works in your terminal).

Option 1: Fix winget (Recommended)
    
    1. Update via Microsoft Store: Open the Microsoft Store app on Windows, search for App Installer, and click Update (or Get). Once finished, close and reopen your terminal.
    2. Or install via PowerShell: If you don't have access to the Microsoft Store, open PowerShell as Administrator and run this command to download and register the latest version directly from Microsoft:powershell
    Add-AppxPackage -RegisterByFamilyName -MainPackage Microsoft.DesktopAppInstaller_8wekyb3d8bbwe
    Use code with caution.
    (If that says the package isn't found, run irm ://asheroto.com | iex in an Admin PowerShell window, which uses a widely trusted community script to install winget and its dependencies automatically).
    Once winget works, restart your terminal and run the install commands from earlier.

Option 2: Direct Manual Install (No winget needed)

If you want to skip winget entirely and install the three tools directly:
1. Git: Download and run the 64-bit Git for Windows Setup from git-scm.com. 
        https://git-scm.com/download/win
    Keep the default options during installation.
2. Docker Desktop (includes Compose v2): Download and run the Docker Desktop for Windows installer from docker.com. 
        https://docs.docker.com/desktop/setup/install/windows-install/
    Restart your PC when prompted, then open Docker Desktop.
3. Make:  https://gnuwin32.sourceforge.net/packages/make.htm
    • Download the Complete package, except sources setup executable from the GnuWin32 Make SourceForge page.
    • Run the installer.
    • Add Make to your PATH: Press the Windows Key, type env, and select Edit the system environment variables. Click Environment Variables, select Path under System variables, click Edit > New, and paste:text
C:\Program Files (x86)\GnuWin32\bin
Use code with caution.
    • Click OK on all windows, then open a brand-new terminal to test make --version


Commercial use of Docker Desktop at a company of more than 250 employees OR more than $10 million in annual revenue requires a paid subscription (Pro, Team, or Business).
 
#1 Install the WSL Package Manually via MSI
https://www.youtube.com/watch?v=wtfXsKWMh8M

dism.exe /online /enable-feature /featurename:Microsoft-Windows-Subsystem-Linux /all /norestart
dism.exe /online /enable-feature /featurename:VirtualMachinePlatform /all /norestart

#2 Github -  https://github.com/microsoft/wsl/releases
Download the installer: Go to the official - 
Verify it worked: Open PowerShell and run:powershell
	wsl --version
	wsl --set-default-version 2
	wsl --status
	wsl --list --online	
	wsl --install -d Ubuntu-24.04
	wsl --install --web-download -d Ubuntu-24.04

#3: Microsoft Store

	1. Open the Microsoft Store app from the Start menu.
	2. Search for Ubuntu 24.04.1 LTS.
	3. Click Get / Install, then click Open once finished to create your Linux username and password.

Option 4: winget in PowerShell

	winget install --id Canonical.Ubuntu.2404 --source winget

Option 5: Direct .wsl File (Browser / Download Manager)

1. Go to ubuntu.com and download the WSL image for 64-bit PC (amd64) (filename ends in .wsl).
2. Double-click the downloaded .wsl file in File Explorer—WSL 2 will automatically register and launch Ubuntu 24.04. (Alternatively, run in PowerShell.)

	wsl --install --from-file C:\Users\<YourUser>\Downloads\ubuntu-24.04-wsl-amd64.wsl 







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

## 3. Option B — without Docker (Nginx, XAMPP/Apache, or the PHP built-in server)

Use this when you want IQSkool running straight on your own computer. Steps 1–2 are the same for every web server; then pick **one** of B1 (Nginx + PHP-FPM), B2 (XAMPP or any Apache) or B3 (PHP built-in server, quickest). All three serve the same clean URLs (`/pricing` → `pricing.php`, `/studymate` → `studymate/index.php`), hide partials (`_*.php`) and hidden files (`.env`), and use `public/errors/404.php`.

**You need:** PHP 8.3 (8.2, as in most XAMPP downloads, also works) with `pdo_mysql`, `mbstring`, `sodium`, `curl`, `openssl` (`intl`, `zip` and `redis` optional), **MariaDB 11.8** (any MariaDB from 10.4, including XAMPP's, or MySQL 8.0.19+ also works), and Git.

| | B1 Nginx + PHP-FPM | B2 XAMPP / Apache | B3 Built-in server |
|---|---|---|---|
| Closest to production | Yes (same rules as Docker and live) | Close | No (one request at a time) |
| Config file | `infra/nginx/iqskool-local.conf` | `public/.htaccess` + `infra/apache/iqskool-local.conf` | `scripts/dev-router.php` |
| Good for | Linux and macOS developers | Windows, or if you already use XAMPP/WAMP/MAMP | A quick look, CI, demos |

### Step 1 — database

Create the database and user (in the MariaDB client as root, e.g. `sudo mariadb` or `mysql -u root -p`):

```sql
CREATE DATABASE iqskool CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'iqskool'@'localhost' IDENTIFIED BY 'iqskool';
GRANT ALL ON iqskool.* TO 'iqskool'@'localhost';
```

### Older MariaDB or MySQL

No changes needed. IDs are `CHAR(36)` columns (not MariaDB's `UUID` type), so the migrations, `install.sql` and the seeds run as they are on MariaDB 10.4+ (XAMPP) and MySQL 8.0.19+. Every table states its own character set and collation (`utf8mb4` / `utf8mb4_unicode_ci`), so tables come out the same even when the server's default is different (XAMPP's is `utf8mb4_general_ci`); `tests/Unit/MigrationRulesTest.php` fails if a new migration leaves it out. Don't edit `install.sql` or `schema.sql` by hand. A database created before this change is converted the next time you run `php scripts/db-migrate.php`: native `UUID` columns become `CHAR(36)`, and the data is kept.

### Step 2 — settings and data

```bash
cp .env.example .env
```

In `.env`, set `APP_KEY` to a long random string (Option C does this for you) and `APP_URL` to the address you will open (`http://localhost:8080` for all three options below). Check `DB_HOST`, `DB_PORT`, `DB_USER` and `DB_PASS` match step 1. Emails are written to `storage/mail/` (`MAIL_DRIVER=log`); read the newest one with `php scripts/dev/mail-last.php`. The app reads `.env` itself, so you don't need to set variables in the web server.

```bash
php scripts/db-migrate.php
```

```bash
php scripts/db-seed.php --demo
```

The web server's user must be able to write to `storage/` (sessions, mail, logs, uploads). On Linux/macOS with Nginx or Apache:

```bash
sudo chown -R www-data:www-data storage
```

(macOS Homebrew runs as your own user, so skip this; on XAMPP for Windows nothing is needed.)

### B1 — Nginx + PHP-FPM

1. Install: Ubuntu/Debian `sudo apt install nginx php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-curl php8.3-intl mariadb-server`; macOS `brew install nginx php@8.3 mariadb`.
2. Copy the site config and set its `root` line to your checkout's `public/` folder (e.g. `root /home/you/iqskool/public;`). On macOS or Windows also change `fastcgi_pass` to `127.0.0.1:9000`.

```bash
sudo cp infra/nginx/iqskool-local.conf /etc/nginx/sites-available/iqskool
```

```bash
sudo ln -s /etc/nginx/sites-available/iqskool /etc/nginx/sites-enabled/iqskool
```

```bash
sudo nginx -t && sudo systemctl reload nginx
```

(macOS: copy to `$(brew --prefix)/etc/nginx/servers/iqskool.conf`, then `brew services restart php@8.3 nginx`.)

3. Nginx needs to read the folders on the way to `public/`. If your checkout is in your home folder and you get 403 or "File not found", run `chmod o+x ~` (or move the checkout to `/var/www/iqskool`).
4. Open http://localhost:8080.

### B2 — XAMPP (Windows, macOS, Linux) or any Apache

IQSkool ships `public/.htaccess` with the URL rules, so Apache only needs **mod_rewrite**, **AllowOverride All** and a document root on the `public/` folder. A root `.htaccess` blocks everything if the document root is set to the repository folder by mistake (that would expose `.env`).

1. **PHP version.** IQSkool targets PHP 8.3 and also runs on **PHP 8.2**, which most XAMPP downloads ship (tested, see §7; `composer install` works on both). Check yours with `C:\xampp\php\php.exe -v` (Windows) or `/Applications/XAMPP/bin/php -v` (macOS).
2. **PHP extensions.** In `xampp/php/php.ini` make sure these lines have no leading `;`: `extension=pdo_mysql`, `extension=mbstring`, `extension=curl`, `extension=openssl`, `extension=sodium`, `extension=intl`, `extension=zip`. Restart Apache after changes. Without `zip` the site still works: the school OneRoster download falls back to a built-in zip writer.
3. **Database.** XAMPP's bundled MariaDB 10.4 works with its default settings (root with an empty password, `max_allowed_packet` 1M, small InnoDB log): start MySQL in the XAMPP control panel and create the database as in step 1 (phpMyAdmin → SQL works too). Keep `CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci` on `CREATE DATABASE`; if you'd rather use root than a new user, set `DB_USER=root` and leave `DB_PASS=` empty in `.env`. Load the tables either with `php scripts/db-migrate.php` (recommended) or by importing `database/install.sql` in phpMyAdmin (Import tab) or HeidiSQL ([steps below](#install-the-database-with-heidisql-xampp-on-windows)) and then running `php scripts/db-seed.php`; both end in the same state, and a later `db-migrate.php` only runs migrations newer than the import. For the closest match to production you can instead run MariaDB 11.8 in Docker: `docker run -d --name iqskool-db -p 3307:3306 -e MARIADB_ROOT_PASSWORD=root -e MARIADB_DATABASE=iqskool -e MARIADB_USER=iqskool -e MARIADB_PASSWORD=iqskool mariadb:11.8` with `DB_PORT=3307` in `.env`, and leave XAMPP's MySQL stopped so the two don't clash on 3306.
4. **Put the code in place.** Clone into `C:\xampp\htdocs\iqskool` (Windows) or `/Applications/XAMPP/xamppfiles/htdocs/iqskool` (macOS). Run steps 1–2 above with XAMPP's PHP, e.g. `C:\xampp\php\php.exe scripts\db-migrate.php`.
5. **Virtual host.** IQSkool's links start at `/`, so it must be served from the root of a host, not from `http://localhost/iqskool/public/`. Open `xampp/apache/conf/httpd.conf` and check these lines have no leading `#`:

```
LoadModule rewrite_module modules/mod_rewrite.so
LoadModule headers_module modules/mod_headers.so
Include conf/extra/httpd-vhosts.conf
```

Then paste `infra/apache/iqskool-local.conf` at the end of `xampp/apache/conf/extra/httpd-vhosts.conf`, change both `/path/to/iqskool/public` lines to your folder (forward slashes on Windows: `"C:/xampp/htdocs/iqskool/public"`), and restart Apache from the XAMPP Control Panel. The site is at **http://localhost:8080**; XAMPP's own page stays on http://localhost.

6. **Ubuntu Apache instead of XAMPP:**

```bash
sudo apt install apache2 libapache2-mod-php8.3 php8.3-mysql php8.3-mbstring php8.3-curl php8.3-intl
```

```bash
sudo cp infra/apache/iqskool-local.conf /etc/apache2/sites-available/iqskool.conf
```

Set the two paths in that file, then:

```bash
sudo a2enmod rewrite headers && sudo a2ensite iqskool && sudo systemctl reload apache2
```

#### Install the database with HeidiSQL (XAMPP on Windows)

[HeidiSQL](https://www.heidisql.com/download.php) is a free Windows client for MariaDB and MySQL. These steps give a clean IQSkool database in XAMPP's MariaDB; they were checked against MariaDB 10.4 with XAMPP's default settings (PL-073/074).

1. **Start MySQL.** Open the XAMPP Control Panel and click **Start** next to **MySQL**. It should turn green on port 3306.
2. **Connect.** Open HeidiSQL → **New** (bottom left) and fill in:
   - Network type: **MariaDB or MySQL (TCP/IP)**
   - Hostname / IP: **127.0.0.1**
   - User: **root**
   - Password: leave **empty** (XAMPP's default)
   - Port: **3306**

   Click **Save**, then **Open**.
3. **Start clean (only if an older `iqskool` exists).** In the left tree, right-click `iqskool` → **Drop…** → **OK**. This deletes every table and row in it; skip this step on a first install.
4. **Create the database.** Click the **Query** tab, paste the line below and press **F9** (Run):

   ```sql
   CREATE DATABASE iqskool CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

   Press **F5** to refresh the tree. Keep the collation exactly as written: XAMPP's default (`utf8mb4_general_ci`) is different, and IQSkool's tables all use `utf8mb4_unicode_ci`.
5. **Select it.** Click **`iqskool`** in the left tree so it is highlighted. `install.sql` has no `USE` line, so it runs in whichever database is selected.
6. **Create the tables.** **File → Run SQL file…** → choose `database\install.sql` in your IQSkool folder → **Open**. If HeidiSQL asks whether to load the file into the editor, choose to **run it directly**. It takes under a minute; at the end the tree (after **F5**) shows about 226 tables, and `sys_migrations` has one row per migration (252 at PL-073).
7. **Load the reference data** (courses, fees, price book, exams, badges…). Either:
   - **with PHP (recommended):** in a Command Prompt in your IQSkool folder, after step 8, run `C:\xampp\php\php.exe scripts\db-seed.php`; or
   - **in HeidiSQL:** with `iqskool` still selected, **File → Run SQL file…**, open `database\seeds\reference\`, select **all** the `.sql` files (Ctrl+A) and open them. They run in name order (`academy_classes.sql` … `tk_tracks.sql`), which is safe: every seed can be re-run and none depends on a later one.
8. **Point the site at it.** In `.env` set:

   ```
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_NAME=iqskool
   DB_USER=root
   DB_PASS=
   ```

9. **Demo accounts (optional, local only).** Run `C:\xampp\php\php.exe scripts\db-seed.php --demo`. Use PHP for this rather than HeidiSQL: the demo seeds must load accounts first (`users_per_role.sql`), and the script also checks `APP_ENV` so demo data never reaches production.
10. **Check.** Run `C:\xampp\php\php.exe scripts\db-migrate.php`. It should print `ran 0` (everything in `install.sql` is already recorded). In HeidiSQL, `SELECT COUNT(*) FROM sys_migrations;` should match the number of files in `database\migrations\`.

**Later updates:** after pulling new code, run `C:\xampp\php\php.exe scripts\db-migrate.php` (it applies only the new migrations), or in HeidiSQL select `iqskool` and **Run SQL file…** `database\upgrade.sql`. Never re-run `install.sql` on a database that has data: drop and re-create it (steps 3–7) instead.

**If something fails:**
- *Error 1044/1045 (access denied):* the password field must be empty for XAMPP's root, or use the user you created in step 1 of Option B.
- *Error 1046 (no database selected):* click `iqskool` in the tree (step 5) and run the file again.
- *Error 1050 (table already exists):* the database isn't empty; go back to step 3.
- *Error 1267 (illegal mix of collations) when using the site:* the database was created without `COLLATE utf8mb4_unicode_ci`; drop it and start again from step 3 (or run `db-migrate.php`, which applies migration 252).
- *Error 2006 (server has gone away) on a large file:* raise `max_allowed_packet` in `xampp\mysql\bin\my.ini` (e.g. `16M`) and restart MySQL; IQSkool's files load with XAMPP's 1M default, so this only comes up with your own large imports.

### B3 — PHP built-in server (quickest)

```bash
php -S localhost:8080 -t public scripts/dev-router.php
```

The dev router applies the same rules as Nginx and `.htaccess`. It handles one request at a time, so use it to look around, not to load-test.

### Check it works (all three)

In a second terminal, with the site running:

```bash
php scripts/smoke-test.php http://localhost:8080
```

```bash
php scripts/auth-smoke.php http://localhost:8080
```

```bash
php scripts/link-check.php http://localhost:8080 3000
```

`smoke-test` opens every public page and asset and checks that partials (`_*.php`), `.env` and `.htaccess` are never served; `auth-smoke` runs every sign-up, sign-in, child, checkout, course and tutor journey. Both must end with "passed". `link-check` follows every link, image, stylesheet, script, icon and `#anchor` on the public site and must end with "All links work". Then sign in with a demo account from section 5 (password `IQSkool-Demo-2026`).

| Symptom | Cause and fix |
|---|---|
| Every page except `/` gives 404 (Apache) | mod_rewrite is off or `AllowOverride` isn't `All` — see B2 step 5 |
| You see PHP source code in the browser | PHP isn't connected: on Nginx check `fastcgi_pass` matches your PHP-FPM socket/port; on Apache check PHP is loaded (XAMPP does this) |
| "Forbidden … set the document root to the public/ folder" | The document root points at the repository folder; point it at `public/` |
| 502 Bad Gateway (Nginx) | PHP-FPM isn't running: `sudo systemctl start php8.3-fpm` (macOS: `brew services start php@8.3`) |
| Migration fails on `UUID`, or "Incorrect uuid value" | You have an old copy of the code or a hand-edited `install.sql`: pull the latest code (IDs are `CHAR(36)`), restore `install.sql`, and run `php scripts/db-migrate.php` |
| "EDITED after apply" on migrate | A migration file was changed by hand: restore it with `git checkout -- database/migrations` |
| "could not find driver" | `pdo_mysql` is off in `php.ini` |
| Sign-in works but you're signed out on the next page | `storage/` isn't writable by the web server, or `APP_URL` doesn't match the address in the browser |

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
composer links -- http://localhost:8080 3000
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
| `composer links` | `php scripts/link-check.php` | Every public link, image, stylesheet, script and `#anchor` works |
| `composer test` | `vendor/bin/phpunit` | Unit and feature tests (no database needed) |
| `composer lint` / `check` | `make lint` | Syntax check / lint + scaffold check + tests |
| `composer mail:last` | `php scripts/dev/mail-last.php` | Show the newest email and its links (`MAIL_DRIVER=log`) |
| `composer totp -- admin@demo.iqskool.com` | `php scripts/dev/totp.php …` | Local only: the 2FA code for a demo staff account |
| `composer user:create -- --email=… --name=… --role=staff --staff=admin` | `php scripts/create-user.php …` | Create an invited account (staff, judge, sponsor, author) |

Arguments after `--` are passed to the script.

### Load the demo data with Composer

Run these from the project folder (where `composer.json` is). They use the `DB_*` values in `.env`, so the database server must be running and the database must exist.

**First time on a new machine:** one command creates `.env` with a random `APP_KEY`, applies the migrations and loads the demo data.

```bash
composer setup
```

**An empty or new database:** create the tables first, then load the demo data.

```bash
composer migrate
```

```bash
composer seed-demo
```

**Start the site** and open http://localhost:8080:

```bash
composer serve
```

**Check which migrations are applied:**

```bash
composer migrate:status
```

Good to know:

- `composer seed-demo` runs `php scripts/db-seed.php --demo`: the reference data (prices, levels, courses, exams) plus the demo accounts and sample data. Run it again at any time to reset the demo passwords and unlock the demo accounts.
- With `APP_ENV=production` it refuses to load demo data. On a live site use `composer seed`, which loads the reference data only.
- A database made before the switch to `CHAR(36)` IDs: run `composer migrate` first. It converts the old ID columns in place, then the seed works.
- Demo accounts sign in with one click at `/dev/login` (on by default when `APP_ENV=local`).
## 4. Test it by hand (10 minutes)

| # | Do | Expect |
|---|---|---|
| 1 | Open `/` on desktop and on a phone-sized window | Navigation bar (desktop) or Menu button (phone); seven module cards; pricing preview Pro ₦4,500, Family ₦7,500, School ₦3,500 |
| 2 | Open `/pricing`, click **12 months (−20%)** | Pro shows ₦3,600/month billed ₦43,200; Genius ₦7,200/month billed ₦86,400 |
| 3 | Open `/techkids/courses`, filter **Elite** and age **14** | Elite-1: Data Analysis, Graphics Design, Media Production, Project Management; Elite-2: Computer Networking, Java, IoT and Robotics, Game Development (Business Intelligence starts at 15) |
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
| 14 | `/register` → **Parent or guardian**, name, email, one password (try **Show**) → **Create account** | Straight into the **parent dashboard**, with a "Confirm your email address" banner. Email in Mailpit (Docker) or `composer mail:last` |
| 15 | **Add a child** before clicking the email link | "Confirm your email first" with a **Send it again** button (paying waits too) |
| 16 | Click the link | "Your email is confirmed", back on the dashboard; the banner is gone |
| 17 | Open `/learn` or `/admin` as that parent | Branded **403** page |
| 18 | `/register` → **Student aged 13–18**, born 15 years ago, add a guardian email | "We have emailed your parent or guardian"; sign-in says the guardian must approve; the guardian's approval email arrives straight away |
| 19 | Open the guardian's link, create the parent account, tick consent | Parent dashboard; the student can now sign in to `/learn` |
| 20 | `/register` → student born 10 years ago | "Students under 13 are added by a parent…" — no account created |
| 21 | **Forgot your password?** → email → link → new password | Old password stops working; new one works; a "password changed" email arrives |
| 22 | Wrong password 8 times | Account paused for 15 minutes (generic message) |
| 23 | Sign in as `admin@demo.iqskool.com` | Asked for a 6-digit code. Run `composer totp -- admin@demo.iqskool.com` (or scan the setup key on screen) |
| 24 | Sign in as `teacher@demo.iqskool.com` | Sidebar shows **Viewing as**: switch to Parent and back |
| 25 | **Continue with Dev sign-in** on `/register` | Fake provider form → choose role → signed in (local only; real Google / Facebook / LinkedIn need keys — section 5b) |
| 26 | Phone-sized window on any dashboard | **Menu** button opens the sidebar over the page; Escape closes it |
| 27 | `parent@demo` → **Add a child** with a picture password → **Devices** → **Trust this device** → sign out → `/child-login` | The child appears; tapping the 4 pictures opens the learner home; 5 wrong tries lock it and email the parent |
| 28 | `parent@demo` → **Reports** → Tolu → each report type → **Create link** | Charts and tables; the link opens in a private window without signing in, shows the first name only, and stops working after **Turn off** |
| 29 | `teacher@demo` → **Courses** → any course → finish all lessons (2 of 3 correct each) | Certificate with an IQS-… code; `/verify-certificate?code=…` says **Valid certificate** |
| 31 | `parent@demo` → **Family plan** → Ada → Pro → 3 months → Pay → **Simulate successful payment** | Receipt page; Ada's plan shows Pro until 3 months from today; the receipt is under **Billing** |
| 32 | Sign in as Ada (child login) → open **Mocks** or **TechKids** | Pages open; before paying they showed "This needs the Pro plan" |
| 33 | `teacher@demo` → **Courses** → an unbooked course → 3 months → pay | Course page shows "Your access runs until …" |
| 34 | `parent@demo` → **Find a tutor** → WAEC → book 3 months → pay | Booking **Active**; `tutor@demo` sees the learner under **Students**; under **Payouts** the payment is **held in escrow** (26 sessions) and released per completed session |
| 30 | `school@demo` → **Appraisal cycles** → open a cycle → `teacher@demo` self-review → school **Review** and sign → teacher acknowledges | Status moves to **Signed off**; evidence, goals and observations show on both sides |

```bash
docker compose -f infra/compose.yml exec db mariadb -uiqskool -piqskool iqskool -e "SELECT kind, name, subject, created_at FROM sup_tickets ORDER BY created_at DESC LIMIT 5"
```

## 5. Demo accounts (after `seed-demo`)

> **The full demo guide is [demo-accounts.md](demo-accounts.md)**: the three ways to sign in, every account and child, payments in the demo, and ready-made walkthroughs (escrow, disputes, payouts, mentoring). This section is the short version.

Every demo account uses the password **`IQSkool-Demo-2026`**. They exist only in local and staging databases.

**One-click sign-in (developers only):** the small **Developers** link at the bottom of the sign-in page opens the developer hub, **`/dev`**: **Student, Parent, Tutor, Teacher, School** and **Admin** buttons, the demo credentials, walkthroughs, commands and facts about your machine. After a demo sign-in, a **Demo sign-in** bar at the top of every page switches role in one click. **All demo accounts** opens **`/dev/login`**, which lists every demo account below plus the demo children. On staging, set `DEV_ACCESS_KEY` (16+ characters) and enter it once on `/dev`.
- **Same as a real sign-in:** the same session, roles, dashboards and permissions, minus the password and the staff two-step code.
- **Only demo accounts:** `@demo.iqskool.com` addresses and the demo children. The page refuses every other account.
- **Where it is on:** by default on local machines (`APP_ENV=local`); opt-in on staging with `DEMO_QUICK_LOGIN=1`.
- **Never in production:** `config auth.demo_quick_login` is false there whatever the variable says, and the page returns 404.

| Email | Dashboard | Notes |
|---|---|---|
| `learner@demo.iqskool.com` | `/learn` | Tolu, 14, linked to the demo parent with consent |
| `parent@demo.iqskool.com` | `/parent` | Parent of Tolu |
| `teacher@demo.iqskool.com` | `/teach` | Also a parent (shows the role switcher); teacher at Demo Academy |
| `tutor@demo.iqskool.com` | `/tutor` | Private tutor |
| `school@demo.iqskool.com` | `/school` | Admin of Demo Academy, Lagos |
| `club@demo.iqskool.com` | `/school` | Lead of Demo Coding & Chess Club |
| `judge@demo.iqskool.com` | `/judge` | Olympiad judge |
| `sponsor@demo.iqskool.com` | `/sponsor` | Sponsor |
| `author@demo.iqskool.com` | `/author` | Content author |
| `admin@demo.iqskool.com` | `/admin` | Staff: two-step verification required |
| `gamemgr@demo.iqskool.com` | `/game-manager` | Staff: MindGames and Olympiad |
| `exammgr@demo.iqskool.com` | `/exam-manager` | Staff: ExamPrep |
| `safeguarding@demo.iqskool.com` | `/safeguarding` | Staff: safeguarding lead |
| `support@demo.iqskool.com` | `/support` | Staff: support desk |
| `finance@demo.iqskool.com` | `/finance` | Staff: finance |
| `leadtutor@demo.iqskool.com` | `/teach` | IQSkool lead tutor: teacher of every IQSkool Academy class |
| `paydemo1@demo.iqskool.com` | `/parent` | Chioma Okafor, parent of Ebuka (9), Free plan: Paystack demo |
| `paydemo2@demo.iqskool.com` | `/parent` | Ibrahim Bello, parent of Fatima (14), Free plan: Paystack demo |

**Paystack demo (two unique families):** on `/dev/login`, **Sign in and pay for Pro (3 months)** signs in Chioma Okafor or Ibrahim Bello and opens the Pro checkout for their child.
- **No `PAYSTACK_SECRET`:** the local test checkout `/dev/paystack` opens; choose **Payment succeeds**.
- **A Paystack TEST secret key (`sk_test_…`):** Paystack's own test checkout opens. Use test card **4084 0840 8408 4081**, any future expiry, CVV **408**, PIN **0000**, OTP **123456**.
- **Afterwards:** the child has Pro and moves to the IQSkool Pro class for their level. Paying again extends the plan, so the demo can be repeated.
- **Never use live keys** for the demo.

**Children for one-click sign-in:** Ebuka and Fatima sign in with PIN **4826**, like Kemi.

**Children without email (step 0.7b):** Ada (6) and Kemi (8). Sign in as `parent@demo…` (Ada) or `teacher@demo…` (Kemi), open **Devices** and choose **Trust this device**, sign out, then open `/child-login`: Ada taps **lion, moon, star, football**; Kemi's PIN is **4826**.

**Class sign-in (step 0.7):** open `/class-login` on any device and type `DEM-P4B` (Primary 4 Blue) → tap **Bisi** → star, ball, moon, lion; or `DEM-J2G` → **Zainab** → sunflower, orange, turtle, star. `teacher@demo…` manages both classes under **Classes** (add learners, make a new code).

**Phone codes:** signed in as an adult, open **Security → Verify your phone number**; the SMS is written to `storage/sms/` — read it with `composer sms:last`. Then `/login?with=phone` signs in with a texted code.

**Age-band themes:** Bisi (Junior Builders) and Ada (Little Explorers) see larger, friendlier pages with **Read aloud**; staff see every band at `/admin/ui` (`admin@demo…`).

**Payments (mock):** without `PAYSTACK_SECRET`, checkout sends you to a local **Paystack test checkout** (`/dev/paystack`) where you choose success or failure — no money moves. With Paystack test keys (`sk_test_…`) you get Paystack's real hosted test checkout (test cards in Paystack's docs). Tolu has Elite for 12 months; Ada and Kemi are on Free, so their Pro pages show an upgrade panel.

**Tutor marketplace:** `tutor@demo…` is a Platinum tutor (appraised by `school@demo…` in the Demo Tutor Network, with the required courses) with a live WAEC/JAMB/BECE/NECO listing and one published subject. As `parent@demo…` open **Find a tutor**, pick WAEC, book 3 or 6 months and pay. `author@demo…` reviews tutor subjects under **Review queue**.

**Learner dashboard (StudyMate and TechKids):** sign in as `learner@demo…` (Tolu, 14, Elite). `/learn` shows the streak, this week's minutes, accuracy, mastered topics, *continue where you left off*, subjects with progress, TechKids courses and three upcoming live sessions. Four subjects are complete with lessons, worked examples and 5-question practice sets for every topic: **Elementary Mathematics** and **English Language**, and **Middle School Mathematics** and **Basic Science** (Tolu has three Mathematics topics mastered). The other 32 subjects show their summary, outcomes, exams and topic list ("Outline — lessons coming"). TechKids **Scratch, Python, Web Design and Data Analysis** are complete (lessons with code, a challenge and a quiz per module); the other 19 courses show outcomes, modules and projects. To see the Free plan, use Ada or Kemi (child sign-in above): the first topic of every subject and Module 1 of every course are open; the rest shows a lock.

**Tutor dashboard:** `tutor@demo…` has an active BECE Mathematics booking with Tolu: **Sessions** (schedule with a meeting link, complete with notes and homework, cancel), **Schedule** (week view), **Students** (Tolu's 30-day progress), **Reviews** (4.5 / 5 from two rated sessions). As `parent@demo…`, **Find a tutor** lists the sessions with the tutor's notes, and you can rate the unrated one or cancel an upcoming one.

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
| `composer db:reset -- --yes` | Local only, without Docker: drop the database and create it empty (then `composer migrate` and `composer seed-demo`) |
| `make smoke` | Check every public URL and that dashboards require sign-in |
| `make smoke-auth` | Sign-up, email links, consent, 2FA, reset, every role, social (Dev provider) |
| `make totp EMAIL=admin@demo.iqskool.com` | Local only: current 2FA code for a demo staff account |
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
| A page looks half-styled, or shows an error box in the middle (after pulling new code) | The database is behind the code: run `composer migrate` (then `composer seed-demo` if demo data is missing) and hard refresh (Ctrl+F5). Since PL-078 an error mid-page shows one clean error page, and with `APP_DEBUG=1` it names the cause |
| "Your session expired" (419) or a 500 when signing in, switching role or signing out | Since PL-078 an out-of-date page (another tab signed in or out, the back button) sends you back to a fresh copy of the page to try again, signing out always works from our own pages, and a broken session file (seen on Windows) is replaced with a new session instead of failing every page. You no longer need to restart `composer serve` |
| Start completely clean | `docker compose -f infra/compose.yml down -v` (deletes the database volume), then step 2 again |
| `composer migrate` fails with `1030 Got error 194 "Tablespace is missing for a table"` (XAMPP) | The local database is damaged: MariaDB still lists a table but its data file in `xampp\mysql\data\<DB_NAME>` is gone (the data folder was copied or restored, or MySQL stopped mid-write). The migrations are fine. Run `composer db:reset -- --yes`, then `composer migrate` and `composer seed-demo`. This deletes every row in the local database. If the reset can't drop the database: stop MySQL in the XAMPP Control Panel, delete only the `xampp\mysql\data\<DB_NAME>` folder, start MySQL and run the three commands again. `db:reset` is refused unless `APP_ENV` is `local` or `testing`. |

## 7. How this was verified

On 2026-11-18 (Option B): the site was served by real **Apache 2.4 + mod_php 8.3** using `public/.htaccess` and `infra/apache/iqskool-local.conf` (the XAMPP set-up), and by **Nginx + PHP-FPM 8.3** using `infra/nginx/iqskool-local.conf`, both against MariaDB 11.8 with settings from `.env` only. On each, `scripts/smoke-test.php` passed (74 URLs, the dashboard sign-in redirects, the branded 404, and partials, `.env` and `.htaccess` not served) and `scripts/auth-smoke.php` passed every journey. Pointing Apache at the repository root instead of `public/` returned the 403 guard page and did not serve `.env`. XAMPP itself (Windows/macOS) and PHP 8.2 were not available in the sandbox, so those were not run.

On 2026-12-16 (XAMPP database and PHP 8.2, PL-073): a **MariaDB 10.4.34** server was started with XAMPP's `my.ini` defaults (root with an empty password, `max_allowed_packet=1M`, 5M InnoDB log, 16M buffer pool, `utf8mb4_general_ci` server collation, XAMPP's SQL mode, case-insensitive table names). `php scripts/db-migrate.php` built a fresh database (252 migrations), `install.sql` imported cleanly with the `mysql` client, followed by all reference seeds and `db-seed.php --demo`, and every one of the 226 tables came out `utf8mb4_unicode_ci`. This found and fixed one problem: two tables created without an explicit collation took XAMPP's default and a join between them failed with error 1267 (migration 252 converts them). With **PHP 8.2.36** (the zip extension not loaded) against that database, `php -l` passed on every file, `scripts/smoke-test.php` passed (81 URLs) and `scripts/auth-smoke.php` passed every check. The same `install.sql` and seeds also loaded on MySQL 8.4.

On 2026-11-18 (sign-in and dashboards): migrations 171–178 applied on MariaDB 11.8, `seed-demo` loaded, the site ran with the PHP built-in server and dev router, `scripts/smoke-test.php` passed (74 URLs + 166 dashboard entries), `scripts/auth-smoke.php` passed all 98 checks (parent sign-up and email verification, wrong password, role 403s, student + guardian approval, under-13 refusal, password reset, all 15 demo accounts including staff 2FA, role switcher, Dev sign-in and account linking, child PIN and picture sign-in, courses and certificates, report sharing, appraisal), `composer install` + `composer test` ran PHPUnit, and dashboards were checked in Chromium at desktop and phone sizes with no console errors. The Docker stack (Nginx, PHP-FPM, MariaDB, Redis, Mailpit) passed `make smoke` and `make smoke-auth` the same day, with emails read from Mailpit.

Earlier on 2026-11-18 the stack was started with Docker Compose. It ran `make migrate`, `make seed-demo`, `make smoke` (70 URLs, including returning visitors with a session cookie), `make fresh`, and Option B with the PHP built-in server. Pages were also rendered in Chromium at desktop and phone sizes with no console errors. In that sandbox, image builds couldn't reach Debian's package mirror or PECL, so it used a test image with the same PHP version and settings. On a normal network, `make up` builds `infra/docker/php/Dockerfile` as written.

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| LS-01 | Option A: Docker stack with Makefile targets | ✅ | 0.2 | `infra/compose.yml` · `infra/docker/php/php.ini` |
| LS-02 | Option B: Nginx + PHP-FPM, XAMPP/Apache and the PHP built-in server | ✅ | 0.2 | `infra/nginx/iqskool-local.conf` · `infra/apache/iqskool-local.conf` · `scripts/dev-router.php` |
| LS-03 | Option C: Composer scripts for every check | ✅ | 0.2 | `scripts/db-migrate.php` · `scripts/db-seed.php` · `scripts/smoke-test.php` |
| LS-04 | Local stand-ins: mail log, SMS log, Paystack mock, social sign-in mock | ✅ | 0.7 | `scripts/dev/mail-last.php` · `scripts/dev/sms-last.php` · `public/dev/paystack.php` · `public/dev/oauth.php` |
| LS-05 | Demo accounts for every role | ✅ | 0.4 | `database/seeds/demo/users_per_role.sql` |
