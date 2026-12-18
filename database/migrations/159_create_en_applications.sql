-- IQSkool — Create table en_applications
--
-- File:    database/migrations/159_create_en_applications.sql
-- Phase:   3 · Step 3.4 EdNet v2 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- An educator's application to a job: a cover note, which of their credentials they share, and the status the
-- school sets. One application per job per educator.

CREATE TABLE IF NOT EXISTS en_applications (
id CHAR(36) NOT NULL PRIMARY KEY,
  job_id CHAR(36) NOT NULL,
  educator_id CHAR(36) NOT NULL,
  cover_note TEXT NOT NULL,
  shared_credentials JSON NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'submitted' CHECK (status IN ('submitted','shortlisted','declined','withdrawn','hired')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_app (job_id, educator_id),
  CHECK (JSON_VALID(shared_credentials)),
  CONSTRAINT fk_app_job FOREIGN KEY (job_id) REFERENCES en_job_posts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
