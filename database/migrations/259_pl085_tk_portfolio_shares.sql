-- IQSkool — Read-only TechKids portfolio links
--
-- File:    database/migrations/259_pl085_tk_portfolio_shares.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md) · PL-085
--
-- STATUS:  Written 2026-12-18. Never edit after it has been applied; add a new migration instead.
--
-- A guardian (or a learner who is an adult) can share a read-only link to the learner's TechKids portfolio (/portfolio?t=…):
-- project stories and the skills shown, first name only, noindex. Same rules as report links (rpt_share_links): only the
-- SHA-256 of the token is stored, links expire (7, 30 or 90 days), can be turned off, and one link is live at a time.
-- Spec: docs/safeguarding-and-child-safety.md · includes/techkids_functions.php tk_portfolio_share_*()

CREATE TABLE IF NOT EXISTS tk_portfolio_shares (
  id CHAR(36) NOT NULL PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  token_hash BINARY(32) NOT NULL,
  created_by CHAR(36) NOT NULL,
  expires_at DATETIME(3) NOT NULL,
  revoked_at DATETIME(3) NULL,
  view_count INT NOT NULL DEFAULT 0,
  last_viewed_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_tkps_token (token_hash),
  KEY ix_tkps_learner (learner_id, revoked_at),
  CONSTRAINT fk_tkps_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
