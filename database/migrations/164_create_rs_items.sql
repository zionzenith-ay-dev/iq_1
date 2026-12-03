-- IQSkool — Create table rs_items
--
-- File:    database/migrations/164_create_rs_items.sql
-- Phase:   2 · Step 2.7 Resource Hub (eBooks, software, ed-tools; own and affiliate) (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for rs_items).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS rs_items (
  id CHAR(36) PRIMARY KEY,
  slug VARCHAR(100) NOT NULL,
  category_code VARCHAR(30) NOT NULL,
  ownership VARCHAR(10) NOT NULL CHECK (ownership IN ('own','affiliate')),
  title VARCHAR(200) NOT NULL,
  summary VARCHAR(600) NOT NULL DEFAULT '',
  creator VARCHAR(160) NULL,
  levels JSON NOT NULL DEFAULT ('[]'),
  subjects JSON NOT NULL DEFAULT ('[]'),
  min_age TINYINT NOT NULL DEFAULT 5,
  max_age TINYINT NOT NULL DEFAULT 18,
  audience VARCHAR(10) NOT NULL DEFAULT 'learner' CHECK (audience IN ('learner','parent','teacher','school')),
  format VARCHAR(12) NOT NULL CHECK (format IN ('epub','pdf','web_app','download','licence_key','physical')),
  cover_ref VARCHAR(255) NULL,
  file_ref VARCHAR(255) NULL,
  included_in_tier VARCHAR(8) NULL CHECK (included_in_tier IN ('free','pro','elite','genius')),
  price_minor BIGINT NULL,
  currency CHAR(3) NULL,
  affiliate_partner_id CHAR(36) NULL,
  affiliate_url VARCHAR(500) NULL,
  licence VARCHAR(60) NOT NULL DEFAULT 'iqskool',
  safety_reviewed_by CHAR(36) NULL,
  safety_reviewed_at DATETIME(3) NULL,
  privacy_reviewed_at DATETIME(3) NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','in_review','published','coming_soon','retired')),
  sort_order SMALLINT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_item_slug (slug),
  KEY ix_item_browse (status, category_code, ownership),
  FULLTEXT KEY ft_item (title, summary),
  CONSTRAINT fk_item_cat FOREIGN KEY (category_code) REFERENCES rs_categories(code),
  CONSTRAINT ck_item_affiliate CHECK (ownership = 'own' OR affiliate_url IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
