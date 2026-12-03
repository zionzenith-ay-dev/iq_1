-- IQSkool — Create table rs_licence_keys
--
-- File:    database/migrations/169_create_rs_licence_keys.sql
-- Phase:   2 · Step 2.7 Resource Hub (eBooks, software, ed-tools; own and affiliate) (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for rs_licence_keys).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS rs_licence_keys (
  id CHAR(36) PRIMARY KEY,
  item_id CHAR(36) NOT NULL,
  key_enc VARBINARY(512) NOT NULL,
  library_item_id CHAR(36) NULL,
  assigned_at DATETIME(3) NULL,
  expires_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_key_item (item_id, library_item_id),
  CONSTRAINT fk_key_item FOREIGN KEY (item_id) REFERENCES rs_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
