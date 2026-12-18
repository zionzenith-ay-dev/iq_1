<?php
/** IQSkool — English: leagues, tournaments, Q-Code Quest, word tiles and Q-Lang (steps 1.4, 2.2, 3.3). */
declare(strict_types=1);

return [
    'back_hub' => 'MindGames', 'stars' => '{n} of 3 stars', 'locked' => 'Locked', 'play' => 'Play', 'level_n' => 'Level {n}', 'you' => 'You',
    // leagues
    'leagues_title' => 'Leagues', 'leagues_lead' => 'Earn XP by learning and playing. Each week starts fresh on Monday.',
    'tier' => '{tier} league', 'week_ends' => 'This week ends {date}', 'rank' => 'Place', 'name' => 'Name', 'xp' => 'XP this week',
    'promote_zone' => 'Top {n} move up a league', 'relegate_zone' => 'Bottom {n} move down', 'last_week' => 'Last week you came {rank} and {outcome}.',
    'outcomes' => ['promoted' => 'moved up', 'stayed' => 'stayed', 'relegated' => 'moved down'],
    'class_title' => 'Your class this week: {class}', 'class_lead' => 'For ages 8–11 we only show your own class.',
    'private_title' => 'Your weekly XP', 'private_lead' => 'Keep learning to beat your own best week! (Rankings start when you’re older.)', 'week' => 'Week',
    // tournaments
    'tournaments_title' => 'Tournaments', 'tournaments_lead' => 'A Q-Maths sprint every week for your age group: ten questions, one go, ten minutes. Most right wins; ties go to the fastest.',
    'sprint_title' => 'Weekly Q-Maths sprint (week {week})', 'closes' => 'Closes {date}', 'start' => 'Start the sprint', 'submit' => 'Hand in',
    'answer_n' => 'Answer to question {n}', 'started_note' => 'The clock is running — you have 10 minutes.', 'your_result' => 'You scored {score} of 10 in {seconds} seconds.',
    'late' => 'That was after the 10 minutes, so it scored 0. Try again next week!', 'standings' => 'Standings', 'no_entries' => 'No results yet — be the first!',
    'score' => 'Score', 'time' => 'Seconds', 'history' => 'My results', 'no_history' => 'No tournaments played yet.', 'place' => 'Place {n}', 'own_only' => 'You see your own result.',
    // qcode
    'qcode_title' => 'Q-Code Quest', 'qcode_lead' => 'Program the robot to reach the flag. F = forward, L = turn left, R = turn right.',
    'qcode_loops' => 'Loops: 3F means F three times; 2(FR) repeats F R twice.', 'program' => 'Your program', 'run' => 'Run', 'par' => 'Three stars in {n} characters or fewer',
    'grid_alt' => 'Map: robot at start, flag at the goal, walls marked', 'cell_start' => 'start', 'cell_goal' => 'goal', 'cell_wall' => 'wall', 'cell_path' => 'path',
    'solved' => 'The robot reached the flag! {stars} of 3 stars.', 'crashed' => 'The robot hit a wall. Try a different route.', 'short' => 'The robot stopped before the flag. Add more steps.',
    'errors' => ['empty' => 'Type a program first.', 'too_long' => 'That program is too long.', 'bad_char' => 'Use only F, L, R, numbers and brackets.', 'no_loops' => 'Loops open in Sahel Skies — use F, L and R here.',
                 'unbalanced' => 'Check your numbers and brackets.', 'too_many_steps' => 'That makes too many steps.', 'locked' => 'Finish the level before first.'],
    'back_worlds' => 'All worlds', 'world_skill' => 'Skill: {skill}',
    // words
    'words_title' => 'Word tiles', 'words_lead' => 'Make words of 3 or more letters from today’s seven tiles. Use each tile once per word. Everyone gets the same tiles each day.',
    'tiles' => 'Today’s tiles', 'word' => 'Your word', 'try' => 'Try it', 'found' => 'Words you found', 'none_found' => 'None yet.', 'points' => '{n} points',
    'score_line' => '{points} of {max} points · {found} of {total} words', 'all_tiles' => 'Use all seven tiles for 10 points!',
    'w_ok' => '“{word}” — {n} points!', 'w_reasons' => ['short' => 'Words need 3 to 7 letters.', 'letters' => 'That word needs tiles you don’t have.', 'unknown' => 'That isn’t in our word list.', 'already' => 'You already found that one.'],
    'yesterday' => 'Yesterday’s words', 'points_rule' => '3 letters = 1 point, 4 = 2, 5 = 4, 6 = 6, all 7 = 10.',
    // qlang
    'qlang_title' => 'Q-Lang', 'qlang_lead' => 'Learn words in English, French, Yoruba, Igbo and Hausa. Eight questions a round.',
    'draft_note' => 'Draft: this deck is waiting for review by a native speaker.', 'cards' => '{n} words', 'best' => 'Best: {n} of 8', 'start_round' => 'Start a round',
    'round_result' => 'You got {right} of {total} right — {stars} of 3 stars.', 'right_answer' => 'Right answer: {answer}', 'check' => 'Check', 'question_n' => 'Question {n}',
    'speaking_note' => 'Listening and speaking practice will arrive with IQSkool’s own speech technology.', 'back_decks' => 'All decks', 'no_decks' => 'No decks for your age group yet.',
    // Word Grid (an original IQSkool board game)
    'wg_title' => 'Word Grid', 'wg_lead' => 'Build words across and down from your seven tiles, crossing the words already on the board. Every word you make must be a real word (3–7 letters), including words made sideways. Points are the letter values; using all seven tiles adds {bonus}. A game has {turns} turns.',
    'wg_new' => 'New practice game', 'wg_cup' => 'This week’s Cup board', 'wg_continue' => 'Continue', 'wg_board' => 'Board', 'wg_rack' => 'Your tiles',
    'wg_caption' => 'Word Grid board: rows 1 to 11 down the side, columns 1 to 11 across the top', 'wg_empty' => 'empty',
    'wg_word' => 'Word', 'wg_row' => 'Row (1–11)', 'wg_col' => 'Column (1–11)', 'wg_dir' => 'Direction', 'wg_across' => 'Across →', 'wg_down' => 'Down ↓',
    'wg_play' => 'Play word', 'wg_swap' => 'Swap all tiles (uses a turn)', 'wg_finish' => 'End game', 'wg_turn' => 'Turn {n} of {max}', 'wg_score' => 'Score: {n}',
    'wg_tiles_left' => '{n} tiles left in the bag', 'wg_values' => 'Letter values', 'wg_moves' => 'Moves', 'wg_swapped' => 'swapped tiles',
    'wg_ok' => '{words} — {n} points!', 'wg_swap_ok' => 'New tiles. Your turn is used.', 'wg_over' => 'Game over: {n} points.', 'wg_best' => 'Best score: {n}',
    'wg_cup_note' => 'Cup board: everyone in your age group gets the same tiles this week, and you get one go. Your score counts in the Weekly Challenge.',
    'wg_reasons' => ['format' => 'Type a word of 3 to 7 letters and choose across or down.', 'off_board' => 'That word would run off the board.', 'not_word' => 'That isn’t in our word list.',
        'clash' => 'A letter on the board doesn’t match your word.', 'no_tiles' => 'You don’t have the tiles for that word (and it must use at least one of yours).',
        'not_connected' => 'Your word must touch or cross a word already on the board.', 'extends' => 'Your word runs into letters before or after it — try the whole word.',
        'cross_word' => 'That would also make “{cross}”, which isn’t a word.', 'finished' => 'This game has finished.'],
    // Sqrabble (code name wordduel): IQSkool's own crossword-style tile word game (PL-072 English; PL-085 language packs:
    // English, French, Yorùbá, Hausa, Igbo, Naija Pidgin). IQSkool's own board and tile values.
    'wd_title' => 'Sqrabble', 'wd_language' => 'Language: {lang}', 'wd_lead' => 'Play the computer on the word board. Take turns to build words across and down from your seven tiles, crossing the words already there. Gold squares (2×W) double a word; blue squares (2×L) double a letter — but only for tiles you place this turn. Using all seven tiles adds {bonus}. A duel lasts {rounds} rounds; the higher score wins.',
    'wd_level' => 'Computer level', 'wd_levels' => ['easy' => 'Easy', 'medium' => 'Medium', 'hard' => 'Hard'], 'wd_new' => 'Start a new duel', 'wd_continue' => 'Continue your duel',
    'wd_record' => 'Your record: {won} won · {lost} lost · {drawn} drawn', 'wd_board' => 'Board', 'wd_you' => 'You: {n}', 'wd_cpu' => 'Computer: {n}', 'wd_round' => 'Round {n} of {max}',
    'wd_caption' => 'Sqrabble board: rows 1 to 11 down the side, columns 1 to 11 across the top. Bonus squares are marked 2×W (double word) and 2×L (double letter).',
    'wd_dw' => '2×W', 'wd_dl' => '2×L', 'wd_dw_long' => 'double word', 'wd_dl_long' => 'double letter',
    'wd_rack' => 'Your tiles', 'wd_cpu_tiles' => 'The computer has {n} tiles', 'wd_swap' => 'Swap all tiles (uses your turn)', 'wd_resign' => 'Resign', 'wd_resign_confirm' => 'Resign this duel? It counts as a loss.',
    'wd_ok' => '{words} — {n} points!', 'wd_swap_ok' => 'You swapped your tiles.', 'wd_cpu_play' => 'The computer played {word} for {n} points.', 'wd_cpu_swap' => 'The computer swapped its tiles.', 'wd_cpu_pass' => 'The computer passed.',
    'wd_over' => ['won' => 'You won {me} to {cpu}! Well played.', 'lost' => 'The computer won {cpu} to {me}. Try again!', 'draw' => 'A draw: {me} each.'],
    'wd_who' => ['me' => 'You', 'cpu' => 'Computer'], 'wd_swapped' => 'swapped tiles', 'wd_passed' => 'passed', 'wd_moves' => 'Moves',
    // PL-085: language packs (includes/games/sqrabble_functions.php)
    'wd_lang' => 'Language', 'wd_lang_lead' => 'Sqrabble is IQSkool’s own word board game, in six languages. Each language has its own tiles, letter values and word list.',
    'wd_beta' => 'beta', 'wd_beta_note' => 'Beta packs are starter word lists that native speakers are still reviewing; tell us a word that is missing or wrong.',
    'wd_special' => 'Letters with marks', 'wd_special_hint' => 'Tap a letter to add it to your word. Tone marks are not needed on tiles.',
    'wd_add_letter' => 'Add {letter}', 'wd_accents' => 'Accents are not needed: type É as E.',
    'wd_history' => 'Recent duels', 'wd_no_moves' => 'No moves yet: you go first.', 'wd_no_history' => 'No finished duels yet.', 'wd_vs' => '{me}–{cpu} vs {level}', 'wd_results' => ['won' => 'Won', 'lost' => 'Lost', 'draw' => 'Draw'],
    // The Weekly Challenge
    'cup_title' => 'Weekly Challenge', 'cup_my_title' => 'Your week so far', 'cup_lead' => 'MindGames’ weekly tournament for your age group. Three events count: the Q-Maths sprint, the Word Grid cup board and Chess puzzles you solve this week. The top three on Monday win gold, silver and bronze with bonus XP.',
    'cup_closes' => 'This week’s Cup closes {date} UTC', 'cup_events' => 'This week’s events', 'cup_my_points' => 'Your Cup points: {n}', 'cup_place' => 'You are {n} in your age group',
    'cup_event_sprint' => 'Q-Maths sprint', 'cup_event_sprint_lead' => '10 points for each right answer (one go, ten minutes).',
    'cup_event_wordgrid' => 'Word Grid cup board', 'cup_event_wordgrid_lead' => 'Your cup board score counts (up to {max}).', 'cup_play_board' => 'Play the cup board',
    'cup_event_puzzles' => 'Chess puzzles', 'cup_event_puzzles_lead' => '10 points for each puzzle solved this week (up to {max}).', 'cup_solve' => 'Solve puzzles',
    'cup_points' => 'Points', 'cup_standings' => 'Cup standings', 'cup_last_week' => 'Last week’s winners', 'cup_no_winners' => 'No winners yet — this could be you next week.',
    'cup_history' => 'My Cup results', 'cup_no_history' => 'No finished Cups yet.', 'cup_awards' => ['gold' => 'Gold', 'silver' => 'Silver', 'bronze' => 'Bronze'],
    'cup_award_title' => 'You won {award} in the Weekly Challenge!', 'cup_award_body' => 'Week {week}: well done — bonus XP added: {xp}.', 'cup_events_short' => 'Sprint {s} · Word Grid {w} · Puzzles {p}',
    // PL-082: MindGames Lab (Elite and Genius) and the IQ League tables (Elite and Genius)
    'lab_title' => 'MindGames Lab',
    'lab_lead' => 'Train through the MindGames curriculum level by level: Chess (7 professional and 5 extreme levels), the word-board game and the IQ Ninja belts, each with the practice that goes with it.',
    'lab_locked' => 'MindGames Lab is in the Elite and Genius plans.',
    'lab_see_curriculum' => 'See the MindGames curriculum',
    'lab_practise' => 'Practise',
    'league_locked' => 'IQ League tables are in the Elite and Genius plans. The Weekly Cup is open on every plan.',
    'league_cup' => 'Go to the Weekly Cup',
];
