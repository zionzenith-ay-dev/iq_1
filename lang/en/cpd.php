<?php
/** IQSkool — English: EdNet courses and certificates. Spec: docs/content-guide.md */
declare(strict_types=1);

return [
    'title' => 'Courses', 'lead' => 'Short, practical courses for educators, parents, school leaders, children’s homes, special-needs carers and managers. Each lesson ends with a three-question check; finish every lesson to earn a verifiable certificate and CPD hours.',
    'audiences' => ['all' => 'All courses', 'educators' => 'Educators', 'parents' => 'Parents and carers', 'school_leaders' => 'School leaders',
                    'childrens_homes' => 'Children’s homes', 'special_needs' => 'Special needs (SEN)', 'management' => 'Effective management'],
    'hours' => '{n} CPD hours', 'modules' => '{n} lessons', 'coming_soon' => 'Coming soon', 'start' => 'Start course', 'continue' => 'Continue',
    // PL-075: the course list's layout
    'continue_title' => 'Continue learning', 'catalog_title' => 'All courses', 'search' => 'Search courses', 'search_hint' => 'Title or topic',
    'show' => 'Show', 'show_all' => 'All courses', 'show_mine' => 'In progress', 'show_available' => 'Not started', 'show_done' => 'Completed',
    'sort' => 'Sort by', 'sort_featured' => 'Recommended', 'sort_title' => 'Title A–Z', 'sort_hours' => 'Shortest first', 'sort_price' => 'Lowest price',
    'apply' => 'Show', 'clear' => 'Clear', 'count' => '{n} courses', 'none' => 'No courses match. Try another search.',
    'enrolled' => 'Enrolled', 'certificate' => 'Certificate', 'from' => 'From', 'for_3' => 'for 3 months',
    'view' => 'View course', 'preview' => 'Preview', 'review' => 'Review',
    'completed' => 'Completed', 'progress' => '{n}% complete', 'my_courses' => 'My courses', 'my_hours' => 'My CPD hours', 'my_certificates' => 'Certificates',
    'outcomes' => 'You will be able to', 'lessons' => 'Lessons', 'lesson' => 'Lesson {n}', 'minutes' => '{n} min', 'done' => 'Done', 'locked_hint' => 'Lessons can be taken in any order.',
    'enrolled' => 'You are enrolled. Start with lesson 1.', 'not_enrolled' => 'Enrol in the course first.', 'not_found' => 'Course not found.',
    'key_points' => 'Key points', 'activity' => 'Try this', 'reflection' => 'Reflect', 'check' => 'Quick check', 'check_lead' => 'Answer at least 2 of 3 correctly to complete this lesson.',
    'submit' => 'Check my answers', 'passed' => 'Well done — {correct} of {total} correct. Lesson complete.', 'failed' => '{correct} of {total} correct. Read the explanations and try again.',
    'correct' => 'Correct', 'incorrect' => 'Not quite', 'why' => 'Why', 'next' => 'Next lesson', 'back_course' => 'Back to course',
    'course_done' => 'Course complete! Your certificate is ready.', 'view_certificate' => 'View certificate',
    'certificate' => 'Certificate of completion', 'certifies' => 'This certifies that', 'has_completed' => 'has successfully completed',
    'issued' => 'Issued {date}', 'code' => 'Verification code', 'verify_at' => 'Verify at {url}', 'signed' => 'Digitally signed by IQSkool EdNet (Ed25519).',
    'verify_title' => 'Verify a certificate', 'verify_lead' => 'Enter the code printed on an IQSkool certificate (IQS-… for courses, OL-… for Olympiad).',
    'verify_code' => 'Certificate code', 'verify_submit' => 'Verify', 'verify_valid' => 'Valid certificate', 'verify_invalid' => 'This certificate is not valid',
    'verify_not_found' => 'No certificate found with that code. Check for typos.', 'reasons' => ['signature' => 'The signature does not match.', 'revoked' => 'It has been revoked.', 'expired' => 'It has expired.'],
    'holder' => 'Holder', 'credential' => 'Certificate', 'issued_on' => 'Issued', 'olympiad_award' => 'Award', 'olympiad_score' => 'Score', 'olympiad_rank' => 'Rank',
    'achievements' => 'Achievements', 'no_certificates' => 'No certificates yet. Finish a course to earn one.', 'browse' => 'Browse courses',
    'staff_title' => 'Staff courses', 'staff_lead' => 'Courses your teachers and staff are taking, and CPD hours logged.', 'staff_member' => 'Staff member',
    'in_progress' => 'In progress', 'none_enrolled' => 'Not enrolled in any course yet.', 'no_staff' => 'No staff found. Invite teachers to your school first.',
    'n_certificate' => 'Your certificate is ready',
];
