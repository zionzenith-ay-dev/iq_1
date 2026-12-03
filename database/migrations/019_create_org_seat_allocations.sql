-- IQSkool — Create table org_seat_allocations
--
-- File:    database/migrations/019_create_org_seat_allocations.sql
-- Phase:   0 · Step 0.4 Foundation database (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for org_seat_allocations).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS org_seat_allocations (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  subscription_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NULL,
  assigned_at DATETIME(3) NULL,
  released_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_seat_org (org_id, subscription_id),
  CONSTRAINT fk_seat_org FOREIGN KEY (org_id) REFERENCES org_organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
