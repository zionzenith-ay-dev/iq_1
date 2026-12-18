-- IQSkool — Create table gm_league_members
--
-- File:    database/migrations/089_create_gm_league_members.sql
-- Phase:   1 · Step 1.4 Learner home, gamification and notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Who is in which weekly league, their final XP and rank, and the outcome (promoted, stayed, relegated) once the
-- week closes. A learner is in at most one league per week.

CREATE TABLE IF NOT EXISTS gm_league_members (
  league_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  week CHAR(8) NOT NULL,
  org_id CHAR(36) NOT NULL,
  final_xp INT NULL,
  final_rank SMALLINT NULL,
  outcome VARCHAR(10) NULL CHECK (outcome IN ('promoted','stayed','relegated')),
  joined_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (league_id, learner_id),
  UNIQUE KEY uq_member_week (learner_id, week),
  CONSTRAINT fk_lm_league FOREIGN KEY (league_id) REFERENCES gm_leagues(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
