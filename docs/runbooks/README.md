# IQSkool — Runbooks

> Owner: DevOps/SRE · Last reviewed: 2026-11-19 · Status: Current
> Purpose: what to do for each alert and routine task. Each runbook: what it means · how to check · how to fix · who to call. Related: [../observability.md](../observability.md) · [../OPERATIONS.md §6](../OPERATIONS.md)

## Alert runbooks

| Runbook | Means | First checks | Fix | Escalate to |
|---|---|---|---|---|
| [High 5xx rate](./high-5xx.md) | Users see errors | Last deploy? Sentry top error; DB and Redis health | Roll back (`current` symlink); feature switch off | Tech lead |
| [Slow pages](./slow-pages.md) | p95 latency high | PHP-FPM busy workers, slow-query log, Redis hit rate | Add app server; kill runaway query; fix index | Tech lead |
| [Payment success low](./payment-success-low.md) | Checkouts failing | Provider status page; webhook backlog; error codes by method | Switch default provider (Paystack ↔ Flutterwave); banner | Finance + tech lead |
| [Webhook backlog](./webhook-backlog.md) | Payments not activating | Worker running? `bil_provider_events` unprocessed | Restart worker; reprocess; verify each with provider | Finance |
| [Queue backlog](./queue-backlog.md) | Emails/reports delayed | `supervisorctl status`; failing job | Restart workers; move failing jobs to `sys_jobs_failed` | SRE |
| [DB replication lag](./db-replication-lag.md) | Stale dashboards | MaxScale status; long queries on replica | Kill long query; route reports to other replica | SRE |
| [DB primary down](./db-primary-down.md) | Writes failing | MaxScale failover status | Confirm automatic failover; check app reconnects | SRE + tech lead |
| [Redis down](./redis-down.md) | Sessions lost, slow | Redis health | Fail over to replica; app degrades to DB; rebuild leaderboards | SRE |
| [Realtime overload](./realtime-overload.md) | Games lag | Connections, CPU on realtime server | Add realtime server; pause casual matchmaking | Game lead |
| [AI saturation](./ai-saturation.md) | Slow or failing AI | GPU utilisation, queue | Add GPU server; route to Fast LLM; lower quotas; clients fall back to pre-authored hints (**never** an external API) | ML engineer |
| [AI safety spike](./ai-safety-spike.md) | Unsafe outputs | Recent prompt/model change | Roll back deployment; open safety incident | ML engineer + DSL |
| [Code-runner abuse](./code-runner-abuse.md) | Sandbox anomalies | Offending accounts | Block accounts; tighten limits | Tech lead |
| [Safeguarding SLA breach](./safeguarding-sla-breach.md) | Case not handled in time | Queue | Page DSL deputy | DSL |
| [Suspected data breach](./data-breach.md) | Security alert | Scope | Contain, preserve evidence, inform DPO now | DPO + CEO |
| [Backup failed](./backup-failed.md) | No restore point | Backup logs, storage | Rerun; fix credentials/space | SRE |

## Routine runbooks

[Restore a backup](./restore-backup.md) · [Production access](./production-access.md) · [Repository protection](./repo-protection.md) · [Rotate secrets](./rotate-secrets.md) · [Add an app server](./add-app-server.md) · [Add a GPU server](./add-gpu-server.md) · [Open next month's partitions](./open-partitions.md) · [Exam-season checklist](./exam-season.md) · [Disaster-recovery drill](./dr-drill.md) · [Block an abusive IP range](./block-ip-range.md)

Every runbook has the same five parts: what it means · check · fix · confirm it is fixed · escalate and record. Each says when it applies — some cover services that arrive in later steps (the realtime server, GPUs, the code runner) and are written now so the alert and its runbook ship together.
