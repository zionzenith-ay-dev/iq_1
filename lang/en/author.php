<?php
/** IQSkool — English: authoring studio (step 1.1). Spec: docs/content-guide.md */
declare(strict_types=1);

return [
    'home_title' => 'Authoring studio', 'home_lead' => 'Write lessons, practice questions and labs. A second author reviews everything before learners see it.',
    'stat_drafts' => 'My drafts', 'stat_in_review' => 'Waiting for review', 'stat_published' => 'Published', 'stat_to_review' => 'For me to review',
    'to_review' => 'Waiting for your review', 'nothing_to_review' => 'Nothing to review.', 'my_work' => 'My drafts and feedback', 'no_drafts' => 'No drafts. Start a lesson or a question.',
    'review_note' => 'Reviewer’s note', 'open' => 'Open', 'new_lesson' => 'New lesson', 'new_item' => 'New question', 'new_lab' => 'New lab',
    'kind_lesson' => 'Lesson', 'kind_item' => 'Question', 'kind_lab' => 'Lab',
    'statuses' => ['draft' => 'Draft', 'review' => 'In review', 'published' => 'Published', 'retired' => 'Retired'],
    'subject' => 'Subject', 'topic' => 'Topic', 'title' => 'Title', 'status' => 'Status', 'author' => 'Author', 'updated' => 'Updated', 'any' => 'Any', 'filter' => 'Filter', 'save' => 'Save draft',
    'submit' => 'Send for review', 'approve' => 'Approve and publish', 'changes' => 'Ask for changes', 'retire' => 'Retire', 'note' => 'Note for the author (needed to ask for changes)',
    'back' => 'Back', 'version' => 'Version {n}', 'live_version' => 'Learners see version {n}', 'not_live' => 'Not live yet', 'preview' => 'Preview',
    // lessons
    'lessons_title' => 'Lessons', 'lessons_lead' => 'One lesson per StudyMate topic. When it is published it replaces the topic’s lesson; with published questions an outline topic becomes live.',
    'lesson_text' => 'Lesson text', 'lesson_text_hint' => 'Start with an introduction. Start each section with "## " and its heading on its own line; leave a blank line between paragraphs.',
    'low_data' => 'Low-data version (a short text summary for slow connections, optional)', 'no_lessons' => 'No studio lessons yet.',
    // items
    'items_title' => 'Questions', 'items_lead' => 'Multiple-choice practice questions for a topic. Every question needs a hint and an explanation. Published questions join the topic’s practice.',
    'question' => 'Question', 'option' => 'Option {n}', 'answer' => 'Which option is right?', 'hint' => 'Hint (a nudge, not the answer)', 'explain' => 'Explanation (why the answer is right)',
    'skill' => 'Skill (optional)', 'no_skill' => 'No skill', 'no_items' => 'No studio questions yet.',
    // labs
    'labs_title' => 'Labs', 'labs_lead' => 'Configure one of IQSkool’s interactive lab engines for a level. Published labs appear on the learner’s Labs page.',
    'engine' => 'Lab engine', 'engines' => ['fraction_bars' => 'Fraction bars', 'number_line' => 'Number line', 'graph_plot' => 'Straight-line graph', 'balance' => 'Balance (equations)', 'circuit' => 'Simple circuit'],
    'level' => 'Level', 'summary' => 'Summary', 'instructions' => 'Instructions for the learner', 'settings' => 'Engine settings', 'slug' => 'Address name (a-z, 0-9, -)', 'no_labs' => 'No labs yet.',
    'config_keys' => ['parts' => 'Parts in each bar', 'target_num' => 'Target numerator', 'target_den' => 'Target denominator', 'min' => 'Smallest number', 'max' => 'Largest number',
                      'target' => 'Number to find', 'm' => 'Gradient (m)', 'c' => 'Intercept (c)', 'range' => 'Axis range', 'left' => 'Weight on the left', 'unknown_side' => 'Unknown on side (left or right)',
                      'answer' => 'Correct answer', 'cells' => 'Cells', 'bulbs' => 'Bulbs', 'series' => 'Series (1) or parallel (0)'],
    // skills
    'skills_title' => 'Skill graph', 'skills_lead' => 'Skills for a subject and what each needs first. Links that would go round in a circle are refused.',
    'choose_subject' => 'Choose a subject', 'show' => 'Show', 'code' => 'Code (e.g. MATH.FRAC.ADD)', 'description' => 'Description', 'needs' => 'Needs first', 'add_skill' => 'Add skill',
    'add_prereq' => 'Add a prerequisite', 'link' => 'Link', 'unlink' => 'Remove', 'no_skills' => 'No skills for this subject yet.', 'skill_saved' => 'Skill added.', 'linked' => 'Prerequisite added.', 'unlinked' => 'Prerequisite removed.',
    // levels
    'levels_title' => 'Levels and subjects', 'levels_lead' => 'StudyMate levels with their subjects, how many topics each has, and how much is complete (reviewed content plus published studio work).',
    'classes' => 'Classes', 'ages' => 'Ages', 'topics' => 'Topics', 'complete' => 'With lessons and practice', 'studio' => 'Studio lessons / questions',
    // courses
    'courses_title' => 'TechKids courses', 'courses_lead' => 'Catalogue details for each course. Modules and projects are reviewed content (content/techkids).',
    'modules' => 'Modules', 'tier' => 'Plan', 'min_age' => 'Youngest age', 'max_age' => 'Oldest age', 'course_statuses' => ['draft' => 'Draft', 'published' => 'Published', 'retired' => 'Retired'], 'edit' => 'Edit',
    // ebooks
    'ebooks_title' => 'eBooks and workbooks', 'ebooks_lead' => 'Draft IQSkool eBooks and workbooks for the Resource Hub. An admin reviews safety and privacy and publishes them. Your share of sales shows on Earnings.',
    'no_ebooks' => 'No eBooks yet.', 'new_ebook' => 'New eBook or workbook', 'ebook_submitted' => 'Sent to the admins for review.',
    // ednet
    'ednet_title' => 'EdNet course builder', 'ednet_lead' => 'Start CPD courses for educators, parents and school leaders. An admin publishes a course when its modules are written and reviewed.',
    'new_course' => 'New CPD course', 'category' => 'Category (e.g. ed-productivity)', 'audience' => 'For', 'hours' => 'CPD hours', 'modules_count' => 'Planned modules',
    'audiences' => ['educators' => 'Educators', 'parents' => 'Parents', 'school_leaders' => 'School leaders', 'childrens_homes' => 'Children’s homes', 'special_needs' => 'Special needs', 'management' => 'Management'],
    // earnings
    'earnings_title' => 'Earnings', 'earnings_lead' => 'Sales of your eBooks and workbooks, your share, tutor-subject royalties and payouts.', 'sales' => 'Sales', 'item' => 'Item', 'sold' => 'Sold', 'gross' => 'Sales value',
    'your_share' => 'Your share ({pct}%)', 'royalties' => 'Tutor-subject royalties', 'period' => 'Month', 'learners' => 'Learners', 'amount' => 'Amount', 'payouts' => 'Payouts', 'none' => 'Nothing yet.',
    // results
    'saved' => 'Draft saved.', 'submitted' => 'Sent for review.', 'reviewed' => 'Review recorded.', 'retired_ok' => 'Retired.', 'submit_failed' => 'Only the author can send their own draft for review.',
    'n_published' => 'Published: {title}', 'n_changes' => 'Changes requested: {title}',
    'err_title' => 'Give it a title (at least 3 characters).', 'err_intro' => 'Start with an introduction of at least one sentence.', 'err_sections' => 'Add at least one section starting with "## ".',
    'err_topic' => 'Choose from the list.', 'err_topic_taken' => 'That topic already has a studio lesson — edit it instead.', 'err_missing' => 'That no longer exists.',
    'err_in_review' => 'It is waiting for review; ask for it back before editing.', 'err_question' => 'Write the question.', 'err_options' => 'Give 2–5 different options.',
    'err_answer' => 'Choose the right option.', 'err_hint' => 'Add a hint.', 'err_explain' => 'Add an explanation.', 'err_engine' => 'Choose a lab engine.', 'err_instructions' => 'Tell the learner what to do.',
    'err_own_review' => 'A second author must review your work.', 'err_note' => 'Write a note so the author knows what to change.', 'err_review_state' => 'That step isn’t available any more.',
    'err_skill_code' => 'Use capitals, numbers, dots and underscores (e.g. MATH.FRAC.ADD).', 'err_skill_taken' => 'That code is already used in this subject.',
    'err_link' => 'Choose two different skills from the same subject.', 'err_cycle' => 'That would make a circle: the other skill already needs this one.',
    'err_summary' => 'Write a summary of 20–400 characters.', 'err_hours' => 'CPD hours must be between 0.5 and 60.', 'err_modules' => 'Plan between 1 and 20 modules.',
    'err_course_live' => 'Only draft and coming-soon courses can be edited here.',
];
