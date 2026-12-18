-- IQSkool — Create table cnt_items
--
-- File:    database/migrations/059_create_cnt_items.sql
-- Phase:   1 · Step 1.1 Curriculum, content and authoring studio (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Practice questions written in the authoring studio, tied to a StudyMate topic (and optionally a skill).
-- Published items are added to the topic's practice set after its reviewed JSON questions. Two-person review as for
-- lessons. Deviation from DATABASE.md §5.5: multiple-choice only for now; keyed by topic codes; source and licence
-- kept as in the spec.

CREATE TABLE IF NOT EXISTS cnt_items (
  id CHAR(36) NOT NULL PRIMARY KEY,
  type VARCHAR(14) NOT NULL DEFAULT 'mcq' CHECK (type IN ('mcq')),
  level_code VARCHAR(20) NOT NULL,
  subject_code VARCHAR(40) NOT NULL,
  topic_code VARCHAR(60) NOT NULL,
  skill_id CHAR(36) NULL,
  source VARCHAR(80) NOT NULL DEFAULT 'original',
  licence VARCHAR(40) NOT NULL DEFAULT 'iqskool',
  status VARCHAR(10) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','review','published','retired')),
  current_version INT NOT NULL DEFAULT 1,
  published_version INT NULL,
  author_id CHAR(36) NOT NULL,
  reviewer_id CHAR(36) NULL,
  review_note VARCHAR(500) NULL,
  published_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_item_topic (level_code, subject_code, topic_code, status),
  KEY ix_item_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
