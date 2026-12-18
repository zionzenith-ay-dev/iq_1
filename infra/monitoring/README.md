# Monitoring

> Owner: DevOps/SRE · Status: Current · Related: [../../docs/observability.md](../../docs/observability.md)

Prometheus (metrics), Loki (logs), Grafana (dashboards and alerts), Sentry (errors), uptime checks from two regions. Dashboards as code in `dashboards/`: engineering SLOs, business, AI (GPU, TTFT, cost), safety queue. Alert rules in `alerts/`, each linking to a runbook in `docs/runbooks/`.
