-- IQSkool — Create table sm_srs_cards
--
-- File:    database/migrations/071_create_sm_srs_cards.sql
-- Phase:   1 · Step 1.2 StudyMate (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Spaced-repetition cards, one per learner per practice question (Leitner boxes 1–5; a right answer moves the card up a
-- box, a wrong one back to box 1). due_at drives /learn/studymate/review. Intervals: studymate_functions.php SM_SRS_DAYS.
-- Table design: docs/DATABASE.md §5.6.

CREATE TABLE IF NOT EXISTS sm_srs_cards (
  learner_id CHAR(36) NOT NULL,
  item_ref VARCHAR(140) NOT NULL,
  org_id CHAR(36) NOT NULL,
  level_code VARCHAR(20) NOT NULL,
  subject_code VARCHAR(40) NOT NULL,
  topic_code VARCHAR(60) NOT NULL,
  item_index SMALLINT NOT NULL,
  box TINYINT UNSIGNED NOT NULL DEFAULT 1 CHECK (box BETWEEN 1 AND 5),
  due_at DATETIME(3) NOT NULL,
  reviews INT NOT NULL DEFAULT 0,
  lapses INT NOT NULL DEFAULT 0,
  last_correct BOOLEAN NULL,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (learner_id, item_ref),
  KEY ix_srs_due (learner_id, due_at),
  CONSTRAINT fk_srs_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
