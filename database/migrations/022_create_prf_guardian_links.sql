-- IQSkool — Create table prf_guardian_links
--
-- File:    database/migrations/022_create_prf_guardian_links.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for prf_guardian_links).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS prf_guardian_links (
  guardian_user_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  relationship VARCHAR(16) NOT NULL CHECK (relationship IN ('parent','legal_guardian','other')),
  is_primary BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (guardian_user_id, learner_id),
  KEY ix_gl_learner (learner_id),
  CONSTRAINT fk_gl_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
