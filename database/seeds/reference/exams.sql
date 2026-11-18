-- IQSkool — ExamPrep exams (verify current formats with each exam body)
--
-- File:    database/seeds/reference/exams.sql
-- Step:    2.1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Idempotent (upserts with fixed UUIDs) — safe to re-run.
-- Load with: php scripts/db-seed.php

INSERT INTO ep_exams (code, name, full_name, level_code, candidates, format, is_cbt, sort_order, active) VALUES ('common-entrance', 'Common Entrance (NCEE)', 'National Common Entrance Examination (NCEE)', 'elementary', 'Primary 6 leavers', 'Objective (multiple choice)', 0, 10, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), full_name = VALUES(full_name), level_code = VALUES(level_code), candidates = VALUES(candidates), format = VALUES(format), is_cbt = VALUES(is_cbt), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO ep_exams (code, name, full_name, level_code, candidates, format, is_cbt, sort_order, active) VALUES ('bece', 'BECE', 'Basic Education Certificate Examination', 'middle-school', 'JSS 3 candidates', 'Objective + theory', 0, 20, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), full_name = VALUES(full_name), level_code = VALUES(level_code), candidates = VALUES(candidates), format = VALUES(format), is_cbt = VALUES(is_cbt), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO ep_exams (code, name, full_name, level_code, candidates, format, is_cbt, sort_order, active) VALUES ('waec-wassce', 'WAEC WASSCE', 'West African Senior School Certificate Examination', 'high-school', 'SSS 3 candidates', 'Objective + theory (+ practicals)', 0, 30, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), full_name = VALUES(full_name), level_code = VALUES(level_code), candidates = VALUES(candidates), format = VALUES(format), is_cbt = VALUES(is_cbt), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO ep_exams (code, name, full_name, level_code, candidates, format, is_cbt, sort_order, active) VALUES ('neco-ssce', 'NECO SSCE', 'NECO Senior School Certificate Examination', 'high-school', 'SSS 3 candidates', 'Objective + theory (+ practicals)', 0, 40, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), full_name = VALUES(full_name), level_code = VALUES(level_code), candidates = VALUES(candidates), format = VALUES(format), is_cbt = VALUES(is_cbt), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO ep_exams (code, name, full_name, level_code, candidates, format, is_cbt, sort_order, active) VALUES ('jamb-utme', 'JAMB UTME (CBT)', 'Unified Tertiary Matriculation Examination', 'high-school', 'University applicants', 'Computer-based test (CBT)', 1, 50, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), full_name = VALUES(full_name), level_code = VALUES(level_code), candidates = VALUES(candidates), format = VALUES(format), is_cbt = VALUES(is_cbt), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO ep_exams (code, name, full_name, level_code, candidates, format, is_cbt, sort_order, active) VALUES ('post-utme', 'Post-UTME', 'University post-UTME screening', 'high-school', 'UTME candidates', 'Usually computer-based (varies by university)', 1, 60, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), full_name = VALUES(full_name), level_code = VALUES(level_code), candidates = VALUES(candidates), format = VALUES(format), is_cbt = VALUES(is_cbt), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO ep_exams (code, name, full_name, level_code, candidates, format, is_cbt, sort_order, active) VALUES ('igcse', 'IGCSE / GCSE', 'Cambridge IGCSE / GCSE', 'high-school', 'Ages 14–16', 'Written papers and practicals', 0, 70, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), full_name = VALUES(full_name), level_code = VALUES(level_code), candidates = VALUES(candidates), format = VALUES(format), is_cbt = VALUES(is_cbt), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO ep_exams (code, name, full_name, level_code, candidates, format, is_cbt, sort_order, active) VALUES ('a-level', 'A-Level', 'Cambridge International / UK A-Level', 'a-level', 'Ages 16–18', 'AS and A2 papers and practicals', 0, 80, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), full_name = VALUES(full_name), level_code = VALUES(level_code), candidates = VALUES(candidates), format = VALUES(format), is_cbt = VALUES(is_cbt), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO ep_exams (code, name, full_name, level_code, candidates, format, is_cbt, sort_order, active) VALUES ('sat', 'SAT', 'SAT', 'high-school', 'Applicants to US universities', 'Digital, adaptive', 1, 90, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), full_name = VALUES(full_name), level_code = VALUES(level_code), candidates = VALUES(candidates), format = VALUES(format), is_cbt = VALUES(is_cbt), sort_order = VALUES(sort_order), active = VALUES(active);
