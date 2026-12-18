-- IQSkool — Create table mkt_newsletter_subscribers
--
-- File:    database/migrations/195_create_mkt_newsletter_subscribers.sql
-- Phase:   0 · Step 0.6 Public website (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Newsletter for adults (parents, educators, partners), with double opt-in: a sign-up is "pending" until the person
-- confirms from the emailed link, and every email carries an unsubscribe link. Only a hash of the link token is kept.
-- Unconfirmed sign-ups are deleted after 30 days and unsubscribed addresses are anonymised (scripts/retention-cleanup.php).
-- Children never sign up: the form asks the person to confirm they are 18 or over (SG-09, docs/privacy-engineering.md).

CREATE TABLE IF NOT EXISTS mkt_newsletter_subscribers (
  id CHAR(36) NOT NULL PRIMARY KEY,
  email VARCHAR(254) NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','confirmed','unsubscribed')),
  token_hash BINARY(32) NOT NULL,
  source VARCHAR(32) NOT NULL DEFAULT 'footer',
  consent_text VARCHAR(255) NOT NULL,
  ip_hash BINARY(32) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  confirmed_at DATETIME(3) NULL,
  unsubscribed_at DATETIME(3) NULL,
  UNIQUE KEY ux_nl_email (email),
  UNIQUE KEY ux_nl_token (token_hash),
  KEY ix_nl_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
