-- IQSkool — Create table cat_prices
--
-- File:    database/migrations/030_create_cat_prices.sql
-- Phase:   0 · Step 0.9 Billing and entitlements (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for cat_prices).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS cat_prices (
  id CHAR(36) PRIMARY KEY,
  product_id CHAR(36) NOT NULL,
  region_code VARCHAR(8) NOT NULL,
  currency CHAR(3) NOT NULL,
  amount_minor BIGINT NOT NULL CHECK (amount_minor >= 0),
  billing_interval VARCHAR(10) NOT NULL CHECK (billing_interval IN ('month','term','year','one_time')),
  interval_count SMALLINT NOT NULL DEFAULT 1,
  unit VARCHAR(12) NOT NULL DEFAULT 'account' CHECK (unit IN ('account','learner','educator')),
  discount_bps INT NOT NULL DEFAULT 0,
  active_from DATETIME(3) NOT NULL,
  active_to DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_price (product_id, region_code, currency, billing_interval, interval_count, active_from),
  CONSTRAINT fk_price_product FOREIGN KEY (product_id) REFERENCES cat_products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
