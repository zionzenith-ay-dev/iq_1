-- IQSkool — Create table ol_submissions
--
-- File:    database/migrations/136_create_ol_submissions.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- A learner's answer to one contest problem (the latest before they finish or time runs out), marked on the server.

CREATE TABLE IF NOT EXISTS ol_submissions (
  contest_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  position TINYINT NOT NULL,
  answer VARCHAR(200) NOT NULL,
  correct BOOLEAN NOT NULL,
  points SMALLINT NOT NULL DEFAULT 0,
  submitted_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (contest_id, learner_id, position),
  CONSTRAINT fk_os_contest FOREIGN KEY (contest_id) REFERENCES ol_contests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
