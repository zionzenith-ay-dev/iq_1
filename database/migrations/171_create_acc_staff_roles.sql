-- IQSkool — Staff roles (admin, game manager, exam manager, author, safeguarding, support, finance, ML)
--
-- File:    database/migrations/171_create_acc_staff_roles.sql
-- Phase:   0 · Step 0.7 Authentication and consent (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Never edit after it has been applied; add a new migration instead.
-- Spec:    docs/auth-guide.md · docs/roles.md

CREATE TABLE IF NOT EXISTS acc_staff_roles (
  user_id CHAR(36) NOT NULL,
  role VARCHAR(20) NOT NULL CHECK (role IN ('admin','game_manager','exam_manager','author','safeguarding','support','finance','ml')),
  granted_by CHAR(36) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  PRIMARY KEY (user_id, role),
  CONSTRAINT fk_staff_user FOREIGN KEY (user_id) REFERENCES acc_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
