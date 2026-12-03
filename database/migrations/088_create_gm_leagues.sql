-- IQSkool — Create table gm_leagues
--
-- File:    database/migrations/088_create_gm_leagues.sql
-- Phase:   1 · Step 1.4 Learner home, gamification and notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Weekly leagues: groups of up to 30 learners in the same age band and tier, ranked by XP earned that ISO week.
-- Only bands 12–14 and 15–18 have leagues (SG-05); younger learners see their own progress (5–7) or their class (8–11).
-- closed_at is set when the week has been settled (promotion and relegation written to gm_league_members).

CREATE TABLE IF NOT EXISTS gm_leagues (
  id CHAR(36) NOT NULL PRIMARY KEY,
  week CHAR(8) NOT NULL,
  band VARCHAR(8) NOT NULL CHECK (band IN ('teen','senior')),
  tier TINYINT NOT NULL CHECK (tier BETWEEN 1 AND 4),
  closed_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_league_week (week, band, tier)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
