-- IQSkool — Create table sys_job_heartbeats
--
-- File:    database/migrations/237_create_sys_job_heartbeats.sql
-- Phase:   0 · Step 0.10 Operations monitoring (docs/security-qa-checklist.md SQ-O02, SQ-O03)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- The last run of each scheduled job (scripts/cron.php records it): when it started and finished, its exit code, how
-- long it took and the last line it printed. scripts/ops-check.php alerts when a job is late or failing, and /healthz
-- reports it to the uptime monitor.

CREATE TABLE IF NOT EXISTS sys_job_heartbeats (
  job VARCHAR(60) NOT NULL,
  started_at DATETIME(3) NOT NULL,
  finished_at DATETIME(3) NULL,
  exit_code SMALLINT NULL,
  duration_ms INT UNSIGNED NULL,
  last_ok_at DATETIME(3) NULL,
  failures INT UNSIGNED NOT NULL DEFAULT 0,
  summary VARCHAR(255) NULL,
  PRIMARY KEY (job)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
