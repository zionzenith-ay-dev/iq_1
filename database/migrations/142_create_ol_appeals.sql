-- IQSkool — Create table ol_appeals
--
-- File:    database/migrations/142_create_ol_appeals.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- A parent asks for a published result to be looked at again (within 7 days of publication). The head judge upholds
-- (re-marks and re-ranks) or rejects it with a note the parent sees.

CREATE TABLE IF NOT EXISTS ol_appeals (
id CHAR(36) NOT NULL PRIMARY KEY,
  contest_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  guardian_user_id CHAR(36) NOT NULL,
  position TINYINT NULL,
  reason TEXT NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'open' CHECK (status IN ('open','upheld','rejected')),
  decided_by CHAR(36) NULL,
  decision_note VARCHAR(1000) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_appeal_status (status, created_at),
  CONSTRAINT fk_appeal_contest FOREIGN KEY (contest_id) REFERENCES ol_contests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
