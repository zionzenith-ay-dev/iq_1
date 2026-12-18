-- IQSkool — Create table en_etutor_subscriptions
--
-- File:    database/migrations/207_create_en_etutor_subscriptions.sql
-- Phase:   2 · Step 2.4 EdNet v1 — eTutor (docs/a0_dev.md, docs/CLIENT_REQUIREMENTS.md FR-EN-15–17)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- A learner's prepaid place in a direct eTutoring class for 1, 3 or 6 months. Created waiting for payment; paying the
-- invoice line (item_type etutoring) makes it active. Each month of the term the educator owes the class its
-- lessons_per_month; monthly payouts are paid for the lessons actually delivered (etutor_run_payouts()).

CREATE TABLE IF NOT EXISTS en_etutor_subscriptions (
  id CHAR(36) NOT NULL,
  offer_id CHAR(36) NOT NULL,
  educator_user_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  payer_user_id CHAR(36) NOT NULL,
  org_id CHAR(36) NULL,
  months TINYINT NOT NULL,
  lessons_per_month TINYINT NOT NULL,
  monthly_price_minor BIGINT NOT NULL,
  total_minor BIGINT NOT NULL,
  platform_fee_bps INT NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'pending_payment' CHECK (status IN ('pending_payment','active','ended','cancelled')),
  invoice_id CHAR(36) NULL,
  starts_on DATE NULL,
  ends_on DATE NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  KEY ix_etsub_offer (offer_id, status),
  KEY ix_etsub_learner (learner_id, status),
  KEY ix_etsub_payer (payer_user_id),
  CONSTRAINT fk_etsub_offer FOREIGN KEY (offer_id) REFERENCES en_etutor_offers (id),
  CONSTRAINT fk_etsub_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
