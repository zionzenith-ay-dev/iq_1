-- IQSkool — Create table cat_promotions
--
-- File:    database/migrations/032_create_cat_promotions.sql
-- Phase:   0 · Step 0.9 Billing and entitlements (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for cat_promotions).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS cat_promotions (
  id CHAR(36) PRIMARY KEY,
  code VARCHAR(30) NOT NULL,
  description VARCHAR(200) NOT NULL DEFAULT '',
  discount_bps INT NULL,
  discount_minor BIGINT NULL,
  currency CHAR(3) NULL,
  applies_to JSON NOT NULL DEFAULT ('[]'),
  max_redemptions INT NULL,
  redemptions INT NOT NULL DEFAULT 0,
  starts_at DATETIME(3) NOT NULL,
  ends_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_promo_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
