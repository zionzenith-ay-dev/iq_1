-- IQSkool — Create table tk_exercises
--
-- File:    database/migrations/075_create_tk_exercises.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Coding exercises inside a module: the starter code, the runtime (blocks, html, python), checks the code runner applies
-- (as JSON test cases) and the points.

CREATE TABLE IF NOT EXISTS tk_exercises (
id CHAR(36) NOT NULL PRIMARY KEY,
  module_id CHAR(36) NOT NULL,
  position SMALLINT NOT NULL,
  title VARCHAR(160) NOT NULL,
  runtime VARCHAR(10) NOT NULL CHECK (runtime IN ('blocks','html','python','scratch')),
  prompt TEXT NOT NULL,
  starter_code TEXT NULL,
  checks JSON NOT NULL,
  points SMALLINT NOT NULL DEFAULT 10,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_tex (module_id, position),
  CHECK (JSON_VALID(checks)),
  CONSTRAINT fk_tex_module FOREIGN KEY (module_id) REFERENCES tk_course_modules (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
