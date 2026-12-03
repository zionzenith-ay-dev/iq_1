-- IQSkool — Create table en_job_posts
--
-- File:    database/migrations/158_create_en_job_posts.sql
-- Phase:   3 · Step 3.4 EdNet v2 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Teaching jobs posted by verified schools: title, description, location, the credentials asked for and a closing
-- date. Applications are in en_applications.

CREATE TABLE IF NOT EXISTS en_job_posts (
id CHAR(36) NOT NULL PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  posted_by CHAR(36) NOT NULL,
  title VARCHAR(160) NOT NULL,
  description TEXT NOT NULL,
  location VARCHAR(120) NULL,
  subjects JSON NOT NULL,
  required_credentials JSON NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'open' CHECK (status IN ('open','closed')),
  closes_on DATE NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_job_open (status, closes_on),
  CHECK (JSON_VALID(subjects) AND JSON_VALID(required_credentials)),
  CONSTRAINT fk_job_org FOREIGN KEY (org_id) REFERENCES org_organizations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
