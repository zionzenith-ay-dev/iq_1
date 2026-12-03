-- IQSkool — Create table en_appraisals
--
-- File:    database/migrations/150_create_en_appraisals.sql
-- Phase:   3 · Step 3.4 EdNet v2: appraisal and Ed-Connect (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for en_appraisals).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS en_appraisals (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  cycle_id CHAR(36) NOT NULL,
  educator_id CHAR(36) NOT NULL,
  appraiser_id CHAR(36) NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'not_started'
    CHECK (status IN ('not_started','self_review','observation','manager_review','moderation','signed_off','appealed')),
  ratings JSON NULL,
  summary TEXT NULL,
  educator_comment TEXT NULL,
  self_submitted_at DATETIME(3) NULL,
  manager_signed_at DATETIME(3) NULL,
  signed_off_at DATETIME(3) NULL,
  version INT NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_appraisal (cycle_id, educator_id),
  KEY ix_appraisal_educator (educator_id),
  CONSTRAINT fk_ap_cycle FOREIGN KEY (cycle_id) REFERENCES en_appraisal_cycles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
