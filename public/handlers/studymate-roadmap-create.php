<?php
/** IQSkool — POST /handlers/studymate-roadmap-create: make (or restart) a subject roadmap from its first topic, or for one Elementary class group. Roles: learner · Step 1.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_role('learner');
[$level, $subject] = array_pad(explode('/', (string) ($_POST['subject'] ?? ''), 2), 2, '');
$r = sm_roadmap_create(current_learner_profile(), $level, $subject, (string) ($_POST['stage'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('learner.roadmap_made') : $r['error']);
redirect('/learn/studymate/roadmap');
