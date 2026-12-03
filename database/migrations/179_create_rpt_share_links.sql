-- IQSkool — 179: rpt_share_links — read-only links a guardian (or an adult learner) creates to share a report
--
-- File:    database/migrations/179_create_rpt_share_links.sql
-- Phase:   1 · Step 1.5 Parent dashboard and reports (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
-- Only the SHA-256 of the link token is stored. Links expire (max 90 days), can be revoked, and show first name only.
-- Spec:    docs/safeguarding-and-child-safety.md · docs/ARCHITECTURE.md §8 (reports)

CREATE TABLE IF NOT EXISTS rpt_share_links (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  report_type VARCHAR(12) NOT NULL CHECK (report_type IN ('study','mindgames','olympiad')),
  period_days SMALLINT NOT NULL DEFAULT 30,
  token_hash BINARY(32) NOT NULL,
  created_by CHAR(36) NOT NULL,
  audience_note VARCHAR(120) NULL,
  expires_at DATETIME(3) NOT NULL,
  revoked_at DATETIME(3) NULL,
  view_count INT NOT NULL DEFAULT 0,
  last_viewed_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_share_token (token_hash),
  KEY ix_share_learner (learner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
