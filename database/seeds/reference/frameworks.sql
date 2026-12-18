-- IQSkool — Curriculum frameworks (Nigeria first)
--
-- File:    database/seeds/reference/frameworks.sql
-- Step:    0.4 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Idempotent (upserts with fixed UUIDs) — safe to re-run.
-- Load with: php scripts/db-seed.php

INSERT INTO cur_frameworks (code, name, country, active) VALUES ('NG-NERDC', 'Nigeria — NERDC Basic and Senior Secondary curriculum', 'NG', 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), active = VALUES(active);
INSERT INTO cur_frameworks (code, name, country, active) VALUES ('UK-NC', 'England — National Curriculum', 'GB', 0)
  ON DUPLICATE KEY UPDATE name = VALUES(name), active = VALUES(active);
INSERT INTO cur_frameworks (code, name, country, active) VALUES ('CIE', 'Cambridge International (IGCSE, A-Level)', 'GB', 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), active = VALUES(active);
INSERT INTO cur_frameworks (code, name, country, active) VALUES ('GH-NACCA', 'Ghana — NaCCA standards-based curriculum', 'GH', 0)
  ON DUPLICATE KEY UPDATE name = VALUES(name), active = VALUES(active);
INSERT INTO cur_frameworks (code, name, country, active) VALUES ('KE-CBC', 'Kenya — Competency-Based Curriculum', 'KE', 0)
  ON DUPLICATE KEY UPDATE name = VALUES(name), active = VALUES(active);
INSERT INTO cur_frameworks (code, name, country, active) VALUES ('US-CCSS', 'United States — Common Core', 'US', 0)
  ON DUPLICATE KEY UPDATE name = VALUES(name), active = VALUES(active);
