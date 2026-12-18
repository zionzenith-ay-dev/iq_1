-- IQSkool — Alter en_payouts: eTutor bonus
--
-- File:    database/migrations/234_alter_en_payouts_bonus.sql
-- Phase:   4 · Step 4.x EdNet marketplace — eTutor payouts and tutor KYC (docs/etutor-payouts.md, docs/paystack-integration.md §8a)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- "bonus": the every-fifth-month eTutor bonus for a well-rated educator (source_id = the educator, one per period).

ALTER TABLE en_payouts
  MODIFY source_type VARCHAR(10) NOT NULL;
ALTER TABLE en_payouts DROP CONSTRAINT chk_en_payouts_source_type;
ALTER TABLE en_payouts ADD CONSTRAINT chk_en_payouts_source_type CHECK (source_type IN ('booking','royalty','adjustment','etutoring','referral','escrow','bonus'));
