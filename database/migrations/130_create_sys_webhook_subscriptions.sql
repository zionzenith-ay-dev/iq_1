-- IQSkool — Create table sys_webhook_subscriptions
--
-- File:    database/migrations/130_create_sys_webhook_subscriptions.sql
-- Phase:   2 · Step 2.6 App and partner API foundation (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- Outbound webhooks a school (or partner acting for it) subscribes to: an HTTPS URL and the event types it wants.
-- Each delivery is signed with a per-subscription secret derived from the app key (never stored). After 20 failed
-- deliveries in a row the subscription is disabled. Functions: includes/partner_functions.php.

CREATE TABLE IF NOT EXISTS sys_webhook_subscriptions (
  id CHAR(36) NOT NULL PRIMARY KEY,
  org_id CHAR(36) NOT NULL,
  created_by CHAR(36) NOT NULL,
  url VARCHAR(500) NOT NULL,
  events JSON NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'active' CHECK (status IN ('active','paused','disabled')),
  failures INT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_whs_org (org_id, status),
  CHECK (JSON_VALID(events)),
  CONSTRAINT fk_whs_org FOREIGN KEY (org_id) REFERENCES org_organizations (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
