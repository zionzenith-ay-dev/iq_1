-- IQSkool — Create table ntf_announcements
--
-- File:    database/migrations/246_create_ntf_announcements.sql
-- Phase:   0 · Step 0.6 Public website (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-15. Never edit after it has been applied; add a new migration instead.
--
-- The announcement bar at the top of every public page. Admins manage it at /admin/announcements. An announcement is
-- live while status = 'active' and starts_at <= now < ends_at (ends_at NULL = no end). Several can be live at once:
-- the bar shows them in priority order (highest first) and rotates through them. Rows are never deleted when they
-- expire, so past announcements stay on record; 'archived' hides one early. link_url is a same-site path or an
-- https:// URL. tone picks the bar colour. Table design: docs/DATABASE.md, "Addendum — announcement bar".

CREATE TABLE IF NOT EXISTS ntf_announcements (
  id CHAR(36) PRIMARY KEY,
  message VARCHAR(240) NOT NULL,
  link_url VARCHAR(300) NOT NULL DEFAULT '',
  link_text VARCHAR(60) NOT NULL DEFAULT '',
  tone VARCHAR(10) NOT NULL DEFAULT 'info' CHECK (tone IN ('info','promo','alert')),
  priority SMALLINT NOT NULL DEFAULT 0,
  starts_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  ends_at DATETIME(3) NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'active' CHECK (status IN ('active','archived')),
  created_by CHAR(36) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_nan_live (status, starts_at, ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
