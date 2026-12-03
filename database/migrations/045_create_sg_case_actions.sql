-- IQSkool — Create table sg_case_actions
--
-- File:    database/migrations/045_create_sg_case_actions.sql
-- Phase:   0 · Step 0.10 Admin basics, safeguarding and support (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for sg_case_actions).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS sg_case_actions (
  id CHAR(36) PRIMARY KEY,
  case_id CHAR(36) NOT NULL,
  staff_id CHAR(36) NOT NULL,
  action VARCHAR(30) NOT NULL,
  notes TEXT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  CONSTRAINT fk_sca_case FOREIGN KEY (case_id) REFERENCES sg_cases(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
