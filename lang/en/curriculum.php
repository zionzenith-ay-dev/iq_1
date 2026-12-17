<?php
/**
 * IQSkool — copy for the Curriculum page (/curriculum, PL-081) and the admin Curriculum manager (/admin/curriculum).
 * The licensed word board game's name lives only in 'game_scrabble' and 'scrabble_tm' (licence assumed per PL-081).
 */
declare(strict_types=1);

return [
    'meta' => [
        'title' => 'Curriculum — every subject, topic by topic | IQSkool',
        'description' => 'See every StudyMate subject for your class, term by term and topic by topic, and the MindGames curricula for Chess, the classic word board game and IQ Ninja.',
    ],
    'eyebrow' => 'Curriculum',
    'title' => 'What your child learns, term by term',
    'lead' => 'Pick a class and a subject to see every topic in the order it is taught. MindGames have their own levels.',
    'tab_studymate' => 'StudyMate subjects',
    'tab_mindgames' => 'MindGames',
    'tabs' => 'Curriculum sections',
    'class' => 'Class',
    'subject' => 'Subject',
    'class_elementary_p1_2' => 'Primary 1–2', 'class_elementary_p3_4' => 'Primary 3–4', 'class_elementary_p5_6' => 'Primary 5–6',
    'class_middle_school' => 'Junior Secondary (JSS 1–3)', 'class_high_school' => 'Senior Secondary (SS 1–3)', 'class_a_level' => 'A-Level',
    'term' => 'Term {n}',
    'week' => 'Wk {n}',
    'topics_n' => '{n} topics',
    'terms_n' => '3 terms',
    'revision' => 'Revision week, then the end-of-term test',
    'exams' => 'Prepares for',
    'no_subjects' => 'No subjects are switched on for this class yet.',
    'no_topics' => 'No topics in this term.',
    'scope_note' => 'Junior Secondary, Senior Secondary and A-Level topics cover the whole category; your class teacher or tutor sets the pace for each year.',
    'start' => 'Start learning free',
    'see_prices' => 'See plans',
    'all_subjects' => 'All subjects at a glance',
    // MindGames
    'mg_lead' => 'Every MindGame has a level path. Learners move up one level at a time, with a coach review at each step.',
    'game_chess' => 'Chess',
    'game_scrabble' => 'Scrabble®',
    'game_iq_ninja' => 'IQ Ninja',
    'scrabble_tm' => 'Scrabble® is a trademark of its owners, used under licence. The IQ-Word game is separate and original.',
    'levels_n' => '{n} levels',
    'weeks' => '{n} weeks',
    'outcome' => 'By the end',
    'assessment' => 'How a level is passed',
    'olympiad_note' => 'The Weekly League and the annual Olympiad are competitions, not a curriculum: they run under strict rules and an officiating guide across all games.',
    'olympiad_link' => 'About the Olympiad',
    // Admin manager
    'admin_title' => 'Curriculum manager',
    'admin_lead' => 'Choose a class and a subject. Move a topic to another term, or hide it, without changing the reviewed lesson content. Switch whole subjects on or off for learners.',
    'admin_subjects' => 'Subjects for this class',
    'admin_on' => 'On', 'admin_off' => 'Off',
    'admin_turn_on' => 'Switch on', 'admin_turn_off' => 'Switch off',
    'admin_topic' => 'Topic', 'admin_term' => 'Term', 'admin_hide' => 'Hide',
    'admin_as_reviewed' => 'Term {n} (as reviewed)',
    'admin_moved' => 'Moved', 'admin_hidden' => 'Hidden',
    'admin_save' => 'Save topics',
    'admin_saved' => 'Curriculum saved.',
    'admin_subject_saved' => 'Subject updated.',
    'admin_mg' => 'MindGames curricula',
    'admin_mg_lead' => 'The MindGames level paths are reviewed content files (content/mindgames/curriculum/). Change them through the content review.',
    'admin_view_public' => 'View public page',
    'admin_error' => 'That could not be saved. Check the class and subject and try again.',
    'admin_off_note' => 'This subject is switched off: learners and the public page do not show it.',
];
