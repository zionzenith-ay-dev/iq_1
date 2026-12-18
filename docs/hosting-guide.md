# IQSkool — Hosting Guide: cPanel, VPS, AWS and Azure

> Owner: DevOps/SRE · Last reviewed: 2026-12-03 · Status: Current
> Purpose: step-by-step installs for every supported way to host IQSkool outside your own machine: **cPanel shared hosting**, **cPanel/WHM on a VPS**, a **plain Ubuntu VPS**, **AWS** and **Azure**. The multi-server production layout and release steps are in [deployment.md](./deployment.md); local machines are in [local-setup.md](./local-setup.md).

## 0. Choose an option

| Option | Good for | Runs | Doesn't run | Section |
|---|---|---|---|---|
| cPanel shared hosting | Marketing site, demo, a small pilot school | Every page, sign-up, payments, lessons, cron jobs | Background workers (cron covers them), realtime games, code runner, AI | §2 |
| cPanel/WHM on a VPS | Teams that want cPanel's panels with root access | All of shared hosting, plus Redis and Supervisor workers | Realtime, code runner and AI until those are built (steps 2.2, 3.2, 2.3) | §3 |
| Plain Ubuntu VPS | Pilots and small schools (about 2,000 learners), a Nigerian data centre | Everything except AI (needs a GPU server) | AI | §4 |
| AWS | Production at any size | Everything; managed database, cache, mail and backups | — | §5 |
| Azure | Production at any size | Everything; managed database, cache and backups | — | §6 |

The database can be **MariaDB 10.4 or newer** or **MySQL 8.0.19 or newer**: every migration and seed is tested on MariaDB 10.4, 10.6 and 11.8 and on MySQL 8.4 (CI runs MariaDB 11.8 and MySQL 8.4). IDs are `CHAR(36)` UUIDs made in PHP, so no special column types are needed. The optional AI database (`php scripts/db-migrate.php --ai`) needs MariaDB 11.7+ for vector search; skip it unless you run the AI features.

## 1. What every option needs

- **PHP 8.3** with `pdo_mysql`, `sodium`, `mbstring`, `curl`, `json`, `intl` and `opcache` (`redis` too when you use Redis). No Composer packages are needed to run the site; Composer is only for the test tools.
- **The document root is the `public/` folder.** Never the repository folder: the root `.htaccess` refuses to serve it, so a wrong setup shows an error instead of your `.env`.
- **`.env` outside `public/`**, made from `.env.example`. In production set at least:

  | Setting | Value |
  |---|---|
  | `APP_ENV` | `production` |
  | `APP_DEBUG` | `0` |
  | `APP_URL` | `https://your-domain` |
  | `APP_KEY` | 64 random hex characters: `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"` |
  | `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | your database |
  | `DB_SSL_CA` | only for a managed or remote database: the CA bundle file (§5, §6) |
  | `REDIS_URL` | empty (database is used instead) or `redis://…`; `rediss://…` for TLS |
  | `TRUSTED_PROXIES` | only behind a load balancer: its address range (§5, §6) |
  | `MAIL_DRIVER=smtp` and `MAIL_*` | your mail provider |
  | `PAYSTACK_*` | live keys, once you go live ([paystack-integration.md](./paystack-integration.md)) |
  | `OPS_ALERT_EMAIL` | where operations alerts go |

