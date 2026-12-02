-- IQSkool — StudyMate levels and subjects
--
-- File:    database/seeds/reference/studymate_levels.sql
-- Step:    1.1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Idempotent (upserts with fixed UUIDs) — safe to re-run.
-- Load with: php scripts/db-seed.php

INSERT INTO cur_levels (code, name, classes, ages, min_age, max_age, summary, sort_order) VALUES ('elementary', 'Elementary', 'Nursery 3 – Primary 6', '5–11', 5, 11, 'Strong foundations in reading, numbers and science, with read-aloud and short daily sessions.', 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), classes = VALUES(classes), ages = VALUES(ages), min_age = VALUES(min_age), max_age = VALUES(max_age), summary = VALUES(summary), sort_order = VALUES(sort_order);
INSERT INTO cur_levels (code, name, classes, ages, min_age, max_age, summary, sort_order) VALUES ('middle-school', 'Middle School', 'JSS 1–3', '11–14', 11, 14, 'Confident mastery of the JSS curriculum and BECE preparation.', 2)
  ON DUPLICATE KEY UPDATE name = VALUES(name), classes = VALUES(classes), ages = VALUES(ages), min_age = VALUES(min_age), max_age = VALUES(max_age), summary = VALUES(summary), sort_order = VALUES(sort_order);
INSERT INTO cur_levels (code, name, classes, ages, min_age, max_age, summary, sort_order) VALUES ('high-school', 'High School', 'SSS 1–3', '14–18', 14, 18, 'SSS subjects with exam preparation for WAEC, NECO, JAMB, IGCSE and SAT.', 3)
  ON DUPLICATE KEY UPDATE name = VALUES(name), classes = VALUES(classes), ages = VALUES(ages), min_age = VALUES(min_age), max_age = VALUES(max_age), summary = VALUES(summary), sort_order = VALUES(sort_order);
INSERT INTO cur_levels (code, name, classes, ages, min_age, max_age, summary, sort_order) VALUES ('a-level', 'A-Level', 'A-Level (AS and A2)', '16–18', 16, 18, 'AS and A2 subjects for university entry at home and abroad.', 4)
  ON DUPLICATE KEY UPDATE name = VALUES(name), classes = VALUES(classes), ages = VALUES(ages), min_age = VALUES(min_age), max_age = VALUES(max_age), summary = VALUES(summary), sort_order = VALUES(sort_order);

INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('elementary', 'mathematics', 'Mathematics', 1, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('elementary', 'english-language', 'English Language', 2, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('elementary', 'basic-science-technology', 'Basic Science and Technology', 3, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('elementary', 'social-studies', 'Social Studies', 4, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('elementary', 'verbal-reasoning', 'Verbal Reasoning', 5, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('elementary', 'quantitative-reasoning', 'Quantitative Reasoning', 6, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('elementary', 'cultural-and-creative-arts', 'Cultural and Creative Arts', 7, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('middle-school', 'mathematics', 'Mathematics', 1, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('middle-school', 'english-language', 'English Language', 2, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('middle-school', 'basic-science', 'Basic Science', 3, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('middle-school', 'basic-technology', 'Basic Technology', 4, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('middle-school', 'social-studies', 'Social Studies', 5, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('middle-school', 'business-studies', 'Business Studies', 6, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('middle-school', 'computer-studies', 'Computer Studies', 7, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('middle-school', 'french', 'French', 8, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('middle-school', 'civic-education', 'Civic Education', 9, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('high-school', 'mathematics', 'Mathematics', 1, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('high-school', 'further-mathematics', 'Further Mathematics', 2, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('high-school', 'english-language', 'English Language', 3, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('high-school', 'physics', 'Physics', 4, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('high-school', 'chemistry', 'Chemistry', 5, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('high-school', 'biology', 'Biology', 6, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('high-school', 'economics', 'Economics', 7, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('high-school', 'government', 'Government', 8, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('high-school', 'literature-in-english', 'Literature in English', 9, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('high-school', 'geography', 'Geography', 10, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('high-school', 'accounting', 'Accounting', 11, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('high-school', 'computer-science', 'Computer Science', 12, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('high-school', 'agricultural-science', 'Agricultural Science', 13, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('high-school', 'civic-education', 'Civic Education', 14, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('a-level', 'mathematics', 'Mathematics', 1, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('a-level', 'further-mathematics', 'Further Mathematics', 2, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('a-level', 'physics', 'Physics', 3, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('a-level', 'chemistry', 'Chemistry', 4, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('a-level', 'biology', 'Biology', 5, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('a-level', 'economics', 'Economics', 6, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('a-level', 'computer-science', 'Computer Science', 7, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
INSERT INTO cur_subjects (level_code, code, name, sort_order, active) VALUES ('a-level', 'english-literature', 'English Literature', 8, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), sort_order = VALUES(sort_order), active = VALUES(active);
