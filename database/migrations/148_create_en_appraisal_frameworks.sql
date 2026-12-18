-- IQSkool — Create table en_appraisal_frameworks
--
-- File:    database/migrations/148_create_en_appraisal_frameworks.sql
-- Phase:   3 · Step 3.4 EdNet v2: appraisal and Ed-Connect (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for en_appraisal_frameworks).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS en_appraisal_frameworks (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NULL,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(160) NOT NULL,
  version INT NOT NULL DEFAULT 1,
  standards JSON NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'active' CHECK (status IN ('draft','active','retired')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_fw (org_id, code, version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
