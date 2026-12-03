-- IQSkool — Create table rs_affiliate_conversions
--
-- File:    database/migrations/167_create_rs_affiliate_conversions.sql
-- Phase:   2 · Step 2.7 Resource Hub (eBooks, software, ed-tools; own and affiliate) (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for rs_affiliate_conversions).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS rs_affiliate_conversions (
  id CHAR(36) PRIMARY KEY,
  partner_id CHAR(36) NOT NULL,
  click_token CHAR(32) NULL,
  partner_ref VARCHAR(120) NOT NULL,
  sale_minor BIGINT NOT NULL,
  commission_minor BIGINT NOT NULL,
  currency CHAR(3) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','approved','paid','reversed')),
  reported_at DATETIME(3) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_conversion (partner_id, partner_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
