-- IQSkool — Create table sm_mastery_states
--
-- File:    database/migrations/068_create_sm_mastery_states.sql
-- Phase:   1 · Step 1.2 StudyMate (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Mastery per skill (Bayesian knowledge tracing): the probability the learner has mastered a skill, updated after every
-- answer to a question tagged with it (cnt_item_skills), with the next spaced-review date.

CREATE TABLE IF NOT EXISTS sm_mastery_states (
org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  skill_id CHAR(36) NOT NULL,
  p_mastery FLOAT NOT NULL DEFAULT 0.1,
  attempts INT NOT NULL DEFAULT 0,
  correct INT NOT NULL DEFAULT 0,
  last_attempt_at DATETIME(3) NULL,
  next_review_at DATETIME(3) NULL,
  PRIMARY KEY (learner_id, skill_id),
  KEY ix_ms_review (learner_id, next_review_at),
  CONSTRAINT fk_ms_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles (id) ON DELETE CASCADE,
  CONSTRAINT fk_ms_skill FOREIGN KEY (skill_id) REFERENCES cur_skills (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
