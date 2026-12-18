-- IQSkool — Create table cns_policy_versions
--
-- File:    database/migrations/025_create_cns_policy_versions.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for cns_policy_versions).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS cns_policy_versions (
  id CHAR(36) PRIMARY KEY,
  policy VARCHAR(30) NOT NULL,
  version VARCHAR(20) NOT NULL,
  jurisdiction VARCHAR(8) NOT NULL,
  summary VARCHAR(255) NOT NULL DEFAULT '',
  published_at DATETIME(3) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_policy (policy, version, jurisdiction)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
