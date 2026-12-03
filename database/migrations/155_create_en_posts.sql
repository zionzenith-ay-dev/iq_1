-- IQSkool — Create table en_posts
--
-- File:    database/migrations/155_create_en_posts.sql
-- Phase:   3 · Step 3.4 EdNet v2 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Posts and replies in a community. A post with a link or a flagged word waits in the moderation queue
-- (sg_moderation_queue) before others see it; everything else is visible at once and can be reported.

CREATE TABLE IF NOT EXISTS en_posts (
id CHAR(36) NOT NULL PRIMARY KEY,
  community_id CHAR(36) NOT NULL,
  author_id CHAR(36) NOT NULL,
  parent_id CHAR(36) NULL,
  body TEXT NOT NULL,
  moderation VARCHAR(10) NOT NULL DEFAULT 'approved' CHECK (moderation IN ('pending','approved','removed')),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_post_comm (community_id, moderation, created_at),
  KEY ix_post_parent (parent_id),
  CONSTRAINT fk_post_comm FOREIGN KEY (community_id) REFERENCES en_communities (id) ON DELETE CASCADE,
  CONSTRAINT fk_post_author FOREIGN KEY (author_id) REFERENCES acc_users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
