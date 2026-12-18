-- IQSkool — Create table mg_quest_worlds
--
-- File:    database/migrations/144_create_mg_quest_worlds.sql
-- Phase:   3 · Step 3.3 Q-Code, word-tile game, Q-Lang (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Never edit after it has been applied; add a new migration instead.
--
-- Worlds of the quest games (Q-Code, Q-Maths, Q-Lang) authored in the studio. Built-in worlds still come from
-- content/mindgames/; authored worlds are added here once reviewed (status published).

CREATE TABLE IF NOT EXISTS mg_quest_worlds (
id CHAR(36) NOT NULL PRIMARY KEY,
  game VARCHAR(8) NOT NULL CHECK (game IN ('qcode','qmaths','qlang')),
  code VARCHAR(40) NOT NULL,
  title VARCHAR(120) NOT NULL,
  band VARCHAR(8) NOT NULL CHECK (band IN ('little','junior','teen','senior')),
  position SMALLINT NOT NULL DEFAULT 0,
  status VARCHAR(10) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft','in_review','published','retired')),
  created_by CHAR(36) NULL,
  created_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3),
  updated_at DATETIME(3) NOT NULL DEFAULT CURRENT_TIMESTAMP(3) ON UPDATE CURRENT_TIMESTAMP(3),
  UNIQUE KEY uq_world (game, code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
