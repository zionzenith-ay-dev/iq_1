-- IQSkool — 184: monthly royalties for tutor-created StudyMate subjects (usage share of plan revenue)
--
-- File:    database/migrations/184_create_en_royalty_lines.sql
-- Phase:   4 · Step 4.x Tutor marketplace (brought forward)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
-- Spec:    docs/billing.md · docs/ARCHITECTURE.md §8.6

CREATE TABLE IF NOT EXISTS en_royalty_lines (
  id CHAR(36) PRIMARY KEY,
  period CHAR(7) NOT NULL,
  subject_id CHAR(36) NOT NULL,
  tutor_user_id CHAR(36) NOT NULL,
  learners INT NOT NULL,
  learner_minutes INT NOT NULL,
  revenue_base_minor BIGINT NOT NULL,
  share_bps INT NOT NULL,
  amount_minor BIGINT NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_royalty (period, subject_id),
  KEY ix_royalty_tutor (tutor_user_id, period)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
