<?php
/**
 * IQSkool — POST /handlers/safeguarding-action: act on a safety report (triage, note, escalate, contact guardian, hide,
 * warn, restrict, suspend, refer, close), or withdraw a consent (action=revoke_consent). Roles: safeguarding · Step 0.10 · SG-11
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('safeguarding');
if (($_POST['action'] ?? '') === 'revoke_consent') {
    $r = sg_consent_revoke($staff, (string) ($_POST['consent'] ?? ''), (string) ($_POST['reason'] ?? ''));
    flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('safety.consent_revoked') : $r['error']);
    redirect('/safeguarding/consents?q=' . rawurlencode((string) ($_POST['q'] ?? '')));
}
$id = (string) ($_POST['report'] ?? '');
$r = sg_action($staff, $id, (string) ($_POST['action'] ?? ''), (string) ($_POST['notes'] ?? ''), (string) ($_POST['outcome'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('safety.action_saved') : $r['error']);
redirect('/safeguarding/reports?id=' . rawurlencode($id));
