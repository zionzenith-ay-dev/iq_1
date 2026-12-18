-- IQSkool — Create table sm_topic_progress
--
-- File:    database/migrations/185_create_sm_topic_progress.sql
-- Phase:   1 · Step 1.2 StudyMate (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- One row per learner per StudyMate topic (content/studymate/<level>/<subject>/subject.json): lesson read, practice
-- attempts, best and last score, and when the topic was mastered (≥ 80% in a practice set). Skill-level mastery
-- (sm_mastery_states, BKT) arrives with the skill graph in step 1.1; this table drives the learner dashboard now.
-- Table design: docs/DATABASE.md §5.6.

CREATE TABLE IF NOT EXISTS sm_topic_progress (
  learner_id CHAR(36) NOT NULL,
  org_id CHAR(36) NOT NULL,
  level_code VARCHAR(20) NOT NULL,
  subject_code VARCHAR(40) NOT NULL,
  topic_code VARCHAR(60) NOT NULL,
  lesson_done_at DATETIME(3) NULL,
  attempts SMALLINT NOT NULL DEFAULT 0,
  best_pct TINYINT UNSIGNED NULL,
  last_pct TINYINT UNSIGNED NULL,
  mastered_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (learner_id, level_code, subject_code, topic_code),
  KEY ix_stp_recent (learner_id, updated_at),
  CONSTRAINT fk_stp_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
