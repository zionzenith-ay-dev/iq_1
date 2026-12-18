-- IQSkool — Create table cur_exam_specs
--
-- File:    database/migrations/056_create_cur_exam_specs.sql
-- Phase:   1 · Step 1.1 Curriculum, content and authoring studio (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- What an exam covers, per subject: the syllabus topics and their weight in the paper, question types, time and mark
-- scheme notes. Mock blueprints (ep_mock_blueprints) and readiness predictions read the weights.

CREATE TABLE IF NOT EXISTS cur_exam_specs (
id CHAR(36) NOT NULL PRIMARY KEY,
  exam_code VARCHAR(30) NOT NULL,
  subject_code VARCHAR(40) NOT NULL,
  level_code VARCHAR(20) NOT NULL,
  paper VARCHAR(40) NOT NULL DEFAULT 'objective',
  minutes SMALLINT NOT NULL DEFAULT 60,
  questions SMALLINT NOT NULL DEFAULT 50,
  topic_weights JSON NOT NULL,
  notes VARCHAR(500) NULL,
  syllabus_year SMALLINT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_es (exam_code, subject_code, paper),
  CHECK (JSON_VALID(topic_weights))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
