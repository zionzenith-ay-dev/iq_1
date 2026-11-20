<?php
/** IQSkool — support desk (/support, ?id=… for one ticket): queue with first-response targets, conversation, reply or note, canned replies. Roles: support · Step 0.10 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/support', function (array $user): void {
    $kinds = (array) trans_raw('support.kinds');
    $statuses = (array) trans_raw('support.statuses');
    $t = isset($_GET['id']) ? sup_ticket((string) $_GET['id']) : null;
    if ($t !== null): ?>
  <section class="panel">
    <p><a href="/support">← <?= e(t('support.back')) ?></a></p>
    <h2 class="panel__title"><?= e($t['subject']) ?> <span class="chip"><?= e($statuses[$t['status']]) ?></span></h2>
    <p class="muted"><?= e($kinds[$t['kind']]) ?> · <?= e($t['name']) ?><?= $t['email'] ? ' · ' . e($t['email']) : '' ?><?= $t['organisation'] ? ' · ' . e($t['organisation']) : '' ?>
      · <?= e(format_date($t['created_at'], 'j M Y H:i')) ?> · <?= e(t('support.assignee')) ?>: <?= e((string) ($t['assignee'] ?? t('support.unassigned'))) ?></p>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= icon('message') ?> <?= e(t('support.conversation')) ?></h2>
    <div class="stack">
      <div class="ticket-msg"><p class="eyebrow"><?= e(t('support.customer')) ?> · <?= e(format_date($t['created_at'], 'j M H:i')) ?></p><p><?= nl2br(e($t['message'])) ?></p></div>
      <?php foreach ($t['messages'] as $m): ?>
        <div class="ticket-msg<?= $m['internal'] ? ' ticket-msg--internal' : '' ?>"><p class="eyebrow"><?= e($m['internal'] ? t('support.internal') : ($m['author_type'] === 'customer' ? t('support.customer') : (string) $m['author_name'])) ?> · <?= e(format_date($m['created_at'], 'j M H:i')) ?></p>
          <p><?= nl2br(e($m['body'])) ?></p></div>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('support.reply')) ?></h2>
    <form class="form" method="post" action="/handlers/support-reply"><?= csrf_field() ?><input type="hidden" name="ticket" value="<?= e($t['id']) ?>">
      <?php view('partials/field', ['name' => 'macro', 'label' => t('support.macro'), 'type' => 'select', 'errors' => [], 'old' => [],
          'options' => ['' => t('support.macro_none')] + array_combine(SUP_MACROS, array_map(fn ($k) => mb_strimwidth(t('support.macros.' . $k), 0, 70, '…'), SUP_MACROS))]); ?>
      <?php view('partials/field', ['name' => 'body', 'label' => t('support.body'), 'type' => 'textarea', 'errors' => [], 'old' => []]); ?>
      <label class="check"><input type="checkbox" name="internal" value="1"> <?= e(t('support.note_only')) ?></label>
      <?php view('partials/field', ['name' => 'status', 'label' => t('support.set_status'), 'type' => 'select', 'errors' => [], 'old' => ['status' => 'pending'],
          'options' => ['open' => $statuses['open'], 'pending' => $statuses['pending'], 'closed' => $statuses['closed']]]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('support.send')) ?></button>
    </form>
  </section>
    <?php return; endif;
    $filters = ['status' => (string) ($_GET['status'] ?? ''), 'kind' => (string) ($_GET['kind'] ?? '')];
    $rows = sup_queue($filters); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('inbox') ?> <?= e(t('support.desk_title')) ?></h2>
    <p class="muted"><?= e(t('support.desk_lead')) ?></p>
    <form class="inline-form" method="get" action="/support">
      <?php view('partials/field', ['name' => 'status', 'label' => t('support.status'), 'type' => 'select', 'errors' => [], 'old' => $filters, 'options' => ['' => t('support.not_closed'), 'all' => t('support.all')] + $statuses]); ?>
      <?php view('partials/field', ['name' => 'kind', 'label' => t('support.kind'), 'type' => 'select', 'errors' => [], 'old' => $filters, 'options' => ['' => t('support.all')] + $kinds]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('support.filter')) ?></button>
    </form>
  </section>
  <section class="panel">
    <?php if ($rows === []): ?><p class="muted"><?= e(t('support.no_tickets')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($rows as $r): ?>
      <li class="row-card<?= $r['overdue'] ? ' sg-row--high' : '' ?>"><span><span class="chip"><?= e($kinds[$r['kind']]) ?></span> <strong><?= e($r['subject']) ?></strong>
        <br><small class="muted"><?= e($r['name']) ?> · <?= e($statuses[$r['status']]) ?> · <?= e(t('support.waiting')) ?> <?= e(t('support.hours', ['n' => $r['hours_waiting']])) ?><?= $r['overdue'] ? ' · ' . e(t('support.overdue')) : '' ?>
          <?= $r['assignee'] ? ' · ' . e($r['assignee']) : '' ?></small></span>
        <a href="/support?id=<?= e($r['id']) ?>"><?= e(t('support.open')) ?><span class="visually-hidden"> — <?= e($r['subject']) ?></span></a></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
<?php });
