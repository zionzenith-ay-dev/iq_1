-- IQSkool — Create table en_etutor_referral_credits
--
-- File:    database/migrations/232_create_en_etutor_referral_credits.sql
-- Phase:   4 · Step 4.x EdNet marketplace — eTutor payouts and tutor KYC (docs/etutor-payouts.md, docs/paystack-integration.md §8a)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- How many paid months of a registered learner have earned their registering educator the register share, per product
-- (main plan or eTutoring add-on), so it stops after the first months (en_etutor_rates.register_months). learner_key is
-- the learner id, or '' for a family plan's header line.

CREATE TABLE IF NOT EXISTS en_etutor_referral_credits (
  user_id CHAR(36) NOT NULL,
  learner_key VARCHAR(36) NOT NULL,
  product VARCHAR(6) NOT NULL CHECK (product IN ('plan','addon')),
  educator_user_id CHAR(36) NOT NULL,
  months_credited TINYINT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (user_id, learner_key, product),
  KEY ix_etrc_educator (educator_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
