-- IQSkool — Create table bil_escrow_entries
--
-- File:    database/migrations/220_create_bil_escrow_entries.sql
-- Phase:   4 · Step 4.x EdNet marketplace — escrow and mentoring (docs/billing.md §9e–9f, docs/paystack-integration.md)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- Movements out of an escrow hold. "release": a delivered class (session, lesson month or mentoring session) — it waits
-- until release_after (the family's dispute window), then becomes a tutor payout. "refund": units not delivered, owed back
-- to the family (a refund request for finance to approve). A family can dispute a waiting release; finance resolves it.

CREATE TABLE IF NOT EXISTS bil_escrow_entries (
  id CHAR(36) NOT NULL,
  hold_id CHAR(36) NOT NULL,
  kind VARCHAR(8) NOT NULL CHECK (kind IN ('release','refund')),
  ref_type VARCHAR(16) NOT NULL,
  ref_id VARCHAR(40) NOT NULL,
  units INT NOT NULL CHECK (units > 0),
  gross_minor BIGINT NOT NULL,
  tutor_minor BIGINT NOT NULL DEFAULT 0,
  fee_minor BIGINT NOT NULL DEFAULT 0,
  status VARCHAR(10) NOT NULL DEFAULT 'waiting' CHECK (status IN ('waiting','disputed','released','refunded','cancelled')),
  release_after DATETIME(3) NOT NULL,
  dispute_reason VARCHAR(500) NULL,
  disputed_by CHAR(36) NULL,
  disputed_at DATETIME(3) NULL,
  resolved_by CHAR(36) NULL,
  resolution VARCHAR(500) NULL,
  payout_id CHAR(36) NULL,
  refund_id CHAR(36) NULL,
  done_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  UNIQUE KEY uq_escrow_entry (hold_id, kind, ref_type, ref_id),
  KEY ix_escrow_due (status, release_after),
  CONSTRAINT fk_escrow_entry_hold FOREIGN KEY (hold_id) REFERENCES bil_escrow_holds(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
