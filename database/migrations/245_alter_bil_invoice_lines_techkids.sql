-- IQSkool — Alter bil_invoice_lines: techkids
--
-- File:    database/migrations/245_alter_bil_invoice_lines_techkids.sql
-- Phase:   1 · Step 1.3 TechKids course add-ons and the cart (docs/billing.md §1b)
--
-- STATUS:  Written 2026-12-14. Never edit after it has been applied; add a new migration instead.
--
-- TechKids courses are premium add-ons bought from the cart (/cart): one invoice line of item_type "techkids" per course
-- (item_ref = tk_courses.slug, learner_id = the learner). Paying it grants a bil_entitlements row with feature
-- "techkids:<slug>" that opens every module of that course for that learner.

ALTER TABLE bil_invoice_lines
  MODIFY item_type VARCHAR(16) NULL;
ALTER TABLE bil_invoice_lines DROP CONSTRAINT chk_bil_invoice_lines_item_type;
ALTER TABLE bil_invoice_lines ADD CONSTRAINT chk_bil_invoice_lines_item_type CHECK (item_type IN ('plan','course','resource','tutoring','seat','etutoring','mentoring','techkids'));
