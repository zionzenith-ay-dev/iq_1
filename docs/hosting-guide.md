# IQSkool — Hosting Guide: single server and shared hosting

> Owner: DevOps/SRE · Last reviewed: 2026-11-19 · Status: Current
> Purpose: run IQSkool outside the main cloud setup — on **one VPS** (full platform except GPUs: pilots, small deployments, a Nigerian data centre) or on **cPanel shared hosting** (marketing site or demo only). Merges the former cpanel-guide.md and cpanel-vps-setup-guide.md. Production cloud: [deployment.md](./deployment.md) · local machines: [local-setup.md](./local-setup.md).

| Option | Runs | Doesn't run |
|---|---|---|
| Single VPS (§1) | Everything except AI: site, workers, realtime, cron | AI features (need a GPU server) |
| cPanel shared hosting (§2) | Public pages, sign-up, StudyMate and TechKids lessons, Paystack test checkout | Realtime games, live contests, code runner, AI, Supervisor workers |

## 1. Single VPS (Ubuntu 24.04)

### 1. Size

Minimum 4 vCPU, 8 GB RAM, 160 GB SSD for a pilot of ~2,000 learners. AI features need a separate GPU server (or stay off).

### 2. Install

```bash
sudo apt update && sudo apt -y upgrade
```

```bash
sudo apt -y install nginx redis-server supervisor unzip git ufw fail2ban php8.3-fpm php8.3-cli php8.3-mysql php8.3-redis php8.3-intl php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-opcache
```

Install MariaDB 11.8 from the MariaDB repository (`mariadb_repo_setup --mariadb-server-version=11.8`), then:

```bash
sudo mariadb-secure-installation
```

### 3. Firewall and hardening

```bash
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable
```

SSH keys only (disable password login), fail2ban on, unattended security upgrades on, MariaDB bound to localhost.

### 4. App

Create `/srv/iqskool/{releases,shared}`, deploy as in [deployment.md §3](./deployment.md), set `shared/.env`, run migrations and seeds.

### 5. Nginx site

```nginx
server {
    listen 443 ssl http2;
    server_name iqskool.com www.iqskool.com;
    root /srv/iqskool/current/public;
    location ~ /[._] { return 404; }    # partials and dotfiles
    location = /sitemap.xml { rewrite ^ /sitemap.xml.php last; }
    location / { try_files $uri @php; }
    location @php {                      # clean URLs always go through PHP-FPM (never serve .php as static)
        if (-f $document_root$uri.php)       { rewrite ^ $uri.php last; }
        if (-f $document_root$uri/index.php) { rewrite ^ $uri/index.php last; }
        return 404;
    }
    location ~ \.php$ { include fastcgi_params; fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name; fastcgi_pass unix:/run/php/php8.3-fpm.sock; }
    location /ws { proxy_pass http://127.0.0.1:8090; proxy_http_version 1.1; proxy_set_header Upgrade $http_upgrade; proxy_set_header Connection "upgrade"; }
}
```

TLS with Let's Encrypt (`certbot --nginx`) or Cloudflare origin certificates.

### 6. Workers and realtime

Copy `services/supervisor/iqskool.conf` to `/etc/supervisor/conf.d/` (outbox relay, notifications, grading, realtime on port 8090), then `sudo supervisorctl reread && sudo supervisorctl update`. Add cron jobs from [deployment.md §7](./deployment.md).

### 7. Backups

Nightly `mariabackup` to an encrypted off-site bucket; monthly restore test on a spare VPS.

### 8. Checks

`/status` returns OK; sign-in works; a WebSocket chess game connects; `supervisorctl status` shows all programs running.

## 2. cPanel shared hosting

Production needs a VPS or cloud because cPanel can't run the realtime server, queue workers, code runner or AI.

### What works on cPanel

Public pages, sign-up, StudyMate and TechKids browser labs (demo), Paystack test checkout. Not supported: MindGames realtime, Olympiad live contests, server code runner, AI features, Supervisor workers (use cron instead).

### Steps

1. **PHP version:** cPanel → *MultiPHP Manager* → PHP 8.3; enable extensions `pdo_mysql`, `intl`, `sodium`, `mbstring`, `opcache` (*Select PHP Version*).
2. **Database:** *MySQL Databases* → create database `iqskool` and a user with all privileges (MariaDB 10.11+; vector features need 11.8 and are not used here).
3. **Upload:** upload the release zip to `~/iqskool/` (outside `public_html`) and extract.
4. **Document root:** point the domain's document root to `~/iqskool/public` (*Domains* → *Manage*).
5. **Config:** copy `.env.example` to `~/iqskool/.env` and fill in values (never inside `public`).
6. **Install:** *Terminal* (or SSH): `php ~/iqskool/scripts/db-migrate.php` then `php ~/iqskool/scripts/db-seed.php` (add `--demo` for demo data).
7. **Clean URLs:** nothing to add — the release ships `public/.htaccess` (the same rules as Nginx; tested on Apache 2.4). Make sure the document root is `public/`: the root `.htaccess` refuses to serve the repository folder.

8. **Cron:** *Cron Jobs* → every 5 minutes `php ~/iqskool/scripts/renewals.php` and run the outbox relay in batch mode (`php ~/iqskool/services/workers/outbox_relay.php --once`).
9. **SSL:** *SSL/TLS Status* → AutoSSL.
10. **Smoke test:** open `/`, `/pricing`, `/register`, `/status`.

### Upgrades and rollback

Upload the new release to a new folder, run migrations, switch the document root to the new folder; switch back to roll back.

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-19-nov-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| HG-01 | Apache rules for cPanel (rewrite to `.php`, deny dotfiles and partials) | ✅ | 0.2 | `public/.htaccess` |
| HG-02 | Nginx + PHP-FPM site file for a single VPS | ✅ | 0.2 | `infra/nginx/iqskool-local.conf` · `infra/docker/nginx/default.conf` |
| HG-03 | Environment file wizard | ✅ | 0.2 | `scripts/dev/setup-env.php` |
| HG-04 | Install rehearsed on a real cPanel account and a fresh VPS, with timings | ☐ | L.1 | `docs/hosting-guide.md` |
| HG-05 | One-command VPS provisioning (Ansible single-host play) | ☐ | L.1 | `infra/ansible/` |
