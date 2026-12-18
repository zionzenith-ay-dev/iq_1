-- IQSkool — Create table cat_products
--
-- File:    database/migrations/029_create_cat_products.sql
-- Phase:   0 · Step 0.9 Billing and entitlements (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for cat_products).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS cat_products (
  id CHAR(36) PRIMARY KEY,
  code VARCHAR(60) NOT NULL,
  kind VARCHAR(16) NOT NULL CHECK (kind IN ('plan','bulk_plan','seat_license','course_addon','event_entry','resource','cpd_course')),
  tier VARCHAR(8) NULL CHECK (tier IN ('free','pro','elite','genius')),
  name VARCHAR(80) NOT NULL,
  summary VARCHAR(255) NOT NULL DEFAULT '',
  min_learners SMALLINT NULL,
  max_learners SMALLINT NULL,
  features JSON NOT NULL DEFAULT ('{}'),
  sort_order SMALLINT NOT NULL DEFAULT 0,
  active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_product_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
