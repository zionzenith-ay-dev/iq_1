-- IQSkool — Create table sm_practice_sessions
--
-- File:    database/migrations/069_create_sm_practice_sessions.sql
-- Phase:   1 · Step 1.2 StudyMate (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- One row per answered set: a topic's practice, a spaced-review set or a placement test, with its score.
-- Table design: docs/DATABASE.md §5.6.

CREATE TABLE IF NOT EXISTS sm_practice_sessions (
  id CHAR(36) NOT NULL PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  kind VARCHAR(12) NOT NULL CHECK (kind IN ('practice','review','diagnostic','assignment')),
  level_code VARCHAR(20) NULL,
  subject_code VARCHAR(40) NULL,
  topic_code VARCHAR(60) NULL,
  total SMALLINT NOT NULL,
  correct SMALLINT NOT NULL,
  pct TINYINT UNSIGNED NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_sps_learner (learner_id, kind, created_at),
  CONSTRAINT fk_sps_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
