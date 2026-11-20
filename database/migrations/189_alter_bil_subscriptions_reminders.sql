-- IQSkool — Renewal reminders sent for each plan period
--
-- File:    database/migrations/189_alter_bil_subscriptions_reminders.sql
-- Phase:   0 · Step 0.9 Billing and entitlements (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-20. Never edit after it has been applied; add a new migration instead.
--
-- Plans are prepaid for 3, 6 or 12 months and never renew automatically (ADR-020). scripts/renewals.php emails the
-- buyer 14 and 3 days before a period ends; these columns record that each reminder was sent so a re-run never sends
-- it twice. cancel_at_period_end = 1 means the buyer switched reminders off for that period.

ALTER TABLE bil_subscriptions
  ADD COLUMN IF NOT EXISTS reminded_14_at DATETIME(3) NULL,
  ADD COLUMN IF NOT EXISTS reminded_3_at DATETIME(3) NULL;
