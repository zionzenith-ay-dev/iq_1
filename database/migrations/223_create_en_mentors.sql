-- IQSkool — Create table en_mentors
--
-- File:    database/migrations/223_create_en_mentors.sql
-- Phase:   4 · Step 4.x EdNet marketplace — escrow and mentoring (docs/billing.md §9e–9f, docs/paystack-integration.md)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- Mentoring is a premium, per-hour service for special students (special educational needs, gifted and talented,
-- intensive exam coaching, career and study mentoring). Only top-tier EdNet tutors (platinum or gold) can apply, and an
-- admin must approve them; approval lapses if the tutor drops out of the top tiers.

CREATE TABLE IF NOT EXISTS en_mentors (
  user_id CHAR(36) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','approved','rejected','suspended')),
  specialisms JSON NOT NULL DEFAULT ('[]'),
  statement VARCHAR(1500) NOT NULL,
  tier_at_review VARCHAR(10) NULL,
  reviewed_by CHAR(36) NULL,
  reviewed_at DATETIME(3) NULL,
  review_note VARCHAR(500) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (user_id),
  KEY ix_mentor_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