- **`storage/` writable** by the user PHP runs as (logs, cache, outgoing mail in development, KYC files under `storage/private`).
- **Install the database once:** `php scripts/db-migrate.php` then `php scripts/db-seed.php` (reference data only; never `--demo` on a live site). Without a terminal, import `database/install.sql` and then the reference seeds (§2, route B).
- **Scheduled jobs:** each job runs through `php scripts/cron.php <job>`, which stops overlaps and records a heartbeat that `ops-check` watches. The schedule (UTC, from `infra/ansible/site.yml`):

  | Job | When (UTC) | Cron line times |
  |---|---|---|
  | `webhooks-deliver` | every minute | `* * * * *` |
  | `broadcasts-send` | every 5 minutes | `*/5 * * * *` |
  | `renewals` | hourly at :07 | `7 * * * *` |
  | `escrow-run` | hourly at :40 | `40 * * * *` |
  | `reconcile-payments` | daily 01:00 | `0 1 * * *` |
  | `analytics-nightly` | daily 02:00 | `0 2 * * *` |
  | `retention-cleanup` | daily 03:00 | `0 3 * * *` |
  | `build-content-packs` | daily 03:30 | `30 3 * * *` |
  | `weekly-parent-report` | Sundays 17:00 | `0 17 * * 0` |
  | `partition-maintenance` | 1st of the month 00:00 | `0 0 1 * *` |
  | `etutor-payouts` | 1st of the month 04:15 | `15 4 1 * *` |
  | `ops-check` (not through `cron.php`) | every 5 minutes | `*/5 * * * *` → `php scripts/ops-check.php --quiet` |

  If the server clock is not UTC (most cPanel servers use local time), shift the hours. For Lagos time (WAT = UTC+1), add one hour: `reconcile-payments` at `0 2 * * *`.
- **Check it:** `/healthz` returns `{"status":"ok"}`, `/status` is green, and `php scripts/smoke-test.php https://your-domain` passes (75 pages).

## 2. cPanel shared hosting

Shared hosting runs the whole website. It can't run the always-on workers, so cron does their work instead, and realtime games, the server code runner and AI stay off. The steps are written for cPanel with the *Jupiter* theme; menu names are the cPanel ones.

### 2.1 Prepare

1. **PHP:** *Software → MultiPHP Manager* → set the domain to **PHP 8.3**. Then *Select PHP Version* (CloudLinux) or *MultiPHP INI Editor*: turn on `pdo_mysql`, `sodium`, `mbstring`, `curl`, `intl`, `opcache`. Set `upload_max_filesize = 20M` and `post_max_size = 20M`.
2. **Database:** *Databases → Manage My Databases* (*MySQL Databases*):
   - create a database (cPanel adds a prefix, e.g. `cpuser_iqskool`);
   - create a user with a long password;
   - add the user to the database with **ALL PRIVILEGES**.

   Either MySQL 8 or MariaDB works (*Server Information* shows which). Shared hosts usually run MariaDB 10.6+ or MySQL 8.0.
3. **Get the code:** download the release zip (or the repository zip from GitHub) to your computer.

### 2.2 Upload

1. *Files → File Manager* → your home folder (`/home/cpuser`), **not** `public_html`. Create the folder `iqskool`.
2. Upload the zip into `iqskool` and *Extract*. You should now have `/home/cpuser/iqskool/public`, `/home/cpuser/iqskool/includes` and so on.
3. Point the website at `iqskool/public`. Pick one:
   - **A domain or subdomain you can set (best):** *Domains → Domains → Manage* (or *Create a New Domain*) → *Document Root* = `iqskool/public`.
   - **The main domain, when the document root is locked to `public_html`:** in *Terminal*, run `mv ~/public_html ~/public_html.old && ln -s ~/iqskool/public ~/public_html`. Some hosts don't allow this; ask support to change the main domain's document root, or use a subdomain.
4. Clean URLs need nothing extra: `public/.htaccess` ships with the code and works on cPanel's Apache and LiteSpeed.

### 2.3 Configure

1. In File Manager, copy `iqskool/.env.example` to `iqskool/.env` (turn on *Show Hidden Files* in *Settings*).
2. Edit `iqskool/.env`: set the values in §1. On cPanel:
   - `DB_HOST=localhost`, `DB_NAME` and `DB_USER` with the cPanel prefix;
   - `REDIS_URL=` empty (rate limits and sessions use the database);
   - `MAIL_DRIVER=smtp` with the mailbox from *Email Accounts → Connect Devices* (host `mail.your-domain`, port 465 with `MAIL_ENCRYPTION=ssl`, or 587 with `tls`);
   - `DB_SSL_CA=` and `TRUSTED_PROXIES=` empty.
3. Permissions: folders `755`, files `644`, `.env` `600`. PHP runs as your cPanel user, so `storage/` needs no extra rights.

### 2.4 Install the database

**Route A — with Terminal or SSH** (*Advanced → Terminal*, or SSH if your plan has it):

