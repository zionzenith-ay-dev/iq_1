# Terraform

> Owner: DevOps/SRE · Status: Current · Related: [../../docs/devops-guide.md](../../docs/devops-guide.md)

Manages cloud resources only (server configuration is Ansible).

| Module | Creates |
|---|---|
| `network` | VPC, public/private subnets, isolated GPU subnet without internet egress, NAT, security groups |
| `compute` | App servers (Nginx + PHP-FPM), worker, realtime, code-runner and GPU servers |
| `database` | MariaDB 11.8 servers (or managed service) + MaxScale, Redis |
| `storage` | Buckets: `iqs-media`, `iqs-private`, `iqs-packs`, `iqs-models`, `iqs-backups` (cross-region copy) |
| `edge` | Cloudflare DNS, WAF rules, origin certificates |
| `monitoring` | Uptime checks, alert channels |

Layout: `environments/{staging,production}` call the modules; state in a locked remote backend; every change via pull request with `terraform plan` output attached.
