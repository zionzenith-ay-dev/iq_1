-- IQSkool — Create table cls_classes
--
-- File:    database/migrations/097_create_cls_classes.sql
-- Phase:   1 · Step 1.7 Classroom basics for pilot schools (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- A teaching class in a school or club. Learners sign in with the class's join code (org_join_codes.class_id),
-- their name and their picture password (step 0.7); assignments and progress follow in step 1.7.
--
-- Table design: docs/DATABASE.md (search for cls_classes).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS cls_classes (
  id CHAR(36) PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  name VARCHAR(80) NOT NULL,
  class_level VARCHAR(20) NULL,
  academic_year VARCHAR(9) NULL,
  created_by CHAR(36) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'active' CHECK (status IN ('active','archived')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_cls_org (org_id, status),
  CONSTRAINT fk_cls_org FOREIGN KEY (org_id) REFERENCES org_organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
