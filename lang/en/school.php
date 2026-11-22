<?php
/** IQSkool — school and club dashboard copy: the home overview (step 0.8), classes, staff and roster import (step 1.7), seats, billing, reports and data (step 2.5). */
declare(strict_types=1);

return [
    'home_title' => 'Your school', 'home_lead' => 'Classes, learners and staff at a glance, with the tools you use most.',
    'no_org' => 'You aren’t an administrator of a school or club yet. Register your school, or ask its administrator to invite you.',
    'verified' => 'Verified', 'unverified' => 'Waiting for IQSkool to verify — you can set up classes now; seats can be bought once verified.',
    'classes' => 'Classes', 'learners' => 'Learners in classes', 'teachers' => 'Staff', 'assignments' => 'Open assignments', 'cycles' => 'Open appraisal cycles',
    'staff_title' => 'Staff', 'staff_none' => 'No staff yet.', 'role_teacher' => 'Teacher', 'role_school_admin' => 'Administrator', 'role_appraiser' => 'Appraiser',
    'role_owner' => 'Owner', 'role_guardian' => 'Guardian', 'role_tutor' => 'Tutor',
    'q_classes' => 'Classes and codes', 'q_assignments' => 'Assignments', 'q_cycles' => 'Appraisal cycles', 'q_cpd' => 'Staff training', 'q_resources' => 'Resources',
    'err_not_admin' => 'Only an administrator of this school can do that.', 'choose_school' => 'School',

    // Classes (/school/classes)
    'cl_title' => 'Classes', 'cl_lead' => 'Every class in your school, who teaches it and its join code. Teachers can also create classes from their own dashboard.',
    'cl_none' => 'No classes yet. Create one here, or import a roster.', 'cl_teachers' => 'Teachers: {names}', 'cl_no_teacher' => 'No teacher yet',
    'cl_learners' => '{n} learners', 'cl_code' => 'Code {code}', 'cl_open' => 'Open', 'cl_archive' => 'Archive', 'cl_archive_confirm' => 'Archive this class? Its code stops working; learners keep their progress.',
    'cl_archived' => 'Class archived.', 'cl_new' => 'New class', 'cl_name' => 'Class name', 'cl_level' => 'StudyMate level', 'cl_level_none' => 'Not set', 'cl_create' => 'Create class',
    'cl_created' => 'Class created.',

    // Staff (/school/teachers)
    'st_title' => 'Staff', 'st_lead' => 'Teachers, administrators and appraisers. Invite staff by email; they accept after signing in with that address.',
    'st_classes' => '{n} classes', 'st_remove' => 'Remove', 'st_remove_confirm' => 'Remove this role from the school?', 'st_removed' => 'Removed.',
    'st_remove_failed' => 'That role can’t be removed (a school needs at least one other administrator).',
    'st_invite' => 'Invite staff', 'st_email' => 'Email address', 'st_role' => 'Role', 'st_send' => 'Send invitation', 'st_sent' => 'Invitation sent.',
    'st_pending' => 'Invitations waiting', 'st_pending_none' => 'No invitations waiting.', 'st_expires' => 'until {date}', 'st_cancel' => 'Withdraw', 'st_cancelled' => 'Invitation withdrawn.',
    'err_already_staff' => 'This person already has that role in your school.',
    'inv_title' => 'Invitations for you', 'inv_row' => '{inviter} invited you to {school} as {role}.', 'inv_accept' => 'Accept', 'inv_decline' => 'Decline',
    'inv_accepted' => 'Welcome to {school}.', 'inv_declined' => 'Invitation declined.', 'inv_missing' => 'That invitation is no longer open.',

    // Roster import (/school/roster-import)
    'ri_title' => 'Import a class roster', 'ri_lead' => 'Upload a CSV file with one learner per line. Each learner gets a picture password for class sign-in; print the sheet afterwards and hand each child their pictures. The school records consent as the parents’ agent, as when adding one learner.',
    'ri_format' => 'Columns: first_name, birth_year, birth_month, class. A class that doesn’t exist yet is created.', 'ri_example' => 'Example',
    'ri_file' => 'CSV file', 'ri_upload' => 'Import learners', 'ri_empty' => 'The file is empty.', 'ri_missing_column' => 'The file needs a "{column}" column.',
    'ri_too_many' => 'Only the first {n} learners were read. Split larger rosters into several files.', 'ri_no_class' => 'no class given',
    'ri_row' => 'Line {line}: {error}', 'ri_bad_file' => 'Choose a CSV file smaller than 1 MB.',
    'ri_done' => '{added} learners added.', 'ri_failed_title' => 'Not imported', 'ri_sheet' => 'Picture passwords to hand out', 'ri_sheet_note' => 'Shown once. Print this page now; the pictures are not stored anywhere you can read them again.',
    'ri_print' => 'Print', 'ri_th_name' => 'Learner', 'ri_th_class' => 'Class', 'ri_th_pictures' => 'Pictures (in order)',
];
