-- IQSkool — Create table en_cpd_log
--
-- File:    database/migrations/125_create_en_cpd_log.sql
-- Phase:   2 · Step 2.4 EdNet v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for en_cpd_log).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS en_cpd_log (
  id CHAR(36) PRIMARY KEY,
  educator_id CHAR(36) NOT NULL,
  source VARCHAR(16) NOT NULL CHECK (source IN ('iqskool_course','webinar','mentoring','external')),
  ref_id CHAR(36) NULL,
  title VARCHAR(200) NOT NULL,
  hours DECIMAL(5,2) NOT NULL,
  evidence_ref VARCHAR(255) NULL,
  occurred_on DATE NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_cpd_educator (educator_id, occurred_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
