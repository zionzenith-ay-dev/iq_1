-- IQSkool — Create table ntf_broadcasts
--
-- File:    database/migrations/190_create_ntf_broadcasts.sql
-- Phase:   L · Step L.1 Launch readiness (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Announcements staff send to an audience (all adults, parents, teachers, tutors, school admins, staff, or learners),
-- now or at a set time. Each recipient gets one in-app notification (ntf_deliveries, dedupe key "bc:<id>").
-- scripts/broadcasts-send.php sends scheduled ones every five minutes. Messages to learners must be child-safe.

CREATE TABLE IF NOT EXISTS ntf_broadcasts (
  id CHAR(36) NOT NULL PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  body VARCHAR(500) NOT NULL DEFAULT '',
  link VARCHAR(255) NULL,
  audience VARCHAR(16) NOT NULL CHECK (audience IN ('adults','parents','teachers','tutors','schools','staff','learners')),
  status VARCHAR(10) NOT NULL DEFAULT 'scheduled' CHECK (status IN ('scheduled','sent','cancelled')),
  scheduled_at DATETIME(3) NOT NULL,
  sent_at DATETIME(3) NULL,
  sent_count INT NOT NULL DEFAULT 0,
  created_by CHAR(36) NOT NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  KEY ix_bc_due (status, scheduled_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
