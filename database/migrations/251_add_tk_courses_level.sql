-- IQSkool — TechKids course level inside its tier (tk_courses.level)
--
-- File:    database/migrations/251_add_tk_courses_level.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-16. Never edit after it has been applied; add a new migration instead.
--
-- The client groups TechKids courses as Pro-1, Pro-2, Elite-1, Elite-2 and Genius (PL-072). level is the step inside
-- the tier (1 or 2; Genius has one level). The values are set by database/seeds/reference/tk_courses.sql.

ALTER TABLE tk_courses ADD COLUMN level TINYINT NOT NULL DEFAULT 1 AFTER tier;
