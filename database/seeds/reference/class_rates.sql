-- IQSkool — Get a Tutor special classes: hourly rates (en_class_rates)
--
-- File:    database/seeds/reference/class_rates.sql
-- Step:    0.6 (docs/a0_dev.md) · Page: /get-a-tutor
--
-- PROPOSED rates — confirm with the owner before launch. Naira per hour, stored in kobo:
--   online base: Elementary 2,500 · Junior High 3,000 · Senior High 3,500 · A'Level 5,000
--   subject extra: English and Yoruba +0 · Mathematics +500 · Science subjects +1,000 · Commercial subjects +500
--   home visits: +1,500 an hour (tutor travel). Commercial subjects start at Junior High (Business Studies).
-- Idempotent (upsert on the primary key). Load with: php scripts/db-seed.php

INSERT INTO en_class_rates (subject_code, category, mode, hourly_rate_minor, currency, active) VALUES
  ('english', 'elementary', 'online', 250000, 'NGN', 1),
  ('english', 'elementary', 'home', 400000, 'NGN', 1),
  ('english', 'junior', 'online', 300000, 'NGN', 1),
  ('english', 'junior', 'home', 450000, 'NGN', 1),
  ('english', 'senior', 'online', 350000, 'NGN', 1),
  ('english', 'senior', 'home', 500000, 'NGN', 1),
  ('english', 'alevel', 'online', 500000, 'NGN', 1),
  ('english', 'alevel', 'home', 650000, 'NGN', 1),
  ('yoruba', 'elementary', 'online', 250000, 'NGN', 1),
  ('yoruba', 'elementary', 'home', 400000, 'NGN', 1),
  ('yoruba', 'junior', 'online', 300000, 'NGN', 1),
  ('yoruba', 'junior', 'home', 450000, 'NGN', 1),
  ('yoruba', 'senior', 'online', 350000, 'NGN', 1),
  ('yoruba', 'senior', 'home', 500000, 'NGN', 1),
  ('yoruba', 'alevel', 'online', 500000, 'NGN', 1),
  ('yoruba', 'alevel', 'home', 650000, 'NGN', 1),
  ('mathematics', 'elementary', 'online', 300000, 'NGN', 1),
  ('mathematics', 'elementary', 'home', 450000, 'NGN', 1),
  ('mathematics', 'junior', 'online', 350000, 'NGN', 1),
  ('mathematics', 'junior', 'home', 500000, 'NGN', 1),
  ('mathematics', 'senior', 'online', 400000, 'NGN', 1),
  ('mathematics', 'senior', 'home', 550000, 'NGN', 1),
  ('mathematics', 'alevel', 'online', 550000, 'NGN', 1),
  ('mathematics', 'alevel', 'home', 700000, 'NGN', 1),
  ('sciences', 'elementary', 'online', 350000, 'NGN', 1),
  ('sciences', 'elementary', 'home', 500000, 'NGN', 1),
  ('sciences', 'junior', 'online', 400000, 'NGN', 1),
  ('sciences', 'junior', 'home', 550000, 'NGN', 1),
  ('sciences', 'senior', 'online', 450000, 'NGN', 1),
  ('sciences', 'senior', 'home', 600000, 'NGN', 1),
  ('sciences', 'alevel', 'online', 600000, 'NGN', 1),
  ('sciences', 'alevel', 'home', 750000, 'NGN', 1),
  ('commercial', 'junior', 'online', 350000, 'NGN', 1),
  ('commercial', 'junior', 'home', 500000, 'NGN', 1),
  ('commercial', 'senior', 'online', 400000, 'NGN', 1),
  ('commercial', 'senior', 'home', 550000, 'NGN', 1),
  ('commercial', 'alevel', 'online', 550000, 'NGN', 1),
  ('commercial', 'alevel', 'home', 700000, 'NGN', 1)
  ON DUPLICATE KEY UPDATE hourly_rate_minor = VALUES(hourly_rate_minor), currency = VALUES(currency), active = VALUES(active);
