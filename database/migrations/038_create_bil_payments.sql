-- IQSkool — Create table bil_payments
--
-- File:    database/migrations/038_create_bil_payments.sql
-- Phase:   0 · Step 0.9 Billing and entitlements (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for bil_payments).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS bil_payments (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  invoice_id CHAR(36) NULL,
  provider VARCHAR(12) NOT NULL,
  provider_ref VARCHAR(100) NOT NULL,
  method VARCHAR(16) NULL,
  amount_minor BIGINT NOT NULL,
  currency CHAR(3) NOT NULL,
  status VARCHAR(10) NOT NULL CHECK (status IN ('pending','succeeded','failed','refunded','disputed')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_payment_ref (provider, provider_ref),
  KEY ix_pay_org (org_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
