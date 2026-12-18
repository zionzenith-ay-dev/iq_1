-- IQSkool — Create table sup_ticket_messages
--
-- File:    database/migrations/049_create_sup_ticket_messages.sql
-- Phase:   0 · Step 0.10 Admin basics, safeguarding and support (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
--
-- Table design: docs/DATABASE.md (search for sup_ticket_messages).
-- Rules: InnoDB, utf8mb4, CHAR(36) UUID keys (UUIDv7 from PHP), DATETIME(3) UTC, money in minor units,
--        org_id on tenant tables. Never edit this file after it has been applied.

CREATE TABLE IF NOT EXISTS sup_ticket_messages (
  id CHAR(36) PRIMARY KEY,
  ticket_id CHAR(36) NOT NULL,
  author_type VARCHAR(8) NOT NULL CHECK (author_type IN ('customer','staff','system')),
  author_id CHAR(36) NULL,
  body TEXT NOT NULL,
  internal BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  CONSTRAINT fk_tm_ticket FOREIGN KEY (ticket_id) REFERENCES sup_tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
