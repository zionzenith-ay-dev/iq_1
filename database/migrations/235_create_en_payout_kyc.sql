-- IQSkool — Create table en_payout_kyc
--
-- File:    database/migrations/235_create_en_payout_kyc.sql
-- Phase:   4 · Step 4.x EdNet marketplace — eTutor payouts and tutor KYC (docs/etutor-payouts.md, docs/paystack-integration.md §8a)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- Know-your-customer check before an educator can be paid: legal name, date of birth, a government ID (NIN, BVN,
-- international passport, driver's licence or voter's card) and a photo or scan of it. The ID number is stored only
-- encrypted (last 4 shown); the document is an encrypted file under storage/private/kyc, opened only by finance staff
-- (audited). Finance verifies or rejects; payouts are sent only to a verified educator whose bank account name matches.

CREATE TABLE IF NOT EXISTS en_payout_kyc (
  user_id CHAR(36) NOT NULL,
  legal_name VARCHAR(120) NOT NULL,
  date_of_birth DATE NOT NULL,
  id_type VARCHAR(10) NOT NULL CHECK (id_type IN ('nin','bvn','passport','drivers','voters')),
  id_number_enc VARBINARY(128) NOT NULL,
  id_last4 CHAR(4) NOT NULL,
  document_file VARCHAR(80) NOT NULL,
  document_mime VARCHAR(40) NOT NULL,
  address VARCHAR(200) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','verified','rejected')),
  submitted_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  reviewed_by CHAR(36) NULL,
  reviewed_at DATETIME(3) NULL,
  review_note VARCHAR(255) NULL,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (user_id),
  KEY ix_kyc_status (status, submitted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
