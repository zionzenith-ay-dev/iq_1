-- IQSkool — Create table sg_reports
--
-- File:    database/migrations/043_create_sg_reports.sql
-- Phase:   0 · Step 0.10 Admin basics, safeguarding and support (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for sg_reports).
-- Rules: InnoDB, utf8mb4, UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS sg_reports (
  id UUID PRIMARY KEY,
  reporter_type VARCHAR(8) NOT NULL CHECK (reporter_type IN ('user','learner','system','ai')),
  reporter_id UUID NULL,
  target_type VARCHAR(30) NOT NULL,
  target_id UUID NULL,
  category VARCHAR(30) NOT NULL,
  details TEXT NULL,
  risk_level VARCHAR(8) NOT NULL DEFAULT 'normal' CHECK (risk_level IN ('normal','high','urgent')),
  due_at DATETIME(3) NOT NULL,
  case_id UUID NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_sgr_due (risk_level, due_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
