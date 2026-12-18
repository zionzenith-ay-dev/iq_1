-- IQSkool — Create table en_appraisal_cycles
--
-- File:    database/migrations/149_create_en_appraisal_cycles.sql
-- Phase:   3 · Step 3.4 EdNet v2: appraisal and Ed-Connect (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for en_appraisal_cycles).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS en_appraisal_cycles (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  framework_id CHAR(36) NOT NULL,
  name VARCHAR(160) NOT NULL,
  kind VARCHAR(10) NOT NULL DEFAULT 'school' CHECK (kind IN ('school','self')),
  opens_on DATE NOT NULL,
  closes_on DATE NOT NULL,
  settings JSON NOT NULL DEFAULT ('{}'),
  status VARCHAR(12) NOT NULL DEFAULT 'open' CHECK (status IN ('draft','open','moderation','closed')),
  created_by CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_cycle_org (org_id),
  CONSTRAINT fk_cy_fw FOREIGN KEY (framework_id) REFERENCES en_appraisal_frameworks(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
