-- IQSkool — Create table ntf_preferences
--
-- File:    database/migrations/092_create_ntf_preferences.sql
-- Phase:   1 · Step 1.4 Learner home, gamification and notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- What each adult wants to hear about, and how: one row per topic and channel they changed from the default
-- (defaults live in includes/account_functions.php ACCOUNT_NOTIFY_TOPICS). Security and receipts can't be switched off.
-- Table design: docs/DATABASE.md §5.14 (notifications are listed in the module table, §4).

CREATE TABLE IF NOT EXISTS ntf_preferences (
  user_id CHAR(36) NOT NULL,
  topic VARCHAR(30) NOT NULL,
  channel VARCHAR(10) NOT NULL CHECK (channel IN ('email','sms','whatsapp','in_app')),
  enabled BOOLEAN NOT NULL,
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  PRIMARY KEY (user_id, topic, channel),
  CONSTRAINT fk_np_user FOREIGN KEY (user_id) REFERENCES acc_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
