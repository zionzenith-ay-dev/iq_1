-- IQSkool — Create table bil_subscriptions
--
-- File:    database/migrations/034_create_bil_subscriptions.sql
-- Phase:   0 · Step 0.9 Billing and entitlements (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for bil_subscriptions).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS bil_subscriptions (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  status VARCHAR(10) NOT NULL CHECK (status IN ('trialing','active','past_due','grace','canceled','expired')),
  provider VARCHAR(12) NOT NULL CHECK (provider IN ('paystack','flutterwave','stripe','invoice','play_store')),
  provider_ref VARCHAR(100) NULL,
  current_period_start DATETIME(3) NOT NULL,
  current_period_end DATETIME(3) NOT NULL,
  cancel_at_period_end BOOLEAN NOT NULL DEFAULT FALSE,
  version INT NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_sub_org (org_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
