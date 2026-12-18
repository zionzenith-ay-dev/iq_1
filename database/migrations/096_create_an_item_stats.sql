-- IQSkool — Create table an_item_stats
--
-- File:    database/migrations/096_create_an_item_stats.sql
-- Phase:   1 · Step 1.4 Learner home, gamification, notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Per-question statistics built nightly: times answered, share right (difficulty), average time and the
-- point-biserial discrimination, used to flag questions to review and later for IRT calibration.

CREATE TABLE IF NOT EXISTS an_item_stats (
item_ref VARCHAR(120) NOT NULL PRIMARY KEY,
  attempts INT NOT NULL DEFAULT 0,
  correct INT NOT NULL DEFAULT 0,
  p_correct FLOAT NULL,
  avg_ms INT NULL,
  discrimination FLOAT NULL,
  flagged TINYINT(1) NOT NULL DEFAULT 0,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_is_flagged (flagged, p_correct)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
