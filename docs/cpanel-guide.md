# IQSkool — cPanel Hosting Guide

> Owner: DevOps/SRE · Last reviewed: 2026-11-18 · Status: Current
> Purpose: run the **marketing site or a demo** on cPanel shared hosting. Production needs a VPS or cloud ([deployment.md](./deployment.md)) because cPanel can't run the realtime server, queue workers, code runner or AI.

## What works on cPanel

Public pages, sign-up, StudyMate and TechKids browser labs (demo), Paystack test checkout. Not supported: MindGames realtime, Olympiad live contests, server code runner, AI features, Supervisor workers (use cron instead).

## Steps

1. **PHP version:** cPanel → *MultiPHP Manager* → PHP 8.3; enable extensions `pdo_mysql`, `intl`, `sodium`, `mbstring`, `opcache` (*Select PHP Version*).
2. **Database:** *MySQL Databases* → create database `iqskool` and a user with all privileges (MariaDB 10.11+; vector features need 11.8 and are not used here).
3. **Upload:** upload the release zip to `~/iqskool/` (outside `public_html`) and extract.
4. **Document root:** point the domain's document root to `~/iqskool/public` (*Domains* → *Manage*).
5. **Config:** copy `.env.example` to `~/iqskool/.env` and fill in values (never inside `public`).
6. **Install:** *Terminal* (or SSH): `php ~/iqskool/scripts/db-migrate.php` then `php ~/iqskool/scripts/db-seed.php` (add `--demo` for demo data).
7. **Pretty URLs:** add to `public/.htaccess`:

```apacheconf
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME}.php -f
RewriteRule ^(.+)$ $1.php [L]
```

8. **Cron:** *Cron Jobs* → every 5 minutes `php ~/iqskool/scripts/renewals.php` and run the outbox relay in batch mode (`php ~/iqskool/services/workers/outbox_relay.php --once`).
9. **SSL:** *SSL/TLS Status* → AutoSSL.
10. **Smoke test:** open `/`, `/pricing`, `/register`, `/status`.

## Upgrades and rollback

Upload the new release to a new folder, run migrations, switch the document root to the new folder; switch back to roll back.
