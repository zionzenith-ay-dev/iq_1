-- IQSkool — Create table ol_integrity_flags
--
-- File:    database/migrations/139_create_ol_integrity_flags.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- Signals that a contest attempt may not be fair (very fast finish, identical answers, a judge's note). A judge
-- reviews each: cleared, warning, or disqualified (the result is withdrawn).

CREATE TABLE IF NOT EXISTS ol_integrity_flags (
id CHAR(36) NOT NULL PRIMARY KEY,
  contest_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  `signal` VARCHAR(16) NOT NULL CHECK (`signal` IN ('timing','similarity','tab_switch','paste','judge_note')),
  severity TINYINT NOT NULL DEFAULT 1,
  details JSON NULL,
  reviewed_by CHAR(36) NULL,
  outcome VARCHAR(14) NULL CHECK (outcome IN ('cleared','warning','disqualified')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_flag_contest (contest_id, outcome),
  CONSTRAINT fk_flag_contest FOREIGN KEY (contest_id) REFERENCES ol_contests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
