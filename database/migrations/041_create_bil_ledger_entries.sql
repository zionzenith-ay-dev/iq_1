-- IQSkool — Create table bil_ledger_entries
--
-- File:    database/migrations/041_create_bil_ledger_entries.sql
-- Phase:   0 · Step 0.9 Billing and entitlements (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for bil_ledger_entries).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS bil_ledger_entries (
  id CHAR(36) PRIMARY KEY,
  txn_id CHAR(36) NOT NULL,
  account VARCHAR(40) NOT NULL,
  org_id CHAR(36) NULL,
  amount_minor BIGINT NOT NULL,
  currency CHAR(3) NOT NULL,
  source_type VARCHAR(20) NOT NULL,
  source_id CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_ledger_txn (txn_id),
  KEY ix_ledger_account (account, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
