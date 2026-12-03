-- IQSkool — Create table ol_registrations
--
-- File:    database/migrations/135_create_ol_registrations.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for ol_registrations).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS ol_registrations (
  contest_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  org_id CHAR(36) NOT NULL,
  team_id CHAR(36) NULL,
  school_org_id CHAR(36) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'registered' CHECK (status IN ('registered','withdrawn','disqualified','completed')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (contest_id, learner_id),
  KEY ix_reg_learner (learner_id),
  CONSTRAINT fk_reg_contest FOREIGN KEY (contest_id) REFERENCES ol_contests(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
