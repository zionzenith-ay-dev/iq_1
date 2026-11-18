-- IQSkool — Create table acc_devices
--
-- File:    database/migrations/012_create_acc_devices.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for acc_devices).
-- Rules: InnoDB, utf8mb4, UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS acc_devices (
  id UUID PRIMARY KEY,
  org_id UUID NOT NULL,
  label VARCHAR(80) NULL,
  trusted_by UUID NOT NULL,
  token_hash BINARY(32) NOT NULL,
  last_seen_at DATETIME(3) NULL,
  revoked_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_device_token (token_hash),
  KEY ix_device_org (org_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
