-- IQSkool — Add a photo to TechKids courses
--
-- File:    database/migrations/240_alter_tk_courses_photo.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-14. Never edit after it has been applied; add a new migration instead.
--
-- tk_courses.photo_url: the course's card and page photo (a self-hosted /assets/img/courses/<track>.jpg path, or an
-- https URL). Empty means "use the photo of the course's first skill track". Set by database/seeds/reference/tk_tracks.sql.

ALTER TABLE tk_courses ADD COLUMN photo_url VARCHAR(255) NOT NULL DEFAULT '' AFTER runtime;
