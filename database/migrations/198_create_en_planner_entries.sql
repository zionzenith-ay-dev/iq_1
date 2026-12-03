-- IQSkool — Create table en_planner_entries
--
-- File:    database/migrations/198_create_en_planner_entries.sql
-- Phase:   2 · Step 2.4 EdNet v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- A teacher's planner: one lesson slot per date and period, optionally for a class and linked to a lesson plan, with
-- a short note. The week view and the timetable read this.

CREATE TABLE IF NOT EXISTS en_planner_entries (
  id CHAR(36) NOT NULL PRIMARY KEY,
  educator_id CHAR(36) NOT NULL,
  lesson_date DATE NOT NULL,
  period TINYINT UNSIGNED NOT NULL,
  class_id CHAR(36) NULL,
  subject VARCHAR(60) NOT NULL,
  lesson_plan_id CHAR(36) NULL,
  note VARCHAR(300) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_plan_slot (educator_id, lesson_date, period),
  CHECK (period BETWEEN 1 AND 12),
  CONSTRAINT fk_plan_user FOREIGN KEY (educator_id) REFERENCES acc_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
