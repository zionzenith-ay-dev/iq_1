-- IQSkool — Create table tk_lab_runs
--
-- File:    database/migrations/076_create_tk_lab_runs.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Code-lab projects: a learner's HTML and CSS pages, saved as they work (latest version kept), previewed in a
-- sandbox that runs no scripts, and optionally shared to their portfolio. Python and JavaScript runs arrive with the
-- code runner (step 3.2). Deviation from DATABASE.md: one row per project (not per run) until the runner exists.

CREATE TABLE IF NOT EXISTS tk_lab_runs (
  id CHAR(36) NOT NULL PRIMARY KEY,
  learner_id CHAR(36) NOT NULL,
  org_id CHAR(36) NOT NULL,
  title VARCHAR(120) NOT NULL,
  language VARCHAR(10) NOT NULL DEFAULT 'html' CHECK (language IN ('html')),
  code MEDIUMTEXT NOT NULL,
  shared_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_lab_learner (learner_id, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
