-- IQSkool — Create table rs_affiliate_clicks
--
-- File:    database/migrations/166_create_rs_affiliate_clicks.sql
-- Phase:   2 · Step 2.7 Resource Hub (eBooks, software, ed-tools; own and affiliate) (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for rs_affiliate_clicks).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS rs_affiliate_clicks (
  id CHAR(36) PRIMARY KEY,
  item_id CHAR(36) NOT NULL,
  partner_id CHAR(36) NOT NULL,
  user_id CHAR(36) NOT NULL,
  click_token CHAR(32) NOT NULL,
  ip_hash BINARY(32) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_click_token (click_token),
  KEY ix_click_partner (partner_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
