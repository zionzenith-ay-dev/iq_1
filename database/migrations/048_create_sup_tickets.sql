-- IQSkool — Create table sup_tickets
--
-- File:    database/migrations/048_create_sup_tickets.sql
-- Phase:   0 · Step 0.10 Admin basics, safeguarding and support (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for sup_tickets).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS sup_tickets (
  id CHAR(36) PRIMARY KEY,
  kind VARCHAR(16) NOT NULL CHECK (kind IN ('contact','school_demo','support','billing','privacy')),
  status VARCHAR(10) NOT NULL DEFAULT 'new' CHECK (status IN ('new','open','pending','closed')),
  name VARCHAR(120) NOT NULL,
  email VARCHAR(254) NULL,
  phone VARCHAR(30) NULL,
  organisation VARCHAR(160) NULL,
  role VARCHAR(40) NULL,
  learners_count INT NULL,
  subject VARCHAR(160) NOT NULL,
  message TEXT NOT NULL,
  user_id CHAR(36) NULL,
  assigned_to CHAR(36) NULL,
  request_id VARCHAR(40) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_ticket_status (status, kind, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
