# IQSkool — DevOps Guide

> Owner: DevOps/SRE · Last reviewed: 2026-11-18 · Status: Current
> Purpose: infrastructure as code, environments, monitoring, backups and SLOs. Related: [deployment.md](./deployment.md) · [cicd-guide.md](./cicd-guide.md) · [observability.md](./observability.md) · [devops-roadmap.md](./devops-roadmap.md)

## 1. Infrastructure as code

| Tool | Manages | Folder |
|---|---|---|
| Terraform | Cloud networks, VMs, load balancer, buckets, DNS (Cloudflare), GPU servers | `infra/terraform/` |
| Ansible | Server config: PHP-FPM, Nginx, MariaDB, MaxScale, Redis, Supervisor, cron, users, firewall | `infra/ansible/` |
| Docker | Local, CI and preview stacks; GPU model servers | `infra/compose*.yml`, `infra/docker/` |

No manual changes on servers; every change is a PR.

## 2. Environments

| Env | Where | Data | Purpose |
|---|---|---|---|
| Local | Docker | Demo seeds | Development |
| CI | GitHub Actions services | Fresh per run | Tests |
| Preview | Docker per PR | Demo seeds | Review |
| Staging | Cloud, small VMs | Synthetic only, never real child data | UAT, release rehearsal |
| Production | AWS eu-west-2 (primary), af-south-1 (DR) behind Cloudflare | Real | Live |

## 3. Production topology

2+ app servers (Nginx + PHP-FPM) · 1 worker server · 1 realtime server · MariaDB primary + replica(s) with MaxScale · Redis (with replica) · object storage + CDN · code-runner servers (phase 3) · GPU servers on an isolated subnet without internet egress (phase 2).

## 4. Backups and restore

Nightly encrypted `mariabackup` + continuous binlog archive, copied cross-region; monthly restore test to an isolated server with timings recorded; quarterly full DR drill (RPO ≤ 15 min, RTO ≤ 4 h).

## 5. SLOs

| Journey | SLO |
|---|---|
| Sign-in | 99.9% success; p95 < 500 ms |
| Learn (practice answer) | 99.9%; p95 < 300 ms |
| CBT autosave | 99.95%; p95 < 250 ms |
| Pay (webhook processed) | 99.99% eventually; p95 < 1 min |
| API | Error rate < 0.5% |

## 6. Security operations

Patching monthly (critical within 7 days); SSH keys only via bastion; quarterly access review; secrets in the secret manager; WAF and bot rules at Cloudflare.

## 7. Runbooks

One per alert in [runbooks/](./runbooks/README.md).
