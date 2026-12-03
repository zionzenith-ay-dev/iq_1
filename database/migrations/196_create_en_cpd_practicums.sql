-- IQSkool — Create table en_cpd_practicums
--
-- File:    database/migrations/196_create_en_cpd_practicums.sql
-- Phase:   2 · Step 2.4 EdNet v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- The practicum of a CPD course module: what the educator did when they tried the module's activity in their own
-- class and what they noticed. One per educator, course and module; kept as evidence for appraisal and credentials.

CREATE TABLE IF NOT EXISTS en_cpd_practicums (
  educator_id CHAR(36) NOT NULL,
  course_id CHAR(36) NOT NULL,
  module_index SMALLINT NOT NULL,
  response TEXT NOT NULL,
  submitted_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (educator_id, course_id, module_index),
  CONSTRAINT fk_prac_course FOREIGN KEY (course_id) REFERENCES en_cpd_courses (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
