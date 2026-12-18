-- IQSkool — 183: StudyMate subjects created by top-appraised tutors (reviewed before publishing)
--
-- File:    database/migrations/183_create_en_tutor_subjects.sql
-- Phase:   4 · Step 4.x Tutor marketplace (brought forward)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
-- Spec:    docs/billing.md · docs/ARCHITECTURE.md §8.6

CREATE TABLE IF NOT EXISTS en_tutor_subjects (
  id CHAR(36) PRIMARY KEY,
  tutor_user_id CHAR(36) NOT NULL,
  code VARCHAR(80) NOT NULL,
  title VARCHAR(160) NOT NULL,
  level_code VARCHAR(20) NOT NULL,
  exam_code VARCHAR(30) NULL,
  summary VARCHAR(500) NOT NULL,
  units JSON NOT NULL DEFAULT ('[]'),
  status VARCHAR(10) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','review','published','rejected','retired')),
  review_note VARCHAR(500) NULL,
  reviewed_by CHAR(36) NULL,
  published_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_tutor_subject_code (code),
  KEY ix_tutor_subject_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
