-- IQSkool — Create table en_payout_accounts
--
-- File:    database/migrations/222_create_en_payout_accounts.sql
-- Phase:   4 · Step 4.x EdNet marketplace — escrow and mentoring (docs/billing.md §9e–9f, docs/paystack-integration.md)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- Where an educator is paid: the bank, the account name the bank returned for the number (name enquiry), the last 4
-- digits for display and the Paystack transfer recipient code. The full account number is kept only encrypted
-- (libsodium secretbox, APP_KEY) because Kuda transfers and the manual bank file need it at send time.

CREATE TABLE IF NOT EXISTS en_payout_accounts (
  user_id CHAR(36) NOT NULL,
  provider VARCHAR(12) NOT NULL CHECK (provider IN ('paystack','kuda','manual')),
  bank_code VARCHAR(12) NOT NULL,
  bank_name VARCHAR(80) NOT NULL,
  account_name VARCHAR(120) NOT NULL,
  account_last4 CHAR(4) NOT NULL,
  account_number_enc VARBINARY(128) NOT NULL,
  recipient_code VARCHAR(60) NULL,
  currency CHAR(3) NOT NULL DEFAULT 'NGN',
  verified_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
