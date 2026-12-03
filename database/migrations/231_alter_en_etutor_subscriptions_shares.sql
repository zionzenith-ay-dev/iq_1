-- IQSkool — Alter en_etutor_subscriptions: how the educator is paid
--
-- File:    database/migrations/231_alter_en_etutor_subscriptions_shares.sql
-- Phase:   4 · Step 4.x EdNet marketplace — eTutor payouts and tutor KYC (docs/etutor-payouts.md, docs/paystack-integration.md §8a)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- Fixed when the place is requested, so a family's term is paid out on the rules it was sold under: origin (own =
-- registered through the teaching educator's link; assigned = placed by IQSkool), the educator's tier then, their share,
-- and the registering educator (another educator whose link brought the family) with their add-on share for the first
-- months. special_minor is the special-needs charge included in monthly_price_minor.

ALTER TABLE en_etutor_subscriptions
  ADD COLUMN origin VARCHAR(8) NULL CHECK (origin IN ('own','assigned')) AFTER platform_fee_bps,
  ADD COLUMN tutor_tier VARCHAR(6) NULL CHECK (tutor_tier IN ('tier1','tier2','tier3')) AFTER origin,
  ADD COLUMN teacher_share_bps INT NULL AFTER tutor_tier,
  ADD COLUMN referrer_user_id CHAR(36) NULL AFTER teacher_share_bps,
  ADD COLUMN referrer_bps INT NOT NULL DEFAULT 0 AFTER referrer_user_id,
  ADD COLUMN special_minor BIGINT NOT NULL DEFAULT 0 AFTER referrer_bps,
  ADD KEY ix_etsub_educator (educator_user_id, status);
