-- IQSkool — Create table mg_puzzles
--
-- File:    database/migrations/109_create_mg_puzzles.sql
-- Phase:   2 · Step 2.2 Realtime server and MindGames v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Never edit after it has been applied; add a new migration instead.
--
-- Chess puzzles (reference seed database/seeds/reference/chess_puzzles.sql). A puzzle is solved by any move that wins
-- as described (mate in one); tests/Unit/ChessFunctionsTest.php checks every seeded puzzle with the rules engine.
-- Table design: docs/DATABASE.md §5.10.

CREATE TABLE IF NOT EXISTS mg_puzzles (
  code VARCHAR(40) NOT NULL PRIMARY KEY,
  title VARCHAR(8) NOT NULL DEFAULT 'chess' CHECK (title IN ('chess')),
  fen VARCHAR(100) NOT NULL,
  goal VARCHAR(12) NOT NULL DEFAULT 'mate_in_1' CHECK (goal IN ('mate_in_1')),
  theme VARCHAR(40) NOT NULL,
  hint VARCHAR(200) NOT NULL,
  rating SMALLINT NOT NULL DEFAULT 800,
  sort_order INT NOT NULL DEFAULT 0,
  active BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
