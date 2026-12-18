-- IQSkool — Resource Hub categories
--
-- File:    database/seeds/reference/resource_categories.sql
-- Step:    0.6 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Idempotent (upserts with fixed UUIDs) — safe to re-run.
-- Load with: php scripts/db-seed.php

INSERT INTO rs_categories (code, name, kind, summary, sort_order) VALUES ('ebooks', 'eBooks and storybooks', 'ebook', 'Readers, storybooks and revision guides with read-aloud.', 10)
  ON DUPLICATE KEY UPDATE name = VALUES(name), kind = VALUES(kind), summary = VALUES(summary), sort_order = VALUES(sort_order);
INSERT INTO rs_categories (code, name, kind, summary, sort_order) VALUES ('eworkbooks', 'eWorkbooks', 'eworkbook', 'Practice workbooks matched to StudyMate levels.', 20)
  ON DUPLICATE KEY UPDATE name = VALUES(name), kind = VALUES(kind), summary = VALUES(summary), sort_order = VALUES(sort_order);
INSERT INTO rs_categories (code, name, kind, summary, sort_order) VALUES ('software', 'Software', 'software', 'Learning and creative software for coding, design and office skills.', 30)
  ON DUPLICATE KEY UPDATE name = VALUES(name), kind = VALUES(kind), summary = VALUES(summary), sort_order = VALUES(sort_order);
INSERT INTO rs_categories (code, name, kind, summary, sort_order) VALUES ('edtools', 'Ed-tools', 'edtool', 'Tools for learners, parents and teachers: planners, maths and science tools.', 40)
  ON DUPLICATE KEY UPDATE name = VALUES(name), kind = VALUES(kind), summary = VALUES(summary), sort_order = VALUES(sort_order);
INSERT INTO rs_categories (code, name, kind, summary, sort_order) VALUES ('kits', 'Kits and devices', 'kit', 'Robotics and IoT kits for TechKids projects.', 50)
  ON DUPLICATE KEY UPDATE name = VALUES(name), kind = VALUES(kind), summary = VALUES(summary), sort_order = VALUES(sort_order);
