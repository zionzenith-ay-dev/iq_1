-- IQSkool — Create table mg_quest_levels
--
-- File:    database/migrations/145_create_mg_quest_levels.sql
-- Phase:   3 · Step 3.3 Q-Code, word-tile game, Q-Lang (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- Levels inside an authored quest world: position, the level's settings (grid and par for Q-Code, operation and
-- range for Q-Maths, deck for Q-Lang) and the skills it practises. Progress stays in mg_quest_progress by level code.

CREATE TABLE IF NOT EXISTS mg_quest_levels (
id CHAR(36) NOT NULL PRIMARY KEY,
  world_id CHAR(36) NOT NULL,
  game VARCHAR(8) NOT NULL CHECK (game IN ('qcode','qmaths','qlang')),
  position INT NOT NULL,
  config JSON NOT NULL,
  skill_ids JSON NOT NULL DEFAULT ('[]'),
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_level_pos (world_id, position),
  CHECK (JSON_VALID(config) AND JSON_VALID(skill_ids)),
  CONSTRAINT fk_level_world FOREIGN KEY (world_id) REFERENCES mg_quest_worlds (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
