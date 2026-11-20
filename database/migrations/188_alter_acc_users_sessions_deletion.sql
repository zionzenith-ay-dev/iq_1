-- IQSkool — Sign-out everywhere and account deletion requests
--
-- File:    database/migrations/188_alter_acc_users_sessions_deletion.sql
-- Phase:   0 · Step 0.8 Dashboard shells and account pages (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- sessions_valid_after: sessions that signed in before this time are signed out ("sign out of other devices", and after
-- a password change). deletion_requested_at / deletion_due_at: an adult asked to delete their account; it is erased
-- after a 14-day grace period they can cancel (privacy-engineering.md §3; the erasure job is scripts/retention-cleanup.php).

ALTER TABLE acc_users
  ADD COLUMN IF NOT EXISTS sessions_valid_after DATETIME(3) NULL,
  ADD COLUMN IF NOT EXISTS deletion_requested_at DATETIME(3) NULL,
  ADD COLUMN IF NOT EXISTS deletion_due_at DATETIME(3) NULL;
