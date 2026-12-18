# IQSkool — DevOps Guide

> Owner: DevOps/SRE · Last reviewed: 2026-11-19 · Status: Current
> Purpose: infrastructure as code, environments, monitoring, backups and SLOs. Related: [deployment.md](./deployment.md) · [release-management.md](./release-management.md) · [observability.md](./observability.md)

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

## 8. Roadmap: what arrives when

(Formerly devops-roadmap.md.) Engineering steps and their status are in [a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026).

| When | Capability | Done when |
|---|---|---|
| Phase 0 (weeks 1–8) | Docker local stack, CI pipeline, Terraform + Ansible for staging, error tracking, uptime checks, nightly backups | Staging deploys from CI; restore test passed |
| Phase 1 (weeks 9–20) | Production (2 app servers, MariaDB + replica + MaxScale, Redis, workers), Cloudflare WAF, status page, structured logs, on-call rota, load tests | Launch checklist ops items signed |
| Launch (week 22) | 24/7 on-call for Sev-1, exam-season playbook | Two weeks of GA within SLOs |
| Phase 2 (weeks 21–34) | Realtime server, GPU servers (isolated subnet, no egress), AI metrics, KEDA-style scaler script for GPUs, Flutterwave monitoring | 500 concurrent games; AI p95 TTFT < 1.5 s |
| Phase 3 (weeks 35–52) | Code-runner servers, contest scaling, partner API monitoring, DR drill to af-south-1, cost dashboards (P20) | DR drill within RPO/RTO; cost per learner tracked |
| Year 2 | Regional database clusters for residency, Nigerian colocation option, columnar analytics store if needed | Triggers in DATABASE.md §12 met |

## Build map

How this doc becomes code. **✅** built and tested · **◐** partly built (the row says what is left) · **☐** planned, built in the step named ([a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-2-dec-2026)). Every path in a ✅ row is real code, and a ◐ row names at least one; `tests/Unit/DocsBuildMapTest.php` checks both, and [functionality-summary.md](./functionality-summary.md) counts the rows.

| ID | Requirement | Status | Step | Delivered by |
|---|---|---|---|---|
| DV-01 | Docker stack for local work (Nginx, PHP-FPM, MariaDB 11.8, Redis, Mailpit) | ✅ | 0.2 | `infra/compose.yml` · `infra/docker/php/Dockerfile` |
| DV-02 | CI with a fresh MariaDB per run | ✅ | 0.2 | `.github/workflows/ci.yml` |
| DV-03 | Staging and production with Terraform | ☐ | L.1 | `infra/terraform/` |
| DV-04 | Server configuration with Ansible (PHP-FPM, Nginx, MariaDB, Redis, Supervisor, cron, firewall) — built: playbook for hardening, PHP, Nginx, Supervisor, cron, backups and releases; left: MariaDB, Redis and GPU roles | ◐ | L.1 | `infra/ansible/site.yml` |
| DV-05 | Preview stack per pull request | ☐ | L.1 | `infra/compose.ci.yml` |
| DV-06 | Backups, restore tests and DR drills (RPO ≤ 15 min, RTO ≤ 4 h) — built: nightly backups; left: restore tests and DR drills | ◐ | 3.6 | `scripts/backup.sh` · `docs/runbooks/dr-drill.md` |
| DV-07 | SLO monitoring and alerts | ☐ | L.1 | `infra/monitoring/` |
| DV-08 | Load tests for exam season and contests | ☐ | L.1 | `infra/load-tests/` |
| DV-09 | GPU servers on an isolated subnet with no egress | ☐ | 2.3 | `infra/terraform/` |
| DV-10 | Android TWA wrapper build | ☐ | 1.6 | `infra/android-twa/` |
