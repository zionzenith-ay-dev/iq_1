<?php
/** IQSkool — AI helper safety (/safeguarding/ai-review): safety events by category, recent events with the (scrubbed, pseudonymous) conversation, and learner feedback on answers. Roles: safeguarding · Step 3.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/safeguarding/ai-review', function (array $user): void {
    $conv = isset($_GET['conversation']) ? sg_ai_conversation((string) $_GET['conversation']) : null;
    $events = sg_ai_events(); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.ai.title')) ?></h2><p class="muted"><?= e(t('console.ai.lead')) ?></p>
    <h3><?= e(t('console.ai.summary')) ?></h3>
    <?php view('partials/table', ['caption' => t('console.ai.summary'), 'captionHidden' => true, 'empty' => t('console.ai.events_none'),
        'columns' => ['category' => t('console.ai.sum_cols.category'), 'action' => t('console.ai.sum_cols.action'), 'n' => [t('console.ai.sum_cols.n'), 'num']],
        'rows' => array_map(fn ($r) => ['category' => console_label('console.ai.categories', (string) $r['category']), 'action' => console_label('console.ai.actions', (string) $r['action']), 'n' => (int) $r['n']], sg_ai_summary())]); ?></section>
  <?php if ($conv !== null): ?>
  <section class="panel" id="conversation"><h2 class="panel__title"><?= e(t('console.ai.conversation')) ?> · <?= e(console_label('console.ai.features', (string) $conv['feature'])) ?></h2>
    <ul class="list-plain"><?php foreach ($conv['messages'] as $m): ?><li class="row-card row-card--block"><p><strong><?= e(console_label('console.ai.roles', (string) $m['role'])) ?></strong> <small class="muted"><?= e(format_date((string) $m['created_at'], 'j M Y H:i')) ?></small></p><p><?= e(mb_strimwidth((string) $m['body'], 0, 800, '…')) ?></p></li><?php endforeach; ?></ul>
    <p><a href="/safeguarding/ai-review"><?= e(t('console.back')) ?></a></p></section>
  <?php endif; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.ai.events')) ?></h2>
    <?php view('partials/table', ['caption' => t('console.ai.events'), 'captionHidden' => true, 'scroll' => true, 'empty' => t('console.ai.events_none'),
        'columns' => ['when' => t('console.ai.event_cols.when'), 'feature' => t('console.ai.event_cols.feature'), 'stage' => t('console.ai.event_cols.stage'), 'category' => t('console.ai.event_cols.category'), 'action' => t('console.ai.event_cols.action'), 'open' => t('console.ai.event_cols.open')],
        'rows' => array_map(fn ($ev) => ['when' => format_date((string) $ev['created_at'], 'j M Y H:i'), 'feature' => console_label('console.ai.features', (string) $ev['feature']), 'stage' => console_label('console.ai.stages', (string) $ev['stage']),
                                        'category' => console_label('console.ai.categories', (string) $ev['category']), 'action' => console_label('console.ai.actions', (string) $ev['action']),
                                        'open' => ['html' => '<a href="/safeguarding/ai-review?conversation=' . e($ev['conversation_id']) . '#conversation">' . e(t('console.view')) . '</a>']], $events)]); ?></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.ai.feedback')) ?></h2>
    <?php view('partials/table', ['caption' => t('console.ai.feedback'), 'captionHidden' => true, 'scroll' => true, 'empty' => t('console.ai.feedback_none'),
        'columns' => ['when' => t('console.ai.feedback_cols.when'), 'rating' => t('console.ai.feedback_cols.rating'), 'reason' => t('console.ai.feedback_cols.reason'), 'answer' => t('console.ai.feedback_cols.answer')],
        'rows' => array_map(fn ($f) => ['when' => format_date((string) $f['created_at']), 'rating' => t((int) $f['rating'] > 0 ? 'console.ai.up' : 'console.ai.down'), 'reason' => console_label('console.none', (string) $f['reason']),
                                       'answer' => mb_strimwidth((string) $f['body'], 0, 200, '…')], sg_ai_feedback())]); ?></section>
<?php });
