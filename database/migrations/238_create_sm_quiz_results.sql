-- IQSkool — Create table sm_quiz_results
--
-- File:    database/migrations/238_create_sm_quiz_results.sql
-- Phase:   1 · Step 1.2 StudyMate (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-09. Never edit after it has been applied; add a new migration instead.
--
-- A learner's end-of-topic quiz results: one row per learner and topic with attempts, best and last score, and when
-- the quiz was first passed (80% or more). Each answer is also a learning event (an_learning_events).
-- Table design: docs/DATABASE.md §5.6.

CREATE TABLE IF NOT EXISTS sm_quiz_results (
  learner_id CHAR(36) NOT NULL,
  level_code VARCHAR(20) NOT NULL,
  subject_code VARCHAR(40) NOT NULL,
  topic_code VARCHAR(60) NOT NULL,
  org_id CHAR(36) NOT NULL,
  attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  best_pct TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_pct TINYINT UNSIGNED NOT NULL DEFAULT 0,
  passed_at DATETIME(3) NULL,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (learner_id, level_code, subject_code, topic_code),
  KEY ix_sqr_org (org_id),
  CONSTRAINT fk_sqr_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
