-- IQSkool — Create table sys_rate_limits
--
-- File:    database/migrations/236_create_sys_rate_limits.sql
-- Phase:   0 · Step 0.10 Security hardening (docs/security-qa-checklist.md SQ-A15, SQ-X06)
--
-- STATUS:  Written 2026-12-03. Never edit after it has been applied; add a new migration instead.
--
-- Shared store for rate limits when Redis is not available on staging or production, so limits hold across sessions
-- and servers (a bot that drops its cookies is still counted). One row per key and time window; old windows are
-- deleted by scripts/retention-cleanup.php. Keys hold only hashes (IP, email, phone), never the raw values.

CREATE TABLE IF NOT EXISTS sys_rate_limits (
  bucket VARCHAR(191) NOT NULL,
  hits INT UNSIGNED NOT NULL DEFAULT 1,
  expires_at DATETIME(3) NOT NULL,
  PRIMARY KEY (bucket),
  KEY ix_rl_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