```bash
cd ~/iqskool && php -v
```

The first line must say 8.3. If it doesn't, use the full path to the 8.3 CLI in the commands below instead of `php`: `/opt/cpanel/ea-php83/root/usr/bin/php` (EasyApache) or `/opt/alt/php83/usr/bin/php` (CloudLinux).

```bash
php scripts/db-migrate.php
```

```bash
php scripts/db-seed.php
```

**Route B — no terminal (phpMyAdmin only):**

1. *Databases → phpMyAdmin* → select your database → *Import*.
2. Import `database/install.sql` (about 190 KB). It creates every table and records every migration as applied, so a later `db-migrate.php` only runs newer ones.
3. Import each file in `database/seeds/reference/` in name order (`academy_classes.sql` first, `tk_courses.sql` last), the same order `db-seed.php` uses.

Both routes give the same database. Tested: `install.sql` and the reference seeds import cleanly into MySQL 8.4 and MariaDB, and a migrate afterwards reports nothing to run.

### 2.5 Cron jobs

*Advanced → Cron Jobs*. Set *Cron Email* to your address while testing, then clear it. Add one line per job from the §1 table, with this command (change `cpuser` and the PHP path to yours):

```text
cd /home/cpuser/iqskool && /usr/local/bin/php scripts/cron.php webhooks-deliver >> storage/logs/cron.log 2>&1
```

For example, the *Common Settings* "Once Per Minute" with the command above. Repeat for each job with its times; for `ops-check` use `/usr/local/bin/php scripts/ops-check.php --quiet`. If `/usr/local/bin/php -v` is not 8.3, use the 8.3 path from 2.4. Many shared hosts allow cron only every 5 or 15 minutes: then run `webhooks-deliver` as often as allowed (webhooks just arrive a little later).

### 2.6 SSL and checks

1. *Security → SSL/TLS Status* → *Run AutoSSL*. Once the certificate is issued, set `APP_URL=https://…`.
2. Open `/`, `/pricing`, `/register`, `/status` and `/healthz`. Register a test account and check the email arrives.
3. *Metrics → Errors* shows the Apache error log; the app's own log is `iqskool/storage/logs/app-<date>.log`.

### 2.7 Upgrades and rollback

1. Upload the new release to a new folder (e.g. `iqskool-2027-01`) and copy `.env` into it. `storage/` holds logs and KYC files, so move it across (or, with Terminal, link it: `ln -s ~/iqskool/storage ~/iqskool-2027-01/storage`).
2. Run `php scripts/db-migrate.php` in the new folder (Terminal), or import `database/upgrade.sql` in phpMyAdmin (no terminal).
3. Change the document root (or the `public_html` link) to the new folder's `public`.
4. To roll back, point the document root back. Migrations only add things, so the old code still works.
5. **Uploaded over the old folder instead?** Extracting a zip over an existing copy never deletes files that a release removed or moved, and an old page can then shadow its new version (an old `public/q-fit-academy.php` once showed a raw copy key on the Q-fit page). Run `php scripts/stale-files.php` (Terminal) to list them and `php scripts/stale-files.php --delete` to remove them; without a terminal, delete the paths listed in `config/removed_files.php` in File Manager.

## 3. cPanel/WHM on a VPS

You have root, so you get everything from §2 plus Redis, real workers and a firewall. Use a VPS with at least 4 vCPU, 8 GB RAM and 160 GB SSD; cPanel itself needs about 2 GB of that RAM. Licences are per account (see cpanel.net).

### 3.1 Server (WHM, as root)

1. **Install:** a fresh server on an operating system cPanel supports (AlmaLinux 9, Rocky Linux 9 or Ubuntu 22.04 LTS; the commands below are for AlmaLinux and Rocky). Then:

   ```bash
   cd /home && curl -o latest -L https://securedownloads.cpanel.net/latest && sh latest
   ```

