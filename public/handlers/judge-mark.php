<?php
/**
 * IQSkool — POST /handlers/judge-mark: mark a written answer (action=mark), review an integrity flag (action=flag),
 * publish results (action=publish, head judge) or decide an appeal (action=appeal, head judge). Roles: judge · Step 3.1
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('judge');
$contest = (string) ($_POST['contest'] ?? '');
$paperUrl = '/judge/marking?contest=' . rawurlencode($contest) . '&paper=' . rawurlencode((string) ($_POST['paper'] ?? ''));
switch ((string) ($_POST['action'] ?? '')) {
    case 'mark':
        $r = ol_mark_save($user, $contest, (string) ($_POST['paper'] ?? ''), (int) ($_POST['position'] ?? 0), (float) ($_POST['points'] ?? -1), (string) ($_POST['comment'] ?? ''));
        flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('olympiad.jd_marked') : $r['error']);
        redirect($paperUrl . '#pr-' . (int) ($_POST['position'] ?? 0));
        // no break
    case 'flag':
        $ok = ol_flag_review($user, (string) ($_POST['flag'] ?? ''), (string) ($_POST['outcome'] ?? ''));
        flash($ok ? 'success' : 'error', t($ok ? 'olympiad.jd_flag_done' : 'olympiad.jd_err_paper'));
        redirect($paperUrl);
        // no break
    case 'publish':
        $r = ol_publish($user, $contest);
        flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('olympiad.jd_published') : $r['error']);
        redirect('/judge/papers?contest=' . rawurlencode($contest));
        // no break
    case 'appeal':
        $points = trim((string) ($_POST['points'] ?? ''));
        $r = ol_appeal_decide($user, (string) ($_POST['appeal'] ?? ''), ($_POST['decision'] ?? '') === 'uphold', (string) ($_POST['note'] ?? ''), $points === '' ? null : (float) $points);
        flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('olympiad.ap_decided') : $r['error']);
        redirect('/judge/appeals');
        // no break
    default:
        redirect('/judge');
}
