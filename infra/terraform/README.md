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

## Edge security and email DNS (`security.tf`, written 2026-12-03)

Cloudflare zone settings (Full strict TLS, TLS 1.2 minimum, HTTPS only), authenticated origin pulls, the managed and OWASP WAF rule sets, custom rules (block code paths, challenge risky sign-in traffic), edge rate limits on sign-in/sign-up/reset/code endpoints, and SPF, DMARC, DKIM and CAA records. Run `terraform plan` with `CLOUDFLARE_API_TOKEN` (Zone: Edit, DNS: Edit, Firewall: Edit) and attach the plan to the pull request. The origin side is in `infra/nginx/` (TLS, Cloudflare client address) and `infra/ansible/site.yml` (HTTPS only from Cloudflare ranges). docs/security-qa-checklist.md SQ-A15, SQ-N01–N06.
