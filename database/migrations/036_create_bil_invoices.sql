-- IQSkool — Create table bil_invoices
--
-- File:    database/migrations/036_create_bil_invoices.sql
-- Phase:   0 · Step 0.9 Billing and entitlements (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for bil_invoices).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS bil_invoices (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  number VARCHAR(30) NOT NULL,
  subscription_id CHAR(36) NULL,
  status VARCHAR(10) NOT NULL CHECK (status IN ('draft','open','paid','void','uncollectible')),
  currency CHAR(3) NOT NULL,
  subtotal_minor BIGINT NOT NULL DEFAULT 0,
  tax_minor BIGINT NOT NULL DEFAULT 0,
  total_minor BIGINT NOT NULL DEFAULT 0,
  po_number VARCHAR(60) NULL,
  issued_at DATETIME(3) NULL,
  due_at DATETIME(3) NULL,
  paid_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_invoice_number (number),
  KEY ix_inv_org (org_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
