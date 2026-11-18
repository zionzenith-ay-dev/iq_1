# IQSkool — Deployment

> Owner: DevOps/SRE · Last reviewed: 2026-11-18 · Status: Current
> Purpose: how IQSkool is installed, configured, released and rolled back, plus every cron job. Related: [devops-guide.md](./devops-guide.md) · [cicd-guide.md](./cicd-guide.md) · [cpanel-guide.md](./cpanel-guide.md) · [cpanel-vps-setup-guide.md](./cpanel-vps-setup-guide.md)

## 1. Hosting options

| Option | Use | Guide |
|---|---|---|
| Docker Compose | Local development, CI, previews | [build-guide.md §5](./build-guide.md) |
| Cloud VMs (production) | Nginx + PHP-FPM 8.3 app servers, MariaDB 11.8 + MaxScale, Redis, workers, realtime, GPU servers | This doc + [devops-guide.md](./devops-guide.md) |
| Single VPS | Small schools or a Nigerian data-centre deployment | [cpanel-vps-setup-guide.md](./cpanel-vps-setup-guide.md) |
| cPanel shared hosting | Marketing site / demo only (no realtime, workers or AI) | [cpanel-guide.md](./cpanel-guide.md) |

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
| `scripts/reconcile-payments.php` | Daily 02:00 WAT | Worker server |
| `scripts/analytics-nightly.php` | Daily 03:00 WAT (replica) | Worker server |
| `scripts/retention-cleanup.php` | Daily 04:00 WAT | Worker server |
| `scripts/weekly-parent-report.php` | Sundays 18:00 WAT | Worker server |
| `scripts/build-content-packs.php` | Nightly + on publish | Worker server |
| `scripts/partition-maintenance.php` | Monthly, 1st 01:00 | Worker server |
| `scripts/leaderboard-snapshot.php` | Every 10 minutes | Worker server |
| `scripts/credential-expiry.php` | Daily | Worker server |
| `scripts/backup.sh` | Nightly 01:30 WAT; restore test monthly | Database server |
