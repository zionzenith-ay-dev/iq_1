-- IQSkool — Create table ol_results
--
-- File:    database/migrations/137_create_ol_results.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for ol_results).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS ol_results (
  contest_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  score FLOAT NOT NULL,
  penalty_sec INT NOT NULL DEFAULT 0,
  rank_position INT NULL,
  participants INT NULL,
  award VARCHAR(12) NULL,
  CONSTRAINT chk_ol_results_award CHECK (award IN ('gold','silver','bronze','merit','participation')),
  rating_before FLOAT NULL,
  rating_after FLOAT NULL,
  certificate_code VARCHAR(20) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (contest_id, learner_id),
  UNIQUE KEY uq_result_cert (certificate_code),
  KEY ix_result_learner (learner_id),
  CONSTRAINT fk_result_contest FOREIGN KEY (contest_id) REFERENCES ol_contests(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
