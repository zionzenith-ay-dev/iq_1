# IQSkool — DevOps Roadmap

> Owner: DevOps/SRE · Last reviewed: 2026-11-18 · Status: Current
> Purpose: what infrastructure and operations capability arrives when. Related: [a0_dev.md](./a0_dev.md) · [devops-guide.md](./devops-guide.md)

| When | Capability | Done when |
|---|---|---|
| Phase 0 (weeks 1–8) | Docker local stack, CI pipeline, Terraform + Ansible for staging, error tracking, uptime checks, nightly backups | Staging deploys from CI; restore test passed |
| Phase 1 (weeks 9–20) | Production (2 app servers, MariaDB + replica + MaxScale, Redis, workers), Cloudflare WAF, status page, structured logs, on-call rota, load tests | Launch checklist ops items signed |
| Launch (week 22) | 24/7 on-call for Sev-1, exam-season playbook | Two weeks of GA within SLOs |
| Phase 2 (weeks 21–34) | Realtime server, GPU servers (isolated subnet, no egress), AI metrics, KEDA-style scaler script for GPUs, Flutterwave monitoring | 500 concurrent games; AI p95 TTFT < 1.5 s |
| Phase 3 (weeks 35–52) | Code-runner servers, contest scaling, partner API monitoring, DR drill to af-south-1, cost dashboards (P20) | DR drill within RPO/RTO; cost per learner tracked |
| Year 2 | Regional database clusters for residency, Nigerian colocation option, columnar analytics store if needed | Triggers in DATABASE.md §12 met |
