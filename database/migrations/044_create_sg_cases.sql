-- IQSkool — Create table sg_cases
--
-- File:    database/migrations/044_create_sg_cases.sql
-- Phase:   0 · Step 0.10 Admin basics, safeguarding and support (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for sg_cases).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS sg_cases (
  id CHAR(36) PRIMARY KEY,
  status VARCHAR(12) NOT NULL DEFAULT 'open' CHECK (status IN ('open','escalated','closed')),
  owner_staff_id CHAR(36) NULL,
  outcome VARCHAR(30) NULL,
  summary TEXT NULL,
  opened_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  closed_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
