-- IQSkool — 182: checkout details on invoices and lines (what was bought, for whom, for how long)
--
-- File:    database/migrations/182_alter_bil_checkout.sql
-- Phase:   0 · Step 0.9 Billing and Paystack checkout
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
-- Spec:    docs/billing.md · docs/ARCHITECTURE.md §8.6

ALTER TABLE bil_invoices
  ADD COLUMN buyer_user_id CHAR(36) NULL AFTER org_id,
  ADD COLUMN checkout_ref VARCHAR(100) NULL AFTER po_number,
  ADD UNIQUE KEY uq_invoice_checkout_ref (checkout_ref);

ALTER TABLE bil_invoice_lines
  ADD COLUMN item_type VARCHAR(16) NULL AFTER description,
  ADD CONSTRAINT chk_bil_invoice_lines_item_type CHECK (item_type IN ('plan','course','resource','tutoring')),
  ADD COLUMN item_ref VARCHAR(100) NULL AFTER item_type,
  ADD COLUMN learner_id CHAR(36) NULL AFTER item_ref,
  ADD COLUMN term_months TINYINT NULL AFTER learner_id,
  ADD COLUMN fulfilled_at DATETIME(3) NULL AFTER amount_minor;

ALTER TABLE bil_entitlements
  ADD COLUMN invoice_id CHAR(36) NULL AFTER source,
  ADD KEY ix_ent_learner (learner_id, feature, expires_at),
  ADD KEY ix_ent_educator (educator_id, feature, expires_at);
