-- IQSkool — Create tables tk_tracks and tk_track_courses
--
-- File:    database/migrations/239_create_tk_tracks.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-14. Never edit after it has been applied; add a new migration instead.
--
-- The client's 24 TechKids skill tracks, each with a photo, and the courses that teach each one. A track with no
-- courses is shown as "coming soon". Seeded from config/techkids_tracks.php (database/seeds/reference/tk_tracks.sql).
-- Table design: docs/DATABASE.md §5.7.

CREATE TABLE IF NOT EXISTS tk_tracks (
  code VARCHAR(40) PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  photo_url VARCHAR(255) NOT NULL DEFAULT '',
  status VARCHAR(10) NOT NULL DEFAULT 'live' CHECK (status IN ('live','coming','retired')),
  sort_order SMALLINT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_track_order (status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tk_track_courses (
  track_code VARCHAR(40) NOT NULL,
  course_slug VARCHAR(80) NOT NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (track_code, course_slug),
  KEY ix_ttc_course (course_slug),
  CONSTRAINT fk_ttc_track FOREIGN KEY (track_code) REFERENCES tk_tracks(code) ON DELETE CASCADE,
  CONSTRAINT fk_ttc_course FOREIGN KEY (course_slug) REFERENCES tk_courses(slug) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
