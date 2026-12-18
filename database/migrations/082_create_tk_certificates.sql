-- IQSkool — Create table tk_certificates
--
-- File:    database/migrations/082_create_tk_certificates.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Certificates for completed TechKids courses: a public code (TK-…) anyone can verify at /verify-certificate, the
-- learner's display name at the time, and the HMAC signature that proves IQSkool issued it.

CREATE TABLE IF NOT EXISTS tk_certificates (
id CHAR(36) NOT NULL PRIMARY KEY,
  code VARCHAR(24) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  course_id CHAR(36) NOT NULL,
  display_name VARCHAR(80) NOT NULL,
  issued_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  signature CHAR(64) NOT NULL,
  revoked_at DATETIME(3) NULL,
  UNIQUE KEY uq_tcert_code (code),
  UNIQUE KEY uq_tcert_once (learner_id, course_id),
  CONSTRAINT fk_tcert_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles (id) ON DELETE CASCADE,
  CONSTRAINT fk_tcert_course FOREIGN KEY (course_id) REFERENCES tk_courses (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
