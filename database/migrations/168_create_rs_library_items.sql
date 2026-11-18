-- IQSkool — Create table rs_library_items
--
-- File:    database/migrations/168_create_rs_library_items.sql
-- Phase:   2 · Step 2.7 Resource Hub (eBooks, software, ed-tools; own and affiliate) (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for rs_library_items).
-- Rules: InnoDB, utf8mb4, UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS rs_library_items (
  id UUID PRIMARY KEY,
  org_id UUID NOT NULL,
  learner_id UUID NULL,
  user_id UUID NULL,
  item_id UUID NOT NULL,
  source VARCHAR(16) NOT NULL CHECK (source IN ('plan','purchase','school','free','guardian_approved')),
  granted_by UUID NULL,
  granted_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  expires_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_lib_learner (learner_id),
  KEY ix_lib_user (user_id),
  KEY ix_lib_org (org_id),
  CONSTRAINT fk_lib_item FOREIGN KEY (item_id) REFERENCES rs_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
