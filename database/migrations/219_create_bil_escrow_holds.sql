-- IQSkool — Create table bil_escrow_holds
--
-- File:    database/migrations/219_create_bil_escrow_holds.sql
-- Phase:   4 · Step 4.x EdNet marketplace — escrow and mentoring (docs/billing.md §9e–9f, docs/paystack-integration.md)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- Tutoring money held for the family until the classes are delivered. One hold per paid live-tutoring booking, eTutoring
-- place or mentoring subscription. units_total is what was promised (sessions, lessons, or minutes for mentoring); each
-- delivered unit releases its share to the educator after the dispute window, and what is not delivered goes back to the
-- family when the hold closes. The money itself sits in the IQSkool Paystack balance (ledger account escrow:held).

CREATE TABLE IF NOT EXISTS bil_escrow_holds (
  id CHAR(36) NOT NULL,
  source_type VARCHAR(10) NOT NULL CHECK (source_type IN ('booking','etutoring','mentoring')),
  source_id CHAR(36) NOT NULL,
  invoice_id CHAR(36) NOT NULL,
  tutor_user_id CHAR(36) NOT NULL,
  payer_user_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  org_id CHAR(36) NULL,
  currency CHAR(3) NOT NULL DEFAULT 'NGN',
  total_minor BIGINT NOT NULL CHECK (total_minor >= 0),
  fee_bps INT NOT NULL,
  unit VARCHAR(8) NOT NULL CHECK (unit IN ('session','lesson','minute')),
  units_total INT NOT NULL CHECK (units_total > 0),
  units_released INT NOT NULL DEFAULT 0,
  units_refunded INT NOT NULL DEFAULT 0,
  released_minor BIGINT NOT NULL DEFAULT 0,
  fee_minor BIGINT NOT NULL DEFAULT 0,
  refunded_minor BIGINT NOT NULL DEFAULT 0,
  status VARCHAR(8) NOT NULL DEFAULT 'holding' CHECK (status IN ('holding','frozen','closed')),
  closes_on DATE NOT NULL,
  closed_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  UNIQUE KEY uq_escrow_source (source_type, source_id),
  KEY ix_escrow_tutor (tutor_user_id, status),
  KEY ix_escrow_payer (payer_user_id),
  KEY ix_escrow_close (status, closes_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
