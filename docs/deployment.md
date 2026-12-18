# IQSkool — Deployment

> Owner: DevOps/SRE · Last reviewed: 2026-12-03 · Status: Current
> Purpose: how IQSkool is installed, configured, released and rolled back, plus every cron job. Related: [devops-guide.md](./devops-guide.md) · [release-management.md](./release-management.md) · [hosting-guide.md](./hosting-guide.md)

## 1. Hosting options

| Option | Use | Guide |
|---|---|---|
| Docker, Nginx, XAMPP or the PHP server on your own machine | Local development and testing | [local-setup.md](./local-setup.md) |
| Cloud VMs (production) | Nginx + PHP-FPM 8.3 app servers, MariaDB 11.8 + MaxScale, Redis, workers, realtime, GPU servers | This doc + [devops-guide.md](./devops-guide.md) |
| cPanel shared hosting | Marketing site, demo, a small pilot (cron instead of workers; no realtime or AI) | [hosting-guide.md §2](./hosting-guide.md#2-cpanel-shared-hosting) |
| cPanel/WHM on a VPS | cPanel panels with root access: Redis and Supervisor workers too | [hosting-guide.md §3](./hosting-guide.md#3-cpanelwhm-on-a-vps) |
| Single Ubuntu VPS | Small schools or a Nigerian data-centre deployment (Ansible or by hand) | [hosting-guide.md §4](./hosting-guide.md#4-plain-ubuntu-vps-no-control-panel) |
| AWS | One Lightsail/EC2 server, or ALB + EC2 + RDS MySQL + ElastiCache + EFS + SES | [hosting-guide.md §5](./hosting-guide.md#5-aws) |
| Azure | One VM, or Application Gateway + VM Scale Set + Azure Database for MySQL + Azure Managed Redis + Azure Files | [hosting-guide.md §6](./hosting-guide.md#6-azure) |

The database can be MariaDB 10.4+ or MySQL 8.0.19+ (tested on MariaDB 10.4, 10.6, 11.8 and MySQL 8.4; CI runs MariaDB 11.8 and MySQL 8.4).

## 2. Production layout

```text
/srv/iqskool/
  releases/<version>/        # each release, built by CI (code + composer --no-dev)
  current -> releases/<version>
  shared/.env                # secrets (never in git)
  shared/storage/            # logs, cache (uploads go to object storage)
```

Nginx serves `current/public` with the rules in `infra/docker/nginx/default.conf`: real static files directly, every other URL rewritten to `<path>.php` or `<path>/index.php` and executed by PHP-FPM, `_partials` and dotfiles denied. **Never** list `$uri.php` as a non-final `try_files` argument — Nginx would send PHP source as a static file. `scripts/smoke-test.php` fails if any page exposes PHP source.

## 3. Release steps (automated by Ansible from CI)

1. Upload the release tarball to `releases/<version>` on every app server.
2. Link `shared/.env` and `shared/storage`.
3. Run migrations once: `php scripts/db-migrate.php` (expand-only).
4. Switch `current` on one app server → smoke tests → switch the rest.
5. Reload PHP-FPM (OPcache reset) and restart workers and the realtime server gracefully.
6. Smoke tests: `/status`, sign-in, a practice answer, checkout in test mode.

## 4. Rollback

Point `current` back to the previous release and reload PHP-FPM (seconds). Migrations are backwards-compatible (expand → migrate → contract), so the previous release still works. Data restores use binlog point-in-time recovery only for data incidents.

## 5. Configuration

`shared/.env` holds `APP_ENV`, `APP_URL`, database, Redis, object storage, Paystack/Flutterwave/Stripe, Termii, WhatsApp, mail, `AI_GATEWAY_URL` (internal only), encryption keys. Template: `.env.example`.

## 6. TLS, email and DNS

Cloudflare in front (Full Strict TLS, origin certificates). Email domain with SPF, DKIM and DMARC; separate transactional and marketing streams.

## 7. Cron jobs and workers

| Job | Schedule | Runs on |
|---|---|---|
| `services/workers/outbox_relay.php` | Continuous (Supervisor) | Worker server |
| `services/workers/notifications_sender.php` | Continuous | Worker server |
| `services/workers/grading_worker.php` | Continuous | Worker server |
| `services/workers/ai_batch_worker.php` | Nightly | GPU batch server |
| `services/realtime/server.php` | Continuous | Realtime server |
| `scripts/renewals.php` | Hourly | Worker server |
| `scripts/broadcasts-send.php` | Every 5 minutes | Worker server |
| `scripts/reconcile-payments.php` | Daily 02:00 WAT | Worker server |
| `scripts/analytics-nightly.php` | Daily 03:00 WAT (replica) | Worker server |
| `scripts/retention-cleanup.php` | Daily 04:00 WAT | Worker server |
| `scripts/weekly-parent-report.php` | Sundays 18:00 WAT | Worker server |
| `scripts/webhooks-deliver.php` | Every minute | Worker server |
| `scripts/build-content-packs.php` | Nightly + on publish | Worker server |
| `scripts/partition-maintenance.php` | Monthly, 1st 01:00 | Worker server |
| `scripts/leaderboard-snapshot.php` | Every 10 minutes | Worker server |
| `scripts/credential-expiry.php` | Daily | Worker server |
| `scripts/escrow-run.php` | Hourly at :40 | Worker server |
| `scripts/backup.sh` | Nightly 01:30 WAT; restore test monthly | Database server |

Built and installed by [infra/ansible/site.yml](../infra/ansible/site.yml): the outbox relay and notifications sender run under Supervisor ([services/supervisor/iqskool.conf](../services/supervisor/iqskool.conf); each exits hourly and restarts with fresh code), the cron jobs above (times converted to UTC), and the nightly backup ([scripts/backup.sh](../scripts/backup.sh): mariabackup, prepared, zstd, checksum, optional copy to `BACKUP_REMOTE`, 14 days kept). Not yet built, so not installed: the grading worker (with the code runner, step 3.2), the realtime server (step 2.2), the AI batch worker (step 2.3), `leaderboard-snapshot.php` and `credential-expiry.php`. The CI stack for end-to-end tests is [infra/compose.ci.yml](../infra/compose.ci.yml); cloud buckets and DNS are [infra/terraform/main.tf](../infra/terraform/main.tf).

Renewal reminders go 14 and 3 days before a prepaid plan ends, once each (`bil_subscriptions.reminded_14_at` / `reminded_3_at`), so the hourly run is safe. Reconciliation exits 2 when it finds a problem (unbalanced ledger, paid but unfulfilled, refund due, failed webhook) so the cron wrapper alerts finance.

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| DP-01 | Nginx rules: static files direct, PHP through FPM, never PHP source | ✅ | 0.2 | `infra/docker/nginx/default.conf` · `infra/nginx/iqskool-local.conf` · `scripts/smoke-test.php` |
| DP-02 | Apache and cPanel rules | ✅ | 0.2 | `public/.htaccess` · `infra/apache/iqskool-local.conf` |
| DP-03 | Migrations with checksums, safe to run twice | ✅ | 0.4 | `scripts/db-migrate.php` · `.github/workflows/ci.yml` |
| DP-04 | Seeds: reference everywhere, demo only on local and staging | ✅ | 0.4 | `scripts/db-seed.php` · `database/seeds/reference/price_book.sql` |
| DP-05 | Smoke and journey tests after each deploy | ✅ | 0.2 | `scripts/smoke-test.php` · `scripts/auth-smoke.php` |
| DP-06 | Monthly royalties run | ✅ | 4.1 | `scripts/royalties-run.php` |
| DP-07 | Release layout with `current` symlink, rolling switch and rollback (Ansible) | ☐ | L.1 | `infra/ansible/` |
| DP-08 | Nightly encrypted backups and monthly restore test — built: nightly mariabackup with checksum and off-site copy (encrypted at rest in the backups bucket); left: the monthly restore test | ◐ | L.1 | `scripts/backup.sh` · `docs/runbooks/restore-backup.md` |
| DP-09 | Hourly renewal reminders and daily reconciliation | ✅ | 0.9 | `scripts/renewals.php` · `scripts/reconcile-payments.php` |
| DP-10 | Outbox relay and notification workers (Supervisor) | ✅ | 1.4 | `services/workers/outbox_relay.php` · `services/workers/notifications_sender.php` · `services/supervisor/iqskool.conf` |
| DP-11 | Weekly parent report and nightly analytics | ☐ | 1.5 | `scripts/weekly-parent-report.php` · `scripts/analytics-nightly.php` |
| DP-12 | Content packs nightly and on publish | ☐ | 1.6 | `scripts/build-content-packs.php` |
| DP-13 | Grading worker | ☐ | 2.1 | `services/workers/grading_worker.php` |
| DP-14 | Realtime server and leaderboard snapshots | ☐ | 2.2 | `services/realtime/server.php` · `scripts/leaderboard-snapshot.php` |
| DP-15 | Credential expiry reminders | ☐ | 2.4 | `scripts/credential-expiry.php` |
| DP-16 | Retention clean-up and monthly partitions | ✅ | 3.6 | `scripts/retention-cleanup.php` · `scripts/partition-maintenance.php` |
| DP-17 | Monthly eTutor class payouts (cron on the 1st, 04:15) | ✅ | 2.4 | `scripts/etutor-payouts.php` · `infra/ansible/site.yml` |
| DP-18 | Tutoring escrow: release classes after the dispute window, close holds and refund undelivered classes, end mentoring subscriptions, Kuda transfer status (hourly at :40) | ✅ | 4.1 | `scripts/escrow-run.php` · `infra/ansible/site.yml` · [paystack-integration.md](paystack-integration.md) |
