<?php
/**
 * IQSkool — copy for My Studybox (/learn/studybox, PL-080): planner + schedule, reminders and tracker; My Diary;
 * Capacity Builder; Study Forum; and the roadmap.
 */
declare(strict_types=1);

return [
    'title' => 'My Studybox',
    'hero_tag' => 'Your study space',
    'hero_line' => 'Plan your week, keep your diary, grow your talents and learn together.',
    'week_done' => '{done} of {planned} planned minutes done this week',
    'tabs' => ['planner' => 'Planner', 'diary' => 'My Diary', 'capacity' => 'Capacity Builder', 'forum' => 'Study Forum', 'roadmap' => 'Roadmap'],
    'box_label' => 'My Studybox', 'box_label_n' => 'My Studybox, {n} waiting for you', 'box_lead' => 'Planner, diary, capacity, forum and roadmap', 'box_item_n' => '{n} waiting',
    'tab_icons' => ['planner' => 'calendar', 'diary' => 'edit', 'capacity' => 'trophy', 'forum' => 'message', 'roadmap' => 'map'],

    // Planner
    'planner_title' => 'This week',
    'prev_week' => 'Previous week', 'next_week' => 'Next week', 'this_week' => 'This week',
    'today' => 'Today',
    'nothing_planned' => 'Nothing planned.',
    'add_title' => 'Plan a study session',
    'f_title' => 'What will you do?', 'f_title_ph' => 'e.g. Practise fractions, read chapter 3',
    'f_subject' => 'Subject', 'f_no_subject' => 'Any subject',
    'f_mode' => 'Study mode', 'f_date' => 'Day', 'f_time' => 'Start time (optional)', 'f_minutes' => 'Minutes',
    'f_remind' => 'Reminder', 'remind' => ['' => 'No reminder', '0' => 'At the start', '10' => '10 minutes before', '30' => '30 minutes before', '60' => '1 hour before', '1440' => 'The day before'],
    'add' => 'Add to my plan',
    'mark_done' => 'Done', 'mark_skip' => 'Skip', 'undo' => 'Undo', 'delete' => 'Remove',
    'status' => ['planned' => 'Planned', 'done' => 'Done', 'skipped' => 'Skipped'],
    'minutes_n' => '{n} min',
    'tracker_title' => 'Study tracker',
    'tracker_help' => 'Planned and done minutes this week, by study mode.',
    'tracker_row' => '{done} of {planned} min',
    'reminders_title' => 'Reminders',
    'reminders_none' => 'No reminders in the next 24 hours.',
    'reminder_at' => '{time} · {date}',
    'modes_title' => 'Study modes',
    'modes' => [
        'learn' => ['name' => 'Learn', 'hint' => 'Lessons and new topics'],
        'play' => ['name' => 'Play', 'hint' => 'Learning games and puzzles'],
        'create' => ['name' => 'Create', 'hint' => 'Draw, build, write or make'],
        'explore' => ['name' => 'Explore', 'hint' => 'Nature, questions and experiments'],
        'read' => ['name' => 'Read', 'hint' => 'Books and stories'],
        'formal' => ['name' => 'Formal', 'hint' => 'School work, lessons, homework'],
        'informal' => ['name' => 'Informal', 'hint' => 'Your own reading, videos, documentaries'],
        'cognitive' => ['name' => 'Cognitive', 'hint' => 'Problem solving, past questions, reasoning'],
        'associative' => ['name' => 'Associative', 'hint' => 'Mind maps, linking ideas, teaching a friend, study groups'],
        'exam' => ['name' => 'Exam practice', 'hint' => 'Timed papers and mocks'],
        'research' => ['name' => 'Research', 'hint' => 'Projects and going deeper'],
    ],

    // Diary
    'diary_title' => 'My Diary',
    'diary_lead' => 'Write down what you aim for, what is hard, the moments you are proud of and your targets.',
    'kinds' => [
        'objective' => ['name' => 'Objectives', 'one' => 'Objective', 'hint' => 'What I want to learn or understand', 'icon' => 'target'],
        'challenge' => ['name' => 'Challenges', 'one' => 'Challenge', 'hint' => 'What I find hard, and what I will try', 'icon' => 'alert'],
        'moment' => ['name' => 'Special study moments', 'one' => 'Special moment', 'hint' => 'Something I am proud of', 'icon' => 'star'],
        'target' => ['name' => 'Targets', 'one' => 'Target', 'hint' => 'A goal with a date, like a score or a book', 'icon' => 'flag'],
    ],
    'f_kind' => 'Type', 'f_body' => 'Write it here', 'f_entry_date' => 'Date',
    'diary_add' => 'Save to my diary',
    'diary_none' => 'Nothing here yet.',
    'achieved' => 'Achieved', 'mark_achieved' => 'Mark achieved', 'not_achieved' => 'Not yet',

    // Capacity Builder
    'capacity_title' => 'Capacity Builder',
    'capacity_lead' => 'Grow beyond the syllabus: your skills, talents, hobbies and projects, each with the next step.',
    'cap_kinds' => [
        'skill' => ['name' => 'Skills', 'one' => 'Skill', 'hint' => 'Typing, public speaking, coding…', 'icon' => 'tool'],
        'talent' => ['name' => 'Talents', 'one' => 'Talent', 'hint' => 'Music, art, sport, writing…', 'icon' => 'sparkle'],
        'hobby' => ['name' => 'Hobbies', 'one' => 'Hobby', 'hint' => 'Chess, reading, gardening…', 'icon' => 'heart'],
        'project' => ['name' => 'Projects', 'one' => 'Project', 'hint' => 'A science fair entry, a website, a club…', 'icon' => 'kanban'],
    ],
    'f_cap_title' => 'Name', 'f_notes' => 'Notes (optional)', 'f_next' => 'Next step', 'f_progress' => 'Progress',
    'cap_add' => 'Add', 'cap_save' => 'Update', 'cap_none' => 'Add your first one.',
    'cap_next' => 'Next: {step}',

    // Forum
    'forum_title' => 'Study Forum',
    'forum_lead' => 'Ask and answer study questions with learners in {level}.',
    'forum_rules' => 'Every post is checked by a moderator before others see it. Use your first name only, be kind, and never share links, emails, phone numbers or where you live.',
    'forum_filter' => 'Subject', 'forum_show' => 'Show', 'forum_all' => 'All subjects',
    'forum_ask' => 'Ask a question', 'forum_ask_ph' => 'What are you stuck on? Say what you tried.',
    'forum_post' => 'Send to the moderator',
    'forum_reply' => 'Answer', 'forum_reply_ph' => 'Explain how you would solve it.',
    'forum_pending' => 'Waiting for a moderator',
    'forum_none' => 'No questions yet. Ask the first one!',
    'forum_answers' => '{n} answers',
    'forum_sent' => 'Thanks! A moderator checks your post before others can see it.',

    // Roadmap
    'roadmap_title' => 'Roadmap',
    'roadmap_lead' => 'Your weekly study path: the next topics in each subject, with gaps from your mocks and gap checks added.',
    'roadmap_open' => 'Open my roadmap',

    'saved' => 'Saved.',
    'err_title' => 'Give it a short name (2 to 160 characters).',
    'err_mode' => 'Choose a study mode.',
    'err_date' => 'Choose a day from last week to four months ahead.',
    'err_time' => 'Use a time like 16:30.',
    'err_minutes' => 'Choose 5 to 600 minutes.',
    'err_remind' => 'Choose a reminder from the list.',
    'err_kind' => 'Choose a type.',
    'err_body' => 'Write between a few words and {max} characters.',
    'err_full' => 'You have 40 items — remove one first.',
    'err_contact' => 'Please don’t share links, emails or phone numbers.',
    'err_thread' => 'That question is not open for answers.',
    'err_daily' => 'You can post {n} times a day. Try again tomorrow.',
];
