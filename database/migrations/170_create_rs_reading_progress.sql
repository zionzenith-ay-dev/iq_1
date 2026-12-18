-- IQSkool — Create table rs_reading_progress
--
-- File:    database/migrations/170_create_rs_reading_progress.sql
-- Phase:   2 · Step 2.7 Resource Hub (eBooks, software, ed-tools; own and affiliate) (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for rs_reading_progress).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS rs_reading_progress (
  learner_id CHAR(36) NOT NULL,
  item_id CHAR(36) NOT NULL,
  org_id CHAR(36) NOT NULL,
  position VARCHAR(120) NOT NULL DEFAULT '',
  percent TINYINT NOT NULL DEFAULT 0,
  minutes_read INT NOT NULL DEFAULT 0,
  last_read_at DATETIME(3) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (learner_id, item_id),
  CONSTRAINT fk_rp_item FOREIGN KEY (item_id) REFERENCES rs_items(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
