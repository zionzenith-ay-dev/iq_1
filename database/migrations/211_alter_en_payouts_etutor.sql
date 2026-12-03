-- IQSkool — Alter en_payouts: eTutor payout sources
--
-- File:    database/migrations/211_alter_en_payouts_etutor.sql
-- Phase:   2 · Step 2.4 EdNet v1 — eTutor (docs/a0_dev.md, docs/CLIENT_REQUIREMENTS.md FR-EN-15–17)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- Educator payouts from eTutor: "etutoring" (a month of a direct eTutoring subscription, paid for lessons delivered) and
-- "referral" (a share of a plan bought through the educator's link).

ALTER TABLE en_payouts
  MODIFY source_type VARCHAR(10) NOT NULL;
ALTER TABLE en_payouts DROP CONSTRAINT chk_en_payouts_source_type;
ALTER TABLE en_payouts ADD CONSTRAINT chk_en_payouts_source_type CHECK (source_type IN ('booking','royalty','adjustment','etutoring','referral'));
