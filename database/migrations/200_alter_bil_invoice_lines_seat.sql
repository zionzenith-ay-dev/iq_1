-- IQSkool — Allow school seat lines on invoices
--
-- File:    database/migrations/200_alter_bil_invoice_lines_seat.sql
-- Phase:   2 · Step 2.5 School billing and seats (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- Schools buy seats (one learner, one year) on an invoice they pay by bank transfer against a purchase order. The line
-- type "seat" marks those lines; paying the invoice opens a subscription with that many seats (org_seat_allocations).

ALTER TABLE bil_invoice_lines
  MODIFY item_type VARCHAR(16) NULL;
ALTER TABLE bil_invoice_lines DROP CONSTRAINT chk_bil_invoice_lines_item_type;
ALTER TABLE bil_invoice_lines ADD CONSTRAINT chk_bil_invoice_lines_item_type CHECK (item_type IN ('plan','course','resource','tutoring','seat'));
