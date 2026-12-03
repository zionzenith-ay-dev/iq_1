-- IQSkool — Alter bil_invoice_lines: etutoring line type
--
-- File:    database/migrations/210_alter_bil_invoice_lines_etutoring.sql
-- Phase:   2 · Step 2.4 EdNet v1 — eTutor (docs/a0_dev.md, docs/CLIENT_REQUIREMENTS.md FR-EN-15–17)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- A direct eTutoring subscription is paid on an invoice line of type "etutoring" (item_ref = en_etutor_subscriptions.id).

ALTER TABLE bil_invoice_lines
  MODIFY item_type VARCHAR(16) NULL;
ALTER TABLE bil_invoice_lines DROP CONSTRAINT chk_bil_invoice_lines_item_type;
ALTER TABLE bil_invoice_lines ADD CONSTRAINT chk_bil_invoice_lines_item_type CHECK (item_type IN ('plan','course','resource','tutoring','seat','etutoring'));
