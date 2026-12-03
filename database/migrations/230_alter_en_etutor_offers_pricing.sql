-- IQSkool — Alter en_etutor_offers: class kind and price band
--
-- File:    database/migrations/230_alter_en_etutor_offers_pricing.sql
-- Phase:   4 · Step 4.x EdNet marketplace — eTutor payouts and tutor KYC (docs/etutor-payouts.md, docs/paystack-integration.md §8a)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- A class is a cohort (5–20 learners, capped by the educator's tier), a private online class (one learner) or a
-- special-needs private class. price_band picks the IQSkool price (en_etutor_prices); classes made before this have no
-- band and keep the price their educator set.

ALTER TABLE en_etutor_offers
  ADD COLUMN class_kind VARCHAR(8) NOT NULL DEFAULT 'cohort' CHECK (class_kind IN ('cohort','private','special')) AFTER level_code,
  ADD COLUMN price_band VARCHAR(10) NULL CHECK (price_band IN ('jr-elem','mid-elem','sr-elem','jr-high','sr-high','a-level')) AFTER class_kind;
