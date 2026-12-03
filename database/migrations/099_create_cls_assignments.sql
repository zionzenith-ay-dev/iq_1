-- IQSkool — Create table cls_assignments
--
-- File:    database/migrations/099_create_cls_assignments.sql
-- Phase:   1 · Step 1.7 Classroom basics for pilot schools (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Work a teacher sets for a class. module + ref: a StudyMate topic ("<level>/<subject>/<topic>") or a TechKids module
-- ("<course slug>#<module index>"); content lives in content/ files, so ref is text, not a UUID (item bank: step 1.1).
-- Table design: docs/DATABASE.md §5.12.

CREATE TABLE IF NOT EXISTS cls_assignments (
  id CHAR(36) NOT NULL PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  class_id CHAR(36) NOT NULL,
  module VARCHAR(10) NOT NULL CHECK (module IN ('studymate','techkids','examprep','olympiad','mindgames','ednet')),
  ref VARCHAR(140) NOT NULL,
  title VARCHAR(160) NOT NULL,
  note VARCHAR(500) NULL,
  opens_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  due_at DATETIME(3) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'open' CHECK (status IN ('open','closed')),
  created_by CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_as_class (class_id, status, due_at),
  CONSTRAINT fk_as_class FOREIGN KEY (class_id) REFERENCES cls_classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
