-- IQSkool — Sqrabble language packs: the language of each duel
--
-- File:    database/migrations/258_pl085_sqrabble_lang.sql
-- Phase:   2 · Step 2.2 MindGames (docs/a0_dev.md) · PL-085
--
-- STATUS:  Written 2026-12-18. Never edit after it has been applied; add a new migration instead.
--
-- Sqrabble (code name wordduel) is played in a language pack: en (English), fr (French), yo (Yorùbá), ha (Hausa),
-- ig (Igbo) or pcm (Naija Pidgin); content/mindgames/words/sqrabble-packs.json. Board, racks, bag and the words in
-- mg_wordduel_moves hold the pack's one-byte codes (a–z, plus an upper-case code for a letter such as ẹ or ƙ), so the
-- existing columns are unchanged. Duels started before this migration are English.

ALTER TABLE mg_wordduel_games ADD COLUMN lang VARCHAR(8) NOT NULL DEFAULT 'en' AFTER level;
