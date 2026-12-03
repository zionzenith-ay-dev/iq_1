-- IQSkool — Create table bil_invoice_lines
--
-- File:    database/migrations/037_create_bil_invoice_lines.sql
-- Phase:   0 · Step 0.9 Billing and entitlements (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for bil_invoice_lines).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS bil_invoice_lines (
  id CHAR(36) PRIMARY KEY,
  invoice_id CHAR(36) NOT NULL,
  description VARCHAR(200) NOT NULL,
  price_id CHAR(36) NULL,
  quantity INT NOT NULL DEFAULT 1,
  unit_amount_minor BIGINT NOT NULL,
  amount_minor BIGINT NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  CONSTRAINT fk_il_invoice FOREIGN KEY (invoice_id) REFERENCES bil_invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
