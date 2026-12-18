-- IQSkool — Create table ntf_templates
--
-- File:    database/migrations/091_create_ntf_templates.sql
-- Phase:   1 · Step 1.4 Learner home, gamification, notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Never edit after it has been applied; add a new migration instead.
--
-- Message templates per topic and channel (in-app, email, SMS, WhatsApp), in each language. WhatsApp templates carry
-- the name Meta approved. Placeholders use {name} style. Seeded by database/seeds/reference/notification_templates.sql.

CREATE TABLE IF NOT EXISTS ntf_templates (
id CHAR(36) NOT NULL PRIMARY KEY,
  topic VARCHAR(30) NOT NULL,
  channel VARCHAR(10) NOT NULL CHECK (channel IN ('in_app','email','sms','whatsapp')),
  locale VARCHAR(5) NOT NULL DEFAULT 'en',
  title VARCHAR(160) NOT NULL,
  body VARCHAR(1000) NOT NULL,
  provider_template VARCHAR(80) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_ntpl (topic, channel, locale)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
