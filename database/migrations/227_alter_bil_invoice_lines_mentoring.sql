-- IQSkool — Alter bil_invoice_lines: mentoring
--
-- File:    database/migrations/227_alter_bil_invoice_lines_mentoring.sql
-- Phase:   4 · Step 4.x EdNet marketplace — escrow and mentoring (docs/billing.md §9e–9f, docs/paystack-integration.md)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- Mentoring subscriptions are paid on an invoice line of item_type "mentoring" (item_ref = en_mentor_subscriptions.id).

ALTER TABLE bil_invoice_lines
  MODIFY item_type VARCHAR(16) NULL;
ALTER TABLE bil_invoice_lines DROP CONSTRAINT chk_bil_invoice_lines_item_type;
ALTER TABLE bil_invoice_lines ADD CONSTRAINT chk_bil_invoice_lines_item_type CHECK (item_type IN ('plan','course','resource','tutoring','seat','etutoring','mentoring'));
