-- IQSkool — Create table rs_categories
--
-- File:    database/migrations/163_create_rs_categories.sql
-- Phase:   2 · Step 2.7 Resource Hub (eBooks, software, ed-tools; own and affiliate) (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for rs_categories).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS rs_categories (
  code VARCHAR(30) PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  kind VARCHAR(12) NOT NULL CHECK (kind IN ('ebook','eworkbook','software','edtool','kit','other')),
  summary VARCHAR(255) NOT NULL DEFAULT '',
  sort_order SMALLINT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
