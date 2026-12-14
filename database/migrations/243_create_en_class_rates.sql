-- IQSkool — Create table en_class_rates
--
-- File:    database/migrations/243_create_en_class_rates.sql
-- Phase:   0 · Step 0.6 Public website (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-14. Never edit after it has been applied; add a new migration instead.
--
-- Hourly rates for the special classes on /get-a-tutor: one row per subject (english, yoruba, mathematics, sciences,
-- commercial), student category (the StudyMate levels: elementary, junior, senior, alevel) and mode (online, or home
-- visits). Amounts are in minor units (kobo). Seeded by database/seeds/reference/class_rates.sql with proposed rates
-- for the owner to confirm. Table design: docs/DATABASE.md §5.11.

CREATE TABLE IF NOT EXISTS en_class_rates (
  subject_code VARCHAR(20) NOT NULL,
  category VARCHAR(12) NOT NULL CHECK (category IN ('elementary','junior','senior','alevel')),
  mode VARCHAR(8) NOT NULL CHECK (mode IN ('online','home')),
  hourly_rate_minor INT UNSIGNED NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'NGN',
  active BOOLEAN NOT NULL DEFAULT TRUE,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (subject_code, category, mode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
