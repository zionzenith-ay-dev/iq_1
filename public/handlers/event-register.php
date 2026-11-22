<?php
/** IQSkool — POST /handlers/event-register: take or give up a place at an EdNet event. Roles: teacher · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher');
$cancel = ($_POST['action'] ?? '') === 'cancel';
$r = connect_event_register($user, (string) ($_POST['event'] ?? ''), $cancel);
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t($cancel ? 'teach.ev_cancelled' : 'teach.ev_done') : $r['error']);
redirect('/teach/events');
