-- IQSkool — Weekly MindGames allowance for learners on the free onboarding plan
--
-- File:    database/migrations/255_create_mg_free_plays.sql
-- Phase:   2 · Step 2.2 MindGames (docs/a0_dev.md) · PL-079
--
-- STATUS:  Written 2026-12-17. Never edit after it has been applied; add a new migration instead.
--
-- The free plan is an onboarding plan: a learner on it can play 5 MindGames a week, in at most 2 of the four games
-- (Chess, IQ-Word, IQ Ninja, IQ League). Pro and above have no limit. One row is one counted play. play_key makes a
-- repeat of the same round, puzzle or daily board in the same week count once. week_start is the Monday (UTC).

CREATE TABLE mg_free_plays (
  learner_id CHAR(36) NOT NULL,
  week_start DATE NOT NULL,
  play_key VARCHAR(80) NOT NULL,
  game VARCHAR(8) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (learner_id, week_start, play_key),
  KEY ix_mfp_week (learner_id, week_start, game),
  CONSTRAINT chk_mfp_game CHECK (game IN ('chess', 'iqword', 'ninja', 'league'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
