-- IQSkool — Create table en_communities
--
-- File:    database/migrations/154_create_en_communities.sql
-- Phase:   3 · Step 3.4 EdNet v2 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Ed-Connect communities for educators (by subject, level or region). Open to every signed-in educator; posts are
-- moderated. Adults only — learners never reach EdNet.

CREATE TABLE IF NOT EXISTS en_communities (
id CHAR(36) NOT NULL PRIMARY KEY,
  slug VARCHAR(60) NOT NULL,
  name VARCHAR(120) NOT NULL,
  topic VARCHAR(60) NOT NULL,
  description VARCHAR(500) NULL,
  region VARCHAR(40) NULL,
  visibility VARCHAR(8) NOT NULL DEFAULT 'members' CHECK (visibility IN ('members','invite')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_comm_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
