-- IQSkool — Create table ol_contest_problems
--
-- File:    database/migrations/134_create_ol_contest_problems.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- The problems of a contest, in order. body = {"q": "...", "options": [...]?, "answer": ..., "explain": "..."};
-- the answer and explanation are never sent to the browser before the contest ends.

CREATE TABLE IF NOT EXISTS ol_contest_problems (
  contest_id CHAR(36) NOT NULL,
  position TINYINT NOT NULL,
  kind VARCHAR(8) NOT NULL,
  CONSTRAINT chk_ol_contest_problems_kind CHECK (kind IN ('mcq','numeric')),
  body JSON NOT NULL,
  points SMALLINT NOT NULL DEFAULT 1,
  PRIMARY KEY (contest_id, position),
  CONSTRAINT fk_ocp_contest FOREIGN KEY (contest_id) REFERENCES ol_contests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
