-- IQSkool — Create table en_etutor_attendance
--
-- File:    database/migrations/209_create_en_etutor_attendance.sql
-- Phase:   2 · Step 2.4 EdNet v1 — eTutor (docs/a0_dev.md, docs/CLIENT_REQUIREMENTS.md FR-EN-15–17)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- Attendance in a live eTutoring lesson: present, late or absent, marked by the educator. joined_at is set when a
-- learner opens the room from IQSkool while the lesson is live.

CREATE TABLE IF NOT EXISTS en_etutor_attendance (
  lesson_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  status VARCHAR(8) NULL CHECK (status IN ('present','late','absent')),
  joined_at DATETIME(3) NULL,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (lesson_id, learner_id),
  CONSTRAINT fk_eta_lesson FOREIGN KEY (lesson_id) REFERENCES en_etutor_lessons (id) ON DELETE CASCADE,
  CONSTRAINT fk_eta_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
