-- IQSkool — Create table ep_mock_blueprints
--
-- File:    database/migrations/102_create_ep_mock_blueprints.sql
-- Phase:   2 · Step 2.1 ExamPrep and CBT simulator (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- How a mock for an exam is built: which subjects, how many questions each and the time allowed. The exam manager
-- edits it; without one, a mock uses the default (10 questions per prepared subject, one minute each). One active
-- blueprint per exam. Functions: includes/examprep_functions.php ep_blueprint().

CREATE TABLE IF NOT EXISTS ep_mock_blueprints (
id CHAR(36) NOT NULL PRIMARY KEY,
  exam_code VARCHAR(30) NOT NULL,
  title VARCHAR(160) NOT NULL,
  sections JSON NOT NULL,
  minutes SMALLINT NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  updated_by CHAR(36) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_bp_exam (exam_code),
  CHECK (JSON_VALID(sections)),
  CHECK (minutes BETWEEN 5 AND 300)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
