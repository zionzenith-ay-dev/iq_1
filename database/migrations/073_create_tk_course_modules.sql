-- IQSkool — Create table tk_course_modules
--
-- File:    database/migrations/073_create_tk_course_modules.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- TechKids modules as rows (the full module text stays in content/techkids/<slug>/course.json): order, title, minutes
-- and whether it is a free taster, so catalogue pages, certificates and school reports can join on modules.

CREATE TABLE IF NOT EXISTS tk_course_modules (
id CHAR(36) NOT NULL PRIMARY KEY,
  course_id CHAR(36) NOT NULL,
  position SMALLINT NOT NULL,
  title VARCHAR(160) NOT NULL,
  minutes SMALLINT NOT NULL DEFAULT 30,
  is_free TINYINT(1) NOT NULL DEFAULT 0,
  has_quiz TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_tcm (course_id, position),
  CONSTRAINT fk_tcm_course FOREIGN KEY (course_id) REFERENCES tk_courses (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
