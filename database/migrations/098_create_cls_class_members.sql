-- IQSkool — Create table cls_class_members
--
-- File:    database/migrations/098_create_cls_class_members.sql
-- Phase:   1 · Step 1.7 Classroom basics for pilot schools (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Teachers and learners in a class. School-provisioned learners have guardian_approved = 0 until a guardian links them.
--
-- Table design: docs/DATABASE.md (search for cls_class_members).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS cls_class_members (
  class_id CHAR(36) NOT NULL,
  member_type VARCHAR(8) NOT NULL CHECK (member_type IN ('teacher','learner')),
  member_id CHAR(36) NOT NULL,
  guardian_approved BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (class_id, member_type, member_id),
  KEY ix_cm_member (member_id),
  CONSTRAINT fk_cm_class FOREIGN KEY (class_id) REFERENCES cls_classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
