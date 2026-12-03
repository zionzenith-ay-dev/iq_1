-- IQSkool — Create table en_etutor_ratings
--
-- File:    database/migrations/233_create_en_etutor_ratings.sql
-- Phase:   4 · Step 4.x EdNet marketplace — eTutor payouts and tutor KYC (docs/etutor-payouts.md, docs/paystack-integration.md §8a)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- A parent's rating of an eTutoring class for a month (1–5 stars, once per place per month). The aggregate over five
-- months decides the educator's bonus (docs/etutor-payouts.md §6).

CREATE TABLE IF NOT EXISTS en_etutor_ratings (
  subscription_id CHAR(36) NOT NULL,
  period CHAR(7) NOT NULL,
  educator_user_id CHAR(36) NOT NULL,
  rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment VARCHAR(500) NULL,
  rated_by CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (subscription_id, period),
  KEY ix_etrate_educator (educator_user_id, period),
  CONSTRAINT fk_etrate_sub FOREIGN KEY (subscription_id) REFERENCES en_etutor_subscriptions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
