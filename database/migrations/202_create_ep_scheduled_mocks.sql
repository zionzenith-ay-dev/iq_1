-- IQSkool — Create table ep_scheduled_mocks
--
-- File:    database/migrations/202_create_ep_scheduled_mocks.sql
-- Phase:   2 · Step 2.1 ExamPrep and CBT simulator (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- A mock with a window: national (set by the exam manager, open to every learner preparing for the exam) or for one
-- class (set by its teacher). Sittings started in the window are linked to it, so results can be compared.

CREATE TABLE IF NOT EXISTS ep_scheduled_mocks (
  id CHAR(36) NOT NULL PRIMARY KEY,
  exam_code VARCHAR(30) NOT NULL,
  title VARCHAR(160) NOT NULL,
  scope VARCHAR(8) NOT NULL CHECK (scope IN ('national','class')),
  class_id CHAR(36) NULL,
  org_id CHAR(36) NULL,
  opens_at DATETIME(3) NOT NULL,
  closes_at DATETIME(3) NOT NULL,
  created_by CHAR(36) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'scheduled' CHECK (status IN ('scheduled','cancelled')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_sm_window (status, opens_at, closes_at),
  KEY ix_sm_class (class_id),
  CHECK (closes_at > opens_at),
  CHECK (scope = 'national' OR class_id IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE ep_cbt_sessions
  ADD COLUMN scheduled_id CHAR(36) NULL AFTER exam_code,
  ADD KEY ix_cbt_scheduled (scheduled_id);
