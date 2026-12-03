-- IQSkool — Create table cnt_media_assets
--
-- File:    database/migrations/064_create_cnt_media_assets.sql
-- Phase:   1 · Step 1.1 Curriculum, content and authoring studio (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Images, audio and video used in lessons and questions. Files live in object storage (config/storage.php, bucket
-- "media"); this row holds the key, type, size, the alt text every image needs, the licence and who uploaded it.
-- Assets are reviewed like content: only "approved" assets can appear on a published lesson.

CREATE TABLE IF NOT EXISTS cnt_media_assets (
id CHAR(36) NOT NULL PRIMARY KEY,
  storage_key VARCHAR(255) NOT NULL,
  kind VARCHAR(8) NOT NULL CHECK (kind IN ('image','audio','video','file')),
  mime VARCHAR(80) NOT NULL,
  bytes INT UNSIGNED NOT NULL,
  width SMALLINT UNSIGNED NULL,
  height SMALLINT UNSIGNED NULL,
  duration_s SMALLINT UNSIGNED NULL,
  alt_text VARCHAR(300) NULL,
  captions_key VARCHAR(255) NULL,
  licence VARCHAR(60) NOT NULL DEFAULT 'iqskool-owned',
  sha256 BINARY(32) NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'review' CHECK (status IN ('review','approved','rejected')),
  uploaded_by CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_ma_key (storage_key),
  KEY ix_ma_sha (sha256),
  KEY ix_ma_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
