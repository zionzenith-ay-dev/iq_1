-- IQSkool — Create table bil_entitlements
--
-- File:    database/migrations/042_create_bil_entitlements.sql
-- Phase:   0 · Step 0.9 Billing and entitlements (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for bil_entitlements).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS bil_entitlements (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NULL,
  educator_id CHAR(36) NULL,
  feature VARCHAR(80) NOT NULL,
  limits JSON NOT NULL DEFAULT ('{}'),
  source VARCHAR(60) NOT NULL,
  starts_at DATETIME(3) NOT NULL,
  expires_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_ent_lookup (org_id, feature, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
