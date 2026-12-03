-- IQSkool — Create table en_etutor_referrals
--
-- File:    database/migrations/204_create_en_etutor_referrals.sql
-- Phase:   2 · Step 2.4 EdNet v1 — eTutor (docs/a0_dev.md, docs/CLIENT_REQUIREMENTS.md FR-EN-15–17)
--
-- STATUS:  Written 2026-12-02. Never edit after it has been applied; add a new migration instead.
--
-- Which educator's link brought an account to IQSkool: one row per account, the first link wins. Plans the account pays
-- for within the referral window earn the educator a referral share (config payments.etutor_referral_bps).

CREATE TABLE IF NOT EXISTS en_etutor_referrals (
  user_id CHAR(36) NOT NULL,
  link_id CHAR(36) NOT NULL,
  educator_user_id CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (user_id),
  KEY ix_etr_educator (educator_user_id),
  CONSTRAINT fk_etr_link FOREIGN KEY (link_id) REFERENCES en_etutor_links (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
