# ADR-010: Cloud VMs behind Cloudflare, Nigerian option

- **Date:** 2026-11-18
- **Status:** Proposed
- **Deciders:** Client, Lead Product Developer, Tech lead

## Context

Learners are mostly in Nigeria on mobile networks; data residency may be required later.

## Decision

Production on AWS eu-west-2 with af-south-1 for disaster recovery, behind Cloudflare; Nginx + PHP-FPM on VMs managed by Terraform and Ansible; GPU servers from phase 2; a Nigerian colocation option kept open.

## Consequences

Good: proven, portable (plain PHP runs anywhere). Bad: cross-border latency until a local region is used. See devops-guide.md and deployment.md.
