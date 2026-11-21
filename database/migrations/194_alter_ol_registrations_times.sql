-- IQSkool — When a learner started and finished a contest (secure mode: one attempt, server timer)
--
-- File:    database/migrations/194_alter_ol_registrations_times.sql
-- Phase:   3 · Step 3.1 Olympiad (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.

ALTER TABLE ol_registrations
  ADD COLUMN IF NOT EXISTS started_at DATETIME(3) NULL,
  ADD COLUMN IF NOT EXISTS finished_at DATETIME(3) NULL;
