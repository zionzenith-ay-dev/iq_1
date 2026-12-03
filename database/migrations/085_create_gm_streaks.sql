-- IQSkool — Create table gm_streaks
--
-- File:    database/migrations/085_create_gm_streaks.sql
-- Phase:   1 · Step 1.4 Learner home, gamification, notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Learning streaks kept as a row per learner (current and longest run of active days, last active day in Lagos time,
-- streak freezes left), updated by the nightly analytics job so home pages don't scan events.

CREATE TABLE IF NOT EXISTS gm_streaks (
learner_id CHAR(36) NOT NULL PRIMARY KEY,
  current_days INT NOT NULL DEFAULT 0,
  longest_days INT NOT NULL DEFAULT 0,
  last_active_on DATE NULL,
  freezes_left TINYINT NOT NULL DEFAULT 2,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  CONSTRAINT fk_str_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
