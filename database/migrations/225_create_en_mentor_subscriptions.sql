-- IQSkool — Create table en_mentor_subscriptions
--
-- File:    database/migrations/225_create_en_mentor_subscriptions.sql
-- Phase:   4 · Step 4.x EdNet marketplace — escrow and mentoring (docs/billing.md §9e–9f, docs/paystack-integration.md)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- A family's mentoring subscription: hours per month × months at the offer's hourly rate, prepaid and held in escrow.
-- Each completed mentoring session releases its minutes to the mentor; unused hours go back to the family at the end.

CREATE TABLE IF NOT EXISTS en_mentor_subscriptions (
  id CHAR(36) NOT NULL,
  offer_id CHAR(36) NOT NULL,
  tutor_user_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  payer_user_id CHAR(36) NOT NULL,
  org_id CHAR(36) NULL,
  hours_per_month TINYINT NOT NULL CHECK (hours_per_month BETWEEN 1 AND 20),
  months TINYINT NOT NULL CHECK (months IN (1,3)),
  hourly_rate_minor BIGINT NOT NULL,
  total_minor BIGINT NOT NULL,
  platform_fee_bps INT NOT NULL,
  needs_note VARCHAR(800) NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'pending_payment' CHECK (status IN ('pending_payment','active','ended','cancelled')),
  invoice_id CHAR(36) NULL,
  starts_on DATE NULL,
  ends_on DATE NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  KEY ix_mentor_sub_tutor (tutor_user_id, status),
  KEY ix_mentor_sub_payer (payer_user_id),
  KEY ix_mentor_sub_learner (learner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
