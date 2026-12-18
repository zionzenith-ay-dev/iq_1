-- IQSkool — Create table org_join_codes
--
-- File:    database/migrations/018_create_org_join_codes.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for org_join_codes).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS org_join_codes (
  code VARCHAR(12) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  class_id CHAR(36) NULL,
  expires_at DATETIME(3) NOT NULL,
  max_uses INT NULL,
  uses INT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_join_org (org_id),
  CONSTRAINT fk_join_org FOREIGN KEY (org_id) REFERENCES org_organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
