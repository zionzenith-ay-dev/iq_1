-- IQSkool — Create table ol_marks
--
-- File:    database/migrations/141_create_ol_marks.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- A judge's mark for one written answer. Judges see papers by code only (never names). When two or more judges mark
-- the same answer, the learner gets the average.

CREATE TABLE IF NOT EXISTS ol_marks (
id CHAR(36) NOT NULL PRIMARY KEY,
  contest_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  position TINYINT NOT NULL,
  judge_id CHAR(36) NOT NULL,
  points DECIMAL(5,2) NOT NULL,
  comment VARCHAR(500) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_mark (contest_id, learner_id, position, judge_id),
  CONSTRAINT fk_mark_contest FOREIGN KEY (contest_id) REFERENCES ol_contests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
