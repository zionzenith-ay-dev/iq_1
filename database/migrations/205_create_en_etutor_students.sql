-- IQSkool — Create table en_etutor_students
--
-- File:    database/migrations/205_create_en_etutor_students.sql
-- Phase:   2 · Step 2.4 EdNet v1 — eTutor (docs/a0_dev.md, docs/CLIENT_REQUIREMENTS.md FR-EN-15–17)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- Learners who joined an educator through an eTutor link. The educator sees their progress (like a class) until the
-- family or the educator removes the link (status = removed).

CREATE TABLE IF NOT EXISTS en_etutor_students (
  educator_user_id CHAR(36) NOT NULL,
  learner_id CHAR(36) NOT NULL,
  link_id CHAR(36) NULL,
  joined_by_user_id CHAR(36) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'active' CHECK (status IN ('active','removed')),
  joined_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (educator_user_id, learner_id),
  KEY ix_ets_learner (learner_id),
  CONSTRAINT fk_ets_learner FOREIGN KEY (learner_id) REFERENCES prf_learner_profiles (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
