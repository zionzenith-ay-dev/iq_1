-- IQSkool — Create table en_etutor_links
--
-- File:    database/migrations/203_create_en_etutor_links.sql
-- Phase:   2 · Step 2.4 EdNet v1 — eTutor (docs/a0_dev.md, docs/CLIENT_REQUIREMENTS.md FR-EN-15–17)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- An educator's registration links (eTutor). Sharing /etutor/join?code=… lets families and students sign up, join the
-- educator's students and start a plan (plan_code) or a direct eTutoring class (offer_id). max_uses / expires_at limit
-- a link; active = 0 switches it off.

CREATE TABLE IF NOT EXISTS en_etutor_links (
  id CHAR(36) NOT NULL,
  educator_user_id CHAR(36) NOT NULL,
  code CHAR(10) NOT NULL,
  label VARCHAR(80) NOT NULL,
  plan_code VARCHAR(40) NULL,
  offer_id CHAR(36) NULL,
  max_uses INT NULL,
  uses INT NOT NULL DEFAULT 0,
  expires_at DATETIME(3) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (id),
  UNIQUE KEY uq_etl_code (code),
  KEY ix_etl_educator (educator_user_id, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
