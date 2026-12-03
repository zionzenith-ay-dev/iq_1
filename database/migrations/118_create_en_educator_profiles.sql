-- IQSkool — Create table en_educator_profiles
--
-- File:    database/migrations/118_create_en_educator_profiles.sql
-- Phase:   2 · Step 2.4 EdNet v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- An educator's profile in the EdNet network (one per adult account, id = acc_users.id): headline, subjects, levels,
-- state, whether they offer mentoring, and who can see it (private, other educators, public). Verification is set by
-- IQSkool from credentials (never by the educator); the teaching council number is stored encrypted.

CREATE TABLE IF NOT EXISTS en_educator_profiles (
id CHAR(36) NOT NULL PRIMARY KEY,
  headline VARCHAR(160) NULL,
  bio VARCHAR(1000) NULL,
  subjects JSON NOT NULL,
  levels JSON NOT NULL,
  country CHAR(2) NOT NULL DEFAULT 'NG',
  state_region VARCHAR(60) NULL,
  years_teaching TINYINT UNSIGNED NULL,
  registration_no_enc VARBINARY(255) NULL,
  verification VARCHAR(20) NOT NULL DEFAULT 'none' CHECK (verification IN ('none','id_verified','credential_verified','background_checked')),
  visibility VARCHAR(8) NOT NULL DEFAULT 'network' CHECK (visibility IN ('private','network','public')),
  mentor_available TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_ep_mentor (mentor_available, visibility),
  CHECK (JSON_VALID(subjects) AND JSON_VALID(levels)),
  CONSTRAINT fk_ep_user FOREIGN KEY (id) REFERENCES acc_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
