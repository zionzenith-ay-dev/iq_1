-- IQSkool — Chess puzzles (mate in one)
--
-- File:    database/seeds/reference/chess_puzzles.sql
-- Phase:   2 · Step 2.2 Realtime server and MindGames v1 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Idempotent (upserts by code). Every position is checked by tests/Unit/ChessFunctionsTest.php:
--          the side to move has at least one mate in one, and any mating move solves the puzzle.

INSERT INTO mg_puzzles (code, fen, goal, theme, hint, rating, sort_order) VALUES ('mate-back-rank', '6k1/5ppp/8/8/8/8/5PPP/3R2K1 w - - 0 1', 'mate_in_1', 'Back-rank mate', 'The black king is boxed in by its own pawns. Which piece can reach the back row?', 600, 10)
  ON DUPLICATE KEY UPDATE fen = VALUES(fen), theme = VALUES(theme), hint = VALUES(hint), rating = VALUES(rating), sort_order = VALUES(sort_order), active = 1;
INSERT INTO mg_puzzles (code, fen, goal, theme, hint, rating, sort_order) VALUES ('mate-black-back-rank', '3r2k1/5ppp/8/8/8/8/5PPP/6K1 b - - 0 1', 'mate_in_1', 'Back-rank mate (black to play)', 'You are Black this time. White’s king has no escape square on the first row.', 600, 20)
  ON DUPLICATE KEY UPDATE fen = VALUES(fen), theme = VALUES(theme), hint = VALUES(hint), rating = VALUES(rating), sort_order = VALUES(sort_order), active = 1;
INSERT INTO mg_puzzles (code, fen, goal, theme, hint, rating, sort_order) VALUES ('mate-ladder', 'k7/7R/8/8/8/8/8/K5R1 w - - 0 1', 'mate_in_1', 'Rook ladder', 'One rook already guards the 7th row. Where should the other rook go?', 650, 30)
  ON DUPLICATE KEY UPDATE fen = VALUES(fen), theme = VALUES(theme), hint = VALUES(hint), rating = VALUES(rating), sort_order = VALUES(sort_order), active = 1;
INSERT INTO mg_puzzles (code, fen, goal, theme, hint, rating, sort_order) VALUES ('mate-rook-king', '4k3/R7/4K3/8/8/8/8/8 w - - 0 1', 'mate_in_1', 'King and rook', 'Your king guards the squares in front of the black king. Give check from the side.', 700, 40)
  ON DUPLICATE KEY UPDATE fen = VALUES(fen), theme = VALUES(theme), hint = VALUES(hint), rating = VALUES(rating), sort_order = VALUES(sort_order), active = 1;
INSERT INTO mg_puzzles (code, fen, goal, theme, hint, rating, sort_order) VALUES ('mate-queen-corner', '7k/8/6K1/8/8/8/8/Q7 w - - 0 1', 'mate_in_1', 'Queen in the corner', 'The black king is in the corner and your king stands guard. Two different queen moves both win.', 700, 50)
  ON DUPLICATE KEY UPDATE fen = VALUES(fen), theme = VALUES(theme), hint = VALUES(hint), rating = VALUES(rating), sort_order = VALUES(sort_order), active = 1;
INSERT INTO mg_puzzles (code, fen, goal, theme, hint, rating, sort_order) VALUES ('mate-queen-kiss', 'k7/8/1K6/8/8/8/8/7Q w - - 0 1', 'mate_in_1', 'Queen and king together', 'Put the queen right next to the black king where your own king protects her — or trap it on its back row.', 750, 60)
  ON DUPLICATE KEY UPDATE fen = VALUES(fen), theme = VALUES(theme), hint = VALUES(hint), rating = VALUES(rating), sort_order = VALUES(sort_order), active = 1;
INSERT INTO mg_puzzles (code, fen, goal, theme, hint, rating, sort_order) VALUES ('mate-fools', 'rnbqkbnr/pppp1ppp/8/4p3/6P1/5P2/PPPPP2P/RNBQKBNR b KQkq - 0 2', 'mate_in_1', 'Fool’s mate (black to play)', 'White has opened the diagonal to their king. Which black piece can use it?', 650, 70)
  ON DUPLICATE KEY UPDATE fen = VALUES(fen), theme = VALUES(theme), hint = VALUES(hint), rating = VALUES(rating), sort_order = VALUES(sort_order), active = 1;
INSERT INTO mg_puzzles (code, fen, goal, theme, hint, rating, sort_order) VALUES ('mate-scholars', 'r1bqkb1r/pppp1ppp/2n2n2/4p2Q/2B1P3/8/PPPP1PPP/RNB1K1NR w KQkq - 4 4', 'mate_in_1', 'Scholar’s mate', 'The square f7 is defended only by the black king. Your queen and bishop both aim at it.', 800, 80)
  ON DUPLICATE KEY UPDATE fen = VALUES(fen), theme = VALUES(theme), hint = VALUES(hint), rating = VALUES(rating), sort_order = VALUES(sort_order), active = 1;
INSERT INTO mg_puzzles (code, fen, goal, theme, hint, rating, sort_order) VALUES ('mate-smothered', '6rk/6pp/8/6N1/8/8/8/6K1 w - - 0 1', 'mate_in_1', 'Smothered mate', 'The black king is surrounded by its own pieces. Which piece can jump in?', 850, 90)
  ON DUPLICATE KEY UPDATE fen = VALUES(fen), theme = VALUES(theme), hint = VALUES(hint), rating = VALUES(rating), sort_order = VALUES(sort_order), active = 1;
INSERT INTO mg_puzzles (code, fen, goal, theme, hint, rating, sort_order) VALUES ('mate-arabian', '7k/7p/5N2/8/8/8/8/6RK w - - 0 1', 'mate_in_1', 'Arabian mate', 'Your knight guards g8 and h7 is blocked. Bring the rook to the back row.', 900, 100)
  ON DUPLICATE KEY UPDATE fen = VALUES(fen), theme = VALUES(theme), hint = VALUES(hint), rating = VALUES(rating), sort_order = VALUES(sort_order), active = 1;
