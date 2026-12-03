-- IQSkool — Create table cnt_lessons
--
-- File:    database/migrations/057_create_cnt_lessons.sql
-- Phase:   1 · Step 1.1 Curriculum, content and authoring studio (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Lessons written in the authoring studio: one per StudyMate topic. Draft → in review → published by a second
-- author (two-person rule); the published version is merged into the topic (it replaces the reviewed JSON lesson,
-- or makes an outline topic live together with published practice items). Deviation from DATABASE.md §5.5: keyed by
-- level, subject and topic codes; published_version kept separately so a new draft doesn't change what learners see.

CREATE TABLE IF NOT EXISTS cnt_lessons (
  id CHAR(36) NOT NULL PRIMARY KEY,
  kind VARCHAR(12) NOT NULL DEFAULT 'studymate' CHECK (kind IN ('studymate')),
  level_code VARCHAR(20) NOT NULL,
  subject_code VARCHAR(40) NOT NULL,
  topic_code VARCHAR(60) NOT NULL,
  title VARCHAR(200) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','review','published','retired')),
  current_version INT NOT NULL DEFAULT 1,
  published_version INT NULL,
  author_id CHAR(36) NOT NULL,
  reviewer_id CHAR(36) NULL,
  review_note VARCHAR(500) NULL,
  published_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_lesson_topic (kind, level_code, subject_code, topic_code),
  KEY ix_lesson_status (status),
  FULLTEXT KEY ft_lesson_title (title)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
