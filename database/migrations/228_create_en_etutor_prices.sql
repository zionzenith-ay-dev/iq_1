-- IQSkool — Create table en_etutor_prices
--
-- File:    database/migrations/228_create_en_etutor_prices.sql
-- Phase:   4 · Step 4.x EdNet marketplace — eTutor payouts and tutor KYC (docs/etutor-payouts.md, docs/paystack-integration.md §8a)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- The eTutoring add-on price list, set by IQSkool (editable at /admin/etutor-pricing; defaults in
-- database/seeds/reference/etutor_pricing.sql). Price per learner per month: a class cohort by level band, a private
-- online class (elementary or high school), and the extra charge for a special-needs private class. Families buy it on
-- top of any main plan (Free included); the two are independent.

CREATE TABLE IF NOT EXISTS en_etutor_prices (
  code VARCHAR(20) NOT NULL,
  kind VARCHAR(10) NOT NULL CHECK (kind IN ('cohort','private','surcharge')),
  label VARCHAR(80) NOT NULL,
  monthly_price_minor BIGINT NOT NULL CHECK (monthly_price_minor >= 0),
  sort SMALLINT NOT NULL DEFAULT 0,
  updated_by CHAR(36) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
