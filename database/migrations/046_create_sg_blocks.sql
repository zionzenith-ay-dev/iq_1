-- IQSkool — Create table sg_blocks
--
-- File:    database/migrations/046_create_sg_blocks.sql
-- Phase:   0 · Step 0.10 Admin basics, safeguarding and support (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for sg_blocks).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS sg_blocks (
  blocker_type VARCHAR(8) NOT NULL,
  blocker_id CHAR(36) NOT NULL,
  blocked_type VARCHAR(8) NOT NULL,
  blocked_id CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (blocker_type, blocker_id, blocked_type, blocked_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
