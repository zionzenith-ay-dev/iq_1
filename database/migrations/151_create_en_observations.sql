-- IQSkool — Create table en_observations
--
-- File:    database/migrations/151_create_en_observations.sql
-- Phase:   3 · Step 3.4 EdNet v2: appraisal and Ed-Connect (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for en_observations).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS en_observations (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  appraisal_id CHAR(36) NOT NULL,
  observer_id CHAR(36) NOT NULL,
  observed_at DATETIME(3) NOT NULL,
  class_ref VARCHAR(60) NULL,
  scores JSON NOT NULL,
  strengths TEXT NULL,
  next_steps TEXT NULL,
  captured_offline BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_obs_appraisal (appraisal_id),
  CONSTRAINT fk_ob_ap FOREIGN KEY (appraisal_id) REFERENCES en_appraisals(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
