-- IQSkool — Create table ol_judges
--
-- File:    database/migrations/140_create_ol_judges.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- Judges assigned to a contest (by an admin). The head judge publishes results and decides appeals.

CREATE TABLE IF NOT EXISTS ol_judges (
contest_id CHAR(36) NOT NULL,
  user_id CHAR(36) NOT NULL,
  role VARCHAR(6) NOT NULL DEFAULT 'judge' CHECK (role IN ('head','judge')),
  assigned_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (contest_id, user_id),
  KEY ix_judge_user (user_id),
  CONSTRAINT fk_judge_contest FOREIGN KEY (contest_id) REFERENCES ol_contests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
