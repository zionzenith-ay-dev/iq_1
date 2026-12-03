-- IQSkool — Create table prf_wellbeing_settings
--
-- File:    database/migrations/024_create_prf_wellbeing_settings.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for prf_wellbeing_settings).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS prf_wellbeing_settings (
  learner_id CHAR(36) PRIMARY KEY,
  daily_minutes_limit SMALLINT NULL,
  bedtime_start TIME NULL,
  bedtime_end TIME NULL,
  chat_enabled BOOLEAN NOT NULL DEFAULT FALSE,
  ai_tutor_enabled BOOLEAN NOT NULL DEFAULT FALSE,
  leaderboards_visible BOOLEAN NOT NULL DEFAULT TRUE,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  CONSTRAINT fk_wb_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
