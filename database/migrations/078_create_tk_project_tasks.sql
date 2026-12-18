-- IQSkool — Create table tk_project_tasks
--
-- File:    database/migrations/078_create_tk_project_tasks.sql
-- Phase:   1 · Step 1.3 TechKids (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Cards on a project board. column_code todo / doing / done; position orders cards in a column.
-- Cards move with buttons (no drag needed), so the board works by keyboard and screen reader (accessibility.md AX-11).
-- Table design: docs/DATABASE.md §5.7.

CREATE TABLE IF NOT EXISTS tk_project_tasks (
  id CHAR(36) NOT NULL PRIMARY KEY,
  project_id CHAR(36) NOT NULL,
  title VARCHAR(140) NOT NULL,
  column_code VARCHAR(6) NOT NULL DEFAULT 'todo' CHECK (column_code IN ('todo','doing','done')),
  position INT NOT NULL DEFAULT 0,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  KEY ix_tkt_project (project_id, column_code, position),
  CONSTRAINT fk_tkt_project FOREIGN KEY (project_id) REFERENCES tk_projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
