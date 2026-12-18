# Ansible roles

> Owner: DevOps/SRE · Status: Current · Playbook: `infra/ansible/site.yml`

| Role | Configures |
|---|---|
| `common` | Users, SSH keys only, firewall, fail2ban, unattended upgrades, time sync |
| `php` | PHP 8.3 FPM + CLI, extensions (pdo_mysql, redis, sodium, intl, mbstring, opcache), pool sizes |
| `nginx` | Site config from `infra/docker/nginx/default.conf` (clean URLs rewritten to PHP-FPM, partials/dotfiles denied), security headers, `/ws` proxy |
| `mariadb` | MariaDB 11.8, replication, MaxScale, `mariabackup`, users (`iqs_app`, `iqs_migrator`, `iqs_report_ro`) |
| `redis` | Redis 7 with replica and persistence |
| `supervisor` | Workers and realtime server programs |
| `cron` | Scheduled jobs from docs/deployment.md §7 |
| `deploy` | Release upload, migrate, `current` symlink switch, PHP-FPM reload, smoke tests |
| `gpu` | NVIDIA drivers, Docker, vLLM containers, model weights from the private bucket, egress block |
| `monitoring` | Node, PHP-FPM, MariaDB, Redis and DCGM exporters; log shipping |
