-- IQSkool — Create table en_appraisal_evidence
--
-- File:    database/migrations/152_create_en_appraisal_evidence.sql
-- Phase:   3 · Step 3.4 EdNet v2: appraisal and Ed-Connect (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for en_appraisal_evidence).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS en_appraisal_evidence (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  appraisal_id CHAR(36) NOT NULL,
  kind VARCHAR(16) NOT NULL CHECK (kind IN ('lesson_plan','learner_work','cpd_record','credential','class_outcomes','survey_summary','other')),
  title VARCHAR(160) NOT NULL,
  ref VARCHAR(255) NOT NULL,
  indicator_code VARCHAR(12) NULL,
  added_by CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_ev_appraisal (appraisal_id),
  CONSTRAINT fk_ev_ap FOREIGN KEY (appraisal_id) REFERENCES en_appraisals(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
