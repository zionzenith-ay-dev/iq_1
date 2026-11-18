# IQSkool — Runbooks

> Owner: DevOps/SRE · Last reviewed: 2026-11-18 · Status: Current
> Purpose: what to do for each alert and routine task. Each runbook: what it means · how to check · how to fix · who to call. Related: [../observability.md](../observability.md) · [../OPERATIONS.md §6](../OPERATIONS.md)

## Alert runbooks

| Runbook | Means | First checks | Fix | Escalate to |
|---|---|---|---|---|
| High 5xx rate | Users see errors | Last deploy? Sentry top error; DB and Redis health | Roll back (`current` symlink); feature switch off | Tech lead |
| Slow pages | p95 latency high | PHP-FPM busy workers, slow-query log, Redis hit rate | Add app server; kill runaway query; fix index | Tech lead |
| Payment success low | Checkouts failing | Provider status page; webhook backlog; error codes by method | Switch default provider (Paystack ↔ Flutterwave); banner | Finance + tech lead |
| Webhook backlog | Payments not activating | Worker running? `bil_provider_events` unprocessed | Restart worker; reprocess; verify each with provider | Finance |
| Queue backlog | Emails/reports delayed | `supervisorctl status`; failing job | Restart workers; move failing jobs to `sys_jobs_failed` | SRE |
| DB replication lag | Stale dashboards | MaxScale status; long queries on replica | Kill long query; route reports to other replica | SRE |
| DB primary down | Writes failing | MaxScale failover status | Confirm automatic failover; check app reconnects | SRE + tech lead |
| Redis down | Sessions lost, slow | Redis health | Fail over to replica; app degrades to DB; rebuild leaderboards | SRE |
| Realtime overload | Games lag | Connections, CPU on realtime server | Add realtime server; pause casual matchmaking | Game lead |
| AI saturation | Slow or failing AI | GPU utilisation, queue | Add GPU server; route to Fast LLM; lower quotas; clients fall back to pre-authored hints (**never** an external API) | ML engineer |
| AI safety spike | Unsafe outputs | Recent prompt/model change | Roll back deployment; open safety incident | ML engineer + DSL |
| Code-runner abuse | Sandbox anomalies | Offending accounts | Block accounts; tighten limits | Tech lead |
| Safeguarding SLA breach | Case not handled in time | Queue | Page DSL deputy | DSL |
| Suspected data breach | Security alert | Scope | Contain, preserve evidence, inform DPO now | DPO + CEO |
| Backup failed | No restore point | Backup logs, storage | Rerun; fix credentials/space | SRE |

## Routine runbooks

Restore a backup to staging · rotate secrets · add an app server · add a GPU server · open the next month's partitions · run the exam-season checklist ([../OPERATIONS.md §6.4](../OPERATIONS.md)) · run a DR drill ([../OPERATIONS.md §6.5](../OPERATIONS.md)) · block an abusive IP range at Cloudflare.

Each runbook gets its own file in this folder (`<name>.md`) when its alert is created.
