-- IQSkool — Create table org_organizations
--
-- File:    database/migrations/015_create_org_organizations.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for org_organizations).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS org_organizations (
  id CHAR(36) PRIMARY KEY,
  type VARCHAR(12) NOT NULL CHECK (type IN ('household','school','club','tutor_org')),
  name VARCHAR(160) NOT NULL,
  country CHAR(2) NOT NULL DEFAULT 'NG',
  region_code VARCHAR(8) NOT NULL DEFAULT 'NG',
  currency CHAR(3) NOT NULL DEFAULT 'NGN',
  data_region VARCHAR(20) NOT NULL DEFAULT 'eu-west-2',
  verified_at DATETIME(3) NULL,
  settings JSON NOT NULL DEFAULT ('{}'),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_org_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
