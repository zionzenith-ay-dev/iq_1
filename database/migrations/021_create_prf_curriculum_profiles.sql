-- IQSkool — Create table prf_curriculum_profiles
--
-- File:    database/migrations/021_create_prf_curriculum_profiles.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for prf_curriculum_profiles).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS prf_curriculum_profiles (
  learner_id CHAR(36) PRIMARY KEY,
  framework_code VARCHAR(20) NOT NULL DEFAULT 'NG-NERDC',
  level_code VARCHAR(20) NOT NULL CHECK (level_code IN ('elementary','middle-school','high-school','a-level')),
  class_level VARCHAR(12) NOT NULL,
  exam_targets JSON NOT NULL DEFAULT ('[]'),
  subjects JSON NOT NULL DEFAULT ('[]'),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  CONSTRAINT fk_cp_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
