<?php
/** IQSkool — POST /handlers/tutor-subject-review: publish a tutor subject or request changes. Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('author', 'admin');
market_subject_review($user, (string) ($_POST['id'] ?? ''), ($_POST['decision'] ?? '') === 'approve', (string) ($_POST['note'] ?? ''));
flash('success', t('market.reviewed'));
redirect('/author/review');
