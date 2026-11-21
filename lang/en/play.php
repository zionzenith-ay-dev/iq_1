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
];
