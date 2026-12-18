-- IQSkool — Create table sys_outbox
--
-- File:    database/migrations/002_create_sys_outbox.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for sys_outbox).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS sys_outbox (
  id CHAR(36) PRIMARY KEY,
  aggregate_type VARCHAR(40) NOT NULL,
  aggregate_id CHAR(36) NOT NULL,
  event_type VARCHAR(60) NOT NULL,
  event_version TINYINT NOT NULL DEFAULT 1,
  payload JSON NOT NULL,
  org_id CHAR(36) NULL,
  request_id VARCHAR(40) NULL,
  occurred_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  published_at DATETIME(3) NULL,
  is_pending TINYINT AS (IF(published_at IS NULL, 1, NULL)) VIRTUAL,
  KEY ix_outbox_pending (is_pending, occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
