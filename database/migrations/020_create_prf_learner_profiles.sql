-- IQSkool — Create table prf_learner_profiles
--
-- File:    database/migrations/020_create_prf_learner_profiles.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for prf_learner_profiles).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS prf_learner_profiles (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  pseudo_id CHAR(36) NOT NULL,
  display_name VARCHAR(60) NOT NULL,
  birth_year SMALLINT NOT NULL,
  birth_month TINYINT NOT NULL CHECK (birth_month BETWEEN 1 AND 12),
  band VARCHAR(8) NOT NULL CHECK (band IN ('little','junior','teen','senior')),
  band_override VARCHAR(8) NULL,
  avatar_id VARCHAR(40) NULL,
  languages JSON NOT NULL DEFAULT ('["en"]'),
  timezone VARCHAR(40) NOT NULL DEFAULT 'Africa/Lagos',
  status VARCHAR(8) NOT NULL DEFAULT 'active' CHECK (status IN ('active','paused','erased')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_learner_pseudo (pseudo_id),
  KEY ix_learner_org (org_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
