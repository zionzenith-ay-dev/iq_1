<?php
/** IQSkool — POST /handlers/olympiad-contest: start a contest (once), save answers, or finish and hand in. Roles: learner (Pro) · Step 3.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_login();
$profile = current_learner_profile();
$c = ol_contest((string) ($_POST['contest'] ?? ''));
if ($profile === null || $c === null || !learner_has_tier((string) $profile['id'], 'pro')) {
    redirect('/learn/olympiad');
}
$action = (string) ($_POST['action'] ?? '');
if ($action === 'start') {
    ol_start($profile, $c);
} else {
    $r = ol_save($profile, $c, (array) ($_POST['a'] ?? []), $action === 'finish');
    if ($r['ok'] && !$r['finished']) {
        flash('success', t('olympiad.saved'));
    }
}
redirect('/learn/olympiad/contest?id=' . rawurlencode((string) $c['id']));
