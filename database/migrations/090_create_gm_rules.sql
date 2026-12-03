-- IQSkool — Create table gm_rules
--
-- File:    database/migrations/090_create_gm_rules.sql
-- Phase:   1 · Step 1.4 Learner home, gamification, notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Reward rules staff can tune without a release: XP or coins for a module/verb/object (for example studymate passed
-- topic = 20 XP), with a daily cap per learner. Code defaults (gm_xp_for()) apply when no rule exists.

CREATE TABLE IF NOT EXISTS gm_rules (
id CHAR(36) NOT NULL PRIMARY KEY,
  module VARCHAR(10) NOT NULL,
  verb VARCHAR(20) NOT NULL,
  object_type VARCHAR(20) NOT NULL,
  xp SMALLINT NOT NULL DEFAULT 0,
  coins SMALLINT NOT NULL DEFAULT 0,
  daily_cap SMALLINT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  updated_by CHAR(36) NULL,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_rule (module, verb, object_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
