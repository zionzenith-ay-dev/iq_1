-- IQSkool — Create table rs_affiliate_partners
--
-- File:    database/migrations/165_create_rs_affiliate_partners.sql
-- Phase:   2 · Step 2.7 Resource Hub (eBooks, software, ed-tools; own and affiliate) (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for rs_affiliate_partners).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS rs_affiliate_partners (
  id CHAR(36) PRIMARY KEY,
  name VARCHAR(160) NOT NULL,
  programme VARCHAR(160) NOT NULL DEFAULT '',
  website VARCHAR(255) NULL,
  commission_bps INT NOT NULL DEFAULT 0,
  cookie_days SMALLINT NOT NULL DEFAULT 30,
  payout_terms VARCHAR(255) NOT NULL DEFAULT '',
  contract_ref VARCHAR(120) NULL,
  privacy_reviewed_at DATETIME(3) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','active','paused','ended')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
