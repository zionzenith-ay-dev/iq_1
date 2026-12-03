-- IQSkool — Create table cnt_content_packs
--
-- File:    database/migrations/065_create_cnt_content_packs.sql
-- Phase:   1 · Step 1.1 Curriculum, content and authoring studio (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Offline content packs (step 1.6): one signed JSON bundle per level and subject with the published lessons and
-- practice, built by scripts/build-content-packs.php. The app downloads a pack on Wi-Fi and checks its HMAC signature
-- before use; "current" marks the version the service worker should cache.

CREATE TABLE IF NOT EXISTS cnt_content_packs (
id CHAR(36) NOT NULL PRIMARY KEY,
  level_code VARCHAR(20) NOT NULL,
  subject_code VARCHAR(40) NOT NULL,
  version INT UNSIGNED NOT NULL,
  topics SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  bytes INT UNSIGNED NOT NULL,
  sha256 CHAR(64) NOT NULL,
  signature CHAR(64) NOT NULL,
  path VARCHAR(255) NOT NULL,
  is_current TINYINT(1) NOT NULL DEFAULT 1,
  built_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_cp (level_code, subject_code, version),
  KEY ix_cp_current (is_current, level_code, subject_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
