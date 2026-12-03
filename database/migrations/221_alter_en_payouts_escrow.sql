-- IQSkool — Alter en_payouts: escrow releases and transfers
--
-- File:    database/migrations/221_alter_en_payouts_escrow.sql
-- Phase:   4 · Step 4.x EdNet marketplace — escrow and mentoring (docs/billing.md §9e–9f, docs/paystack-integration.md)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- Payouts released from escrow (source "escrow", one per released class) and mentoring. "sending" marks a payout handed to
-- the payout provider (Paystack Transfers, Kuda or a bank file) and not yet confirmed; "failed" one the provider rejected.

ALTER TABLE en_payouts
  MODIFY source_type VARCHAR(10) NOT NULL,
  MODIFY status VARCHAR(10) NOT NULL DEFAULT 'pending',
  ADD COLUMN transfer_ref VARCHAR(60) NULL AFTER provider_ref,
  ADD COLUMN approved_by CHAR(36) NULL AFTER transfer_ref,
  ADD COLUMN failure VARCHAR(255) NULL AFTER approved_by,
  ADD KEY ix_payout_transfer (transfer_ref);
ALTER TABLE en_payouts DROP CONSTRAINT chk_en_payouts_status;
ALTER TABLE en_payouts ADD CONSTRAINT chk_en_payouts_status CHECK (status IN ('pending','approved','sending','paid','held','failed'));
ALTER TABLE en_payouts DROP CONSTRAINT chk_en_payouts_source_type;
ALTER TABLE en_payouts ADD CONSTRAINT chk_en_payouts_source_type CHECK (source_type IN ('booking','royalty','adjustment','etutoring','referral','escrow'));