2. **Database:** *WHM → SQL Services → MySQL/MariaDB Upgrade* → **MariaDB 10.11** or **MySQL 8.0** (both supported by the app).
3. **PHP:** *WHM → Software → EasyApache 4 → Customize*:
   - *PHP Versions*: `ea-php83`;
   - *PHP Extensions*: `ea-php83-php-pdo`, `-mysqlnd`, `-sodium`, `-mbstring`, `-curl`, `-intl`, `-opcache`, `-fpm`;
   - *Apache Modules*: `mod_http2`, `mod_proxy_fcgi`;
   - *Review → Provision*.

   Then *MultiPHP Manager* → set the account to PHP 8.3 and turn on **PHP-FPM**.
4. **Redis** (optional but better for many users):

   ```bash
   dnf install -y epel-release && dnf install -y redis && systemctl enable --now redis
   ```

   Then *WHM → Software → Module Installers → PHP PECL* → choose `ea-php83` → install `redis`, and set `REDIS_URL=redis://127.0.0.1:6379` in `.env`. Redis listens on 127.0.0.1 only by default; keep it that way.
5. **Firewall:** *WHM → Plugins → ConfigServer Security & Firewall* (install CSF if it's not there). Allow 22 (or your SSH port), 80, 443, 2083 and 2087 from your office only if you can. Don't open 3306 or 6379.
6. **SSH:** keys only (*WHM → Security Center → SSH Password Authorization Tweak* → disable).

### 3.2 Account and app

1. *WHM → Account Functions → Create a New Account* for the domain.
2. In that account's cPanel, follow §2.1 to §2.6 (the Terminal route).

### 3.3 Workers (Supervisor)

Shared hosting runs everything through cron; on your own VPS the outbox relay and notification sender should run all the time:

```bash
dnf install -y supervisor && systemctl enable --now supervisord
```

Copy `services/supervisor/iqskool.conf` to `/etc/supervisord.d/iqskool.ini` and change in it:

- `command=/usr/bin/php` → `command=/opt/cpanel/ea-php83/root/usr/bin/php`;
- `/srv/iqskool/current` → `/home/cpuser/iqskool`;
- `user=iqskool` → `user=cpuser`;
- the log paths → `/home/cpuser/iqskool/storage/logs/…`.

```bash
supervisorctl reread && supervisorctl update && supervisorctl status
```

Both programs should be `RUNNING`. Add the cron jobs from §2.5 as the account user (*cPanel → Cron Jobs*), not as root.

### 3.4 Backups

- *WHM → Backup → Backup Configuration*: daily, keep 7, to a remote destination (S3-compatible, SFTP). This covers files and databases.
- For point-in-time restores, also take a nightly `mysqldump --single-transaction --routines` of the database to the remote destination. `scripts/backup.sh` uses `mariabackup` and suits MariaDB servers you manage yourself.
- Test a restore on a spare account every month.

## 4. Plain Ubuntu VPS (no control panel)

The cheapest full install and the one closest to production. Ubuntu 24.04 LTS; minimum 4 vCPU, 8 GB RAM, 160 GB SSD.

### 4.1 One command with Ansible (recommended)

`infra/ansible/site.yml` sets up a server end to end: hardening (SSH keys only via a bastion, fail2ban, automatic updates, firewall), PHP 8.3-FPM, Nginx with the same rules as the Docker image, Supervisor workers, every cron job and the nightly backup. For one server, put it in every group:

```ini
# infra/ansible/inventory.ini
[app]
vps1 ansible_host=203.0.113.10
[worker]
vps1
[db]
vps1
```

```bash
ansible-playbook -i infra/ansible/inventory.ini infra/ansible/site.yml --ask-vault-pass
```

Variables go in `infra/ansible/group_vars/all/` (secrets in `vault.yml`, encrypted with `ansible-vault`): `iqs_admins` (name and SSH key per admin), `bastion_cidr` (your office or bastion address, `/32`), `cloudflare_ranges` and `iqskool_env` (the whole `.env`, kept in Ansible Vault). The playbook allows HTTPS from Cloudflare only; without Cloudflare, put `0.0.0.0/0` in `cloudflare_ranges`. It installs no database server: install MariaDB or MySQL first (4.2 step 2). Then release with `--tags deploy` ([deployment.md §3](./deployment.md)).

### 4.2 By hand

1. Packages:

   ```bash
   sudo apt update && sudo apt -y upgrade
   ```

   ```bash
   sudo apt -y install nginx redis-server supervisor unzip git ufw fail2ban php8.3-fpm php8.3-cli php8.3-mysql php8.3-redis php8.3-intl php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-opcache
   ```

2. Database: Ubuntu's own `sudo apt -y install mariadb-server` (10.11) works; for 11.8 use the MariaDB repository (`mariadb_repo_setup --mariadb-server-version=11.8`). Then `sudo mariadb-secure-installation`, and create the database and a user. Keep it on 127.0.0.1.
3. Firewall: `sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable`. SSH keys only.
4. App: create `/srv/iqskool/{releases,shared}`, unpack a release into `releases/<version>`, link `current` to it, put `.env` and `storage/` in `shared/` and link them in ([deployment.md §2–3](./deployment.md)). Then `php scripts/db-migrate.php` and `php scripts/db-seed.php`.
5. Nginx: copy `infra/docker/nginx/default.conf` to `/etc/nginx/sites-available/iqskool`, change `root` from `/var/www/iqskool/public` to `/srv/iqskool/current/public` and `fastcgi_pass` from `app:9000` to `unix:/run/php/php8.3-fpm.sock`, link it into `sites-enabled`, and add TLS with `sudo certbot --nginx` (or Cloudflare origin certificates and `infra/nginx/tls.conf`). Check with `sudo nginx -t`.
6. Workers: `sudo cp services/supervisor/iqskool.conf /etc/supervisor/conf.d/ && sudo supervisorctl reread && sudo supervisorctl update`.
7. Cron: add the §1 jobs to the `iqskool` user's crontab (`sudo crontab -u iqskool -e`), e.g. `* * * * * cd /srv/iqskool/current && php scripts/cron.php webhooks-deliver >> /srv/iqskool/shared/storage/logs/cron-webhooks-deliver.log 2>&1`.
8. Backups: `scripts/backup.sh` nightly (mariabackup, compressed, checksummed, optional copy to `BACKUP_REMOTE`, 14 days kept); test a restore monthly.

## 5. AWS

Two ways: one server for a pilot, or the managed production layout. Region: **af-south-1 (Cape Town)** is closest to Nigeria; **eu-west-1 (Ireland)** has every service and lower prices.

### 5.1 One server (Lightsail or EC2)

1. **Lightsail** (simplest, fixed monthly price; in a region that offers it) or **EC2** `t3.large` / `t4g.large`, Ubuntu 24.04, 160 GB gp3 disk.
2. Give it a static IP (Lightsail *Networking* or an EC2 Elastic IP). Security group / firewall: 22 from your address only, 80 and 443 from anywhere (or from Cloudflare only).
3. Follow §4 exactly. Database and Redis run on the same server.
4. Backups: Lightsail automatic snapshots, or *AWS Backup* for EC2, plus `scripts/backup.sh` to S3 (`BACKUP_REMOTE`).

### 5.2 Production (managed services)

```text
Cloudflare → ALB (HTTPS, /healthz check) → EC2 app servers (Auto Scaling, 2+ AZs) ─┬─ RDS MySQL 8.4 or MariaDB (Multi-AZ)
                                         └→ EC2 worker server (Supervisor + cron)   ├─ ElastiCache (Valkey/Redis, TLS)
                                                                                     ├─ EFS (shared storage/)
                                                                                     └─ SES (email)
```

1. **Network:** a VPC with public subnets (ALB) and private subnets (EC2, RDS, ElastiCache) in two Availability Zones, and a NAT gateway for outgoing calls (Paystack, SMS, email).
2. **Database: RDS for MySQL 8.4** (or RDS for MariaDB 10.11/11.4), Multi-AZ, `db.m7g.large` to start, storage encrypted, automated backups 14 days, in the private subnets.
   - Parameter group: `time_zone` stays UTC; nothing else is required (the app sets its own SQL mode on each connection).
   - TLS: download the RDS CA bundle to every server, `sudo curl -o /etc/ssl/certs/rds-global-bundle.pem https://truststore.pki.rds.amazonaws.com/global/global-bundle.pem`, then set `DB_SSL_CA=/etc/ssl/certs/rds-global-bundle.pem`. The app then encrypts the connection and checks the server certificate.
   - Accounts: run `php scripts/db-grants.php` to create the restricted app, migration and reporting users (tested on MariaDB; on RDS run it as the master user).
3. **Cache: ElastiCache for Valkey or Redis OSS**, encryption in transit on. Set `REDIS_URL=rediss://:<auth-token>@<primary-endpoint>:6379` (`rediss` = TLS).
4. **Files: EFS** mounted at `/srv/iqskool/shared/storage` on every app and worker server, so logs, caches and KYC files are shared. (The S3 driver is configured in `config/storage.php` but not yet written; until it is, uploads stay on this shared disk.)
5. **App servers:** an EC2 launch template (Ubuntu 24.04) set up with `infra/ansible/site.yml` (groups `app` and `worker`), an Auto Scaling group of 2+ across the AZs, and a separate worker instance (or one app server in the `worker` group).
6. **Load balancer:** ALB with an ACM certificate, listener 443 → target group on port 80, health check path `/healthz` (200 = healthy). Set `TRUSTED_PROXIES` to the VPC range (e.g. `10.0.0.0/16`) so rate limits and logs see the visitor's address from `X-Forwarded-For`, not the ALB's.
7. **Email: SES** in the same region. Verify the domain (adds DKIM records), request production access, create SMTP credentials, then `MAIL_DRIVER=smtp`, `MAIL_HOST=email-smtp.<region>.amazonaws.com`, `MAIL_PORT=587`, `MAIL_ENCRYPTION=tls`.
8. **Secrets:** keep `.env` in *SSM Parameter Store* (SecureString) or *Secrets Manager* and write it to `/srv/iqskool/shared/.env` at boot (or keep using Ansible Vault). Give instances an IAM role, never access keys.
9. **Monitoring:** CloudWatch agent for the app logs (`storage/logs/*.log`) and alarms on ALB 5xx, RDS CPU and free storage; keep `OPS_ALERT_EMAIL` for the app's own checks.
10. **Release:** as [deployment.md §3](./deployment.md): migrate once, switch servers one at a time, smoke test.

## 6. Azure

Azure works in the same two ways. Region: **South Africa North** is closest to Nigeria; **West Europe** or **North Europe** have every service. Azure Database for MariaDB was retired in 2025, so use **Azure Database for MySQL – Flexible Server** (the app is tested on MySQL 8.4).

### 6.1 One server (a VM)

1. *Virtual machines → Create*: Ubuntu Server 24.04 LTS, `Standard_B4ms` (4 vCPU, 16 GB) or `D4s_v5`, 128 GB Premium SSD, a static public IP.
2. Network security group: SSH (22) from your address only, HTTP and HTTPS from anywhere (or Cloudflare only).
3. Follow §4 exactly.
4. Backups: *Azure Backup* for the VM (daily), plus `scripts/backup.sh` to Blob Storage.

### 6.2 Production (managed services)

```text
Cloudflare → Application Gateway (WAF, /healthz probe) → VM Scale Set app servers ─┬─ Azure Database for MySQL Flexible Server (zone-redundant HA)
                                                       → worker VM (Supervisor + cron) ├─ Azure Managed Redis (TLS)
                                                                                         ├─ Azure Files (shared storage/)
                                                                                         └─ SMTP provider
```

1. **Network:** a virtual network with subnets for the gateway, the app servers and the data services (private endpoints or VNet integration, no public database).
2. **Database: Azure Database for MySQL – Flexible Server, MySQL 8.4** (or 8.0), *General Purpose* `D2ds_v5` or larger, zone-redundant high availability, backups 14 days, private access.
   - Server parameters: leave `time_zone` and `sql_mode` as they are; the app sets both on each connection. Turn `require_secure_transport` ON (default).
   - TLS: Azure's certificates chain to public roots, so on Ubuntu use the system bundle: `DB_SSL_CA=/etc/ssl/certs/ca-certificates.crt`.
   - User names are plain (`iqs_app`), not `user@server` (that was the old single server).
3. **Cache: Azure Managed Redis** (or Azure Cache for Redis), TLS only, private endpoint. Set `REDIS_URL=rediss://:<access-key>@<name>.<region>.redis.azure.net:10000` (port 6380 for Azure Cache for Redis).
4. **Files: Azure Files** (NFS share, Premium) mounted at `/srv/iqskool/shared/storage` on every app and worker server.
5. **App servers:** a *Virtual Machine Scale Set* (Ubuntu 24.04) set up with `infra/ansible/site.yml`, 2+ instances across zones, and a worker VM for Supervisor and cron.
6. **Gateway: Application Gateway v2** with WAF, a certificate from Key Vault, backend pool = the scale set on port 80, health probe `/healthz`. Set `TRUSTED_PROXIES` to the gateway subnet (e.g. `10.1.0.0/24`).
7. **Email:** Azure blocks outgoing port 25, so use an SMTP provider on 587 (Azure Communication Services Email, SendGrid, Mailgun, or SES).
8. **Secrets: Key Vault**; give the VMs a managed identity, read the `.env` at boot, or keep using Ansible Vault.
9. **Monitoring:** Azure Monitor agent sending `storage/logs/*.log` to Log Analytics, and alerts on gateway 5xx, database CPU and storage.

**Azure App Service (no VMs):** possible for the website only. Use a *Linux, PHP 8.3* web app, set the startup command to copy a site config whose `root` is `/home/site/wwwroot/public` into Nginx and reload it, put the `.env` values in *App settings*, and run cron and workers on a small VM or as *Container Apps jobs*. This route is not tested here; the VM routes above are.

## 7. What was tested and what wasn't

| Part | Tested here | How |
|---|---|---|
| Migrations and seeds on MySQL 8.4 and MariaDB 10.4, 10.6, 11.8 | ✅ | Run twice each; CI job `mysql` runs MySQL 8.4 on every pull request and push to main |
| `install.sql` + reference seeds through an import (phpMyAdmin route) | ✅ | Imported into MySQL 8.4, then migrate reported nothing to run |
| Whole site on MySQL 8.4 (pages, 41 sign-in journeys, cron jobs) | ✅ | Smoke test (75 pages), auth-smoke (645 checks), every cron job |
| Database TLS with `DB_SSL_CA` | ✅ | MySQL 8.4 with its own CA: connection encrypted, certificate checked |
| `rediss://` URLs, `TRUSTED_PROXIES` | ✅ | Unit tests (`tests/Unit/SecurityFunctionsTest.php`) |
| Apache `.htaccess` (cPanel) and Nginx rules | ✅ | Apache 2.4 and Nginx with the smoke test |
| A real cPanel account, WHM, AWS and Azure installs | ☐ | Not available in this environment; rehearse before launch (HG-04) |

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| HG-01 | Apache rules for cPanel (rewrite to `.php`, deny dotfiles and partials) | ✅ | 0.2 | `public/.htaccess` |
| HG-02 | Nginx + PHP-FPM site file for a single VPS | ✅ | 0.2 | `infra/nginx/iqskool-local.conf` · `infra/docker/nginx/default.conf` |
| HG-03 | Environment file wizard | ✅ | 0.2 | `scripts/dev/setup-env.php` |
| HG-04 | Install rehearsed on a real cPanel account, a fresh VPS, AWS and Azure, with timings | ☐ | L.1 | `docs/hosting-guide.md` |
| HG-05 | One-command VPS provisioning — built: one playbook sets up a single server placed in every group; left: installing the database server | ◐ | L.1 | `infra/ansible/site.yml` |
| HG-06 | Database portability: MySQL 8.0.19+ and MariaDB 10.4+, `CHAR(36)` IDs, old UUID databases converted on migrate | ✅ | 0.2 | `scripts/sql_functions.php` · `scripts/db-migrate.php` · `database/legacy-checksums.tsv` |
| HG-07 | Managed cloud databases and caches over TLS (`DB_SSL_CA`, `rediss://`) and real client addresses behind a load balancer (`TRUSTED_PROXIES`) | ✅ | 0.2 | `includes/db_functions.php` · `includes/security_functions.php` |
| HG-08 | No-terminal install: `install.sql` records the migrations it contains | ✅ | 0.2 | `scripts/db-migrate.php` · `database/install.sql` |
