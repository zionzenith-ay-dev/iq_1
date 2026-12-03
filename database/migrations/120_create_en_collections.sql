-- IQSkool — Create table en_collections
--
-- File:    database/migrations/120_create_en_collections.sql
-- Phase:   2 · Step 2.4 EdNet v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- A teacher's own collections of resources ("JSS 1 fractions", "Exam revision week"): a name and an ordered list of
-- en_resources ids. Private to the teacher unless shared with their school.

CREATE TABLE IF NOT EXISTS en_collections (
id CHAR(36) NOT NULL PRIMARY KEY,
  owner_id CHAR(36) NOT NULL,
  name VARCHAR(120) NOT NULL,
  items JSON NOT NULL,
  shared_with_org CHAR(36) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_col_owner (owner_id, updated_at),
  CHECK (JSON_VALID(items)),
  CONSTRAINT fk_col_owner FOREIGN KEY (owner_id) REFERENCES acc_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
