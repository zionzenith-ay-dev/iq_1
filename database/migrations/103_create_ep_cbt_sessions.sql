-- IQSkool — Create table ep_cbt_sessions
--
-- File:    database/migrations/103_create_ep_cbt_sessions.sql
-- Phase:   2 · Step 2.1 ExamPrep (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- One timed mock (CBT) sitting. The question list is fixed when it starts (item_refs, StudyMate item references until the
-- ExamPrep item bank exists); the deadline is server time, so closing the browser does not stop the clock. An in-progress
-- sitting past its deadline is marked 'expired' and scored with the answers saved so far.
-- Table design: docs/DATABASE.md §5.8.

CREATE TABLE IF NOT EXISTS ep_cbt_sessions (
  id CHAR(36) NOT NULL PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  exam_code VARCHAR(30) NOT NULL,
  item_refs JSON NOT NULL,
  minutes SMALLINT NOT NULL,
  started_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  deadline_at DATETIME(3) NOT NULL,
  submitted_at DATETIME(3) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'in_progress' CHECK (status IN ('in_progress','submitted','expired')),
  correct SMALLINT NULL,
  total SMALLINT NOT NULL,
  pct TINYINT UNSIGNED NULL,
  by_subject JSON NULL,
  KEY ix_cbt_learner (learner_id, exam_code, status),
  CONSTRAINT fk_cbt_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE,
  CONSTRAINT fk_cbt_exam FOREIGN KEY (exam_code) REFERENCES ep_exams(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
