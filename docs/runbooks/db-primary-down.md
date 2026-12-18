# IQSkool runbook — Database primary down

> Owner: SRE + Tech lead · Last reviewed: 2026-11-19 · Status: Current
> Purpose: writes are failing. Related: [README](./README.md) · [observability.md §2](../observability.md) · [OPERATIONS.md §6](../OPERATIONS.md)

**Severity:** Sev-1 · **Applies:** production, once its monitoring is live (step L.1)

## 1. What it means

The primary MariaDB server is not accepting connections. `/status` shows the database as down; sign-in and practice fail.

## 2. Check

1. MaxScale: did automatic failover promote a replica? (`maxctrl list servers`.)
2. Host health: power, disk, memory (OOM killer in `journalctl`).

## 3. Fix

1. Failover done → check the app reconnects (`/status`), then rebuild the old primary as a replica.
2. No failover → promote the healthiest replica by hand, point MaxScale at it, then fix the old primary.
3. Single-server installs (VPS, cPanel): restart MariaDB; if the data is damaged, [restore-backup](./restore-backup.md).

## 4. Confirm it is fixed

- `/status` shows the database ok.
- A test sign-in and a practice answer work.
- No writes were lost (compare the last binlog position).

## 5. Escalate and record

Page the tech lead at once. Status page within 15 minutes. Write the incident in the log (OPERATIONS.md P12): start and end time, impact, cause, fix, follow-ups. Sev-1 and Sev-2 get a blameless post-mortem within 5 business days.
