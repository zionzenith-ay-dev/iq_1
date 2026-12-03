-- IQSkool — Create table ol_teams
--
-- File:    database/migrations/138_create_ol_teams.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- A school's team in a contest: a name, a coach (a teacher or administrator of the school) and its learners
-- (ol_registrations.team_id). Team scores are the sum of members' scores.

CREATE TABLE IF NOT EXISTS ol_teams (
id CHAR(36) NOT NULL PRIMARY KEY,
  contest_id CHAR(36) NOT NULL,
  school_org_id CHAR(36) NOT NULL,
  name VARCHAR(80) NOT NULL,
  coach_user_id CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_team_name (contest_id, school_org_id, name),
  KEY ix_team_school (school_org_id),
  CONSTRAINT fk_team_contest FOREIGN KEY (contest_id) REFERENCES ol_contests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
