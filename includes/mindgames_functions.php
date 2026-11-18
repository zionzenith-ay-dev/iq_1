<?php
/**
 * IQSkool — MindGames data (step 2.2). Built so far: read functions for reports (games, results, ratings).
 * Still to build in 2.2: game play, Glicko-2 updates, puzzles, tournaments, matchmaking.
 * Spec: docs/ARCHITECTURE.md §8.5 · docs/DATABASE.md §5.10
 */
declare(strict_types=1);

/** Display names for game titles. */
function mindgames_titles(): array
{
    return ['chess' => 'Chess', 'qmaths' => 'Q-Maths Quest', 'qcode' => 'Q-Code Quest', 'words' => 'Word tiles', 'qlang' => 'Q-Lang'];
}

/** Games the learner finished since $since (UTC), newest first. score: 1 win, 0.5 draw, 0 loss. */
function mindgames_history(string $learnerId, string $since): array
{
    return db_all("SELECT g.id, g.title, g.mode, g.started_at, g.finished_at, p.score, p.rating_delta,
                          (SELECT COALESCE(o.ai_level, -1) FROM mg_game_participants o WHERE o.game_id = g.id AND o.seat <> p.seat LIMIT 1) AS opponent_ai
                   FROM mg_game_participants p JOIN mg_games g ON g.id = p.game_id
                   WHERE p.learner_id = ? AND g.finished_at IS NOT NULL AND g.started_at >= ? ORDER BY g.started_at DESC", [$learnerId, $since]);
}

/** Current ratings per pool (e.g. chess:rapid, qmaths:duel). */
function mindgames_ratings(string $learnerId): array
{
    return db_all('SELECT pool, rating, peak_rating, games FROM mg_ratings WHERE learner_id = ? ORDER BY games DESC', [$learnerId]);
}
