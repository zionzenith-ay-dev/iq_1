-- IQSkool — Create table sys_idempotency_keys
--
-- File:    database/migrations/004_create_sys_idempotency_keys.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for sys_idempotency_keys).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS sys_idempotency_keys (
  principal_id CHAR(36) NOT NULL,
  idem_key VARCHAR(80) NOT NULL,
  request_hash BINARY(32) NOT NULL,
  response_status SMALLINT NULL,
  response_body JSON NULL,
  expires_at DATETIME(3) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (principal_id, idem_key),
  KEY ix_idem_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
