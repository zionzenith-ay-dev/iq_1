<?php
/** IQSkool — contest (/learn/olympiad/contest?id=…): secure mode — one attempt, server timer, answers saved and marked on the server; result with answers after finishing. Roles: learner · Step 3.1 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/olympiad/contest', function (array $user): void {
    $profile = current_learner_profile();
    $c = isset($_GET['id']) ? ol_contest((string) $_GET['id']) : null;
    $reg = $profile !== null && $c !== null ? ol_registration($profile, (string) $c['id']) : null;
    $back = '<p class="eyebrow"><a href="/learn/olympiad">' . e(t('olympiad.back')) . '</a></p>';
    if ($c === null || $reg === null || $c['division'] !== ($profile['band'] ?? null)) {
        echo '<section class="panel">' . $back . '<p>' . e(t('olympiad.not_open')) . '</p></section>';
        return;
    }
    $left = ol_seconds_left($c, $reg); ?>
  <section class="panel"><?= $back ?>
    <h2 class="panel__title"><?= icon('trophy') ?> <?= e($c['name']) ?></h2>
    <p class="muted"><strong><?= e(t('olympiad.secure_title')) ?>:</strong> <?= e(t('olympiad.secure_lead')) ?></p>
  </section>
  <?php if ($reg['finished_at'] !== null || ($left === 0)):
      if ($reg['finished_at'] === null) { ol_save($profile, $c, [], true); }
      $res = ol_my_result($profile, (string) $c['id']);
      $problems = ol_problems((string) $c['id'], true);
      $max = array_sum(array_column($problems, 'points'));
      $awards = (array) trans_raw('olympiad.awards'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('olympiad.result_title')) ?></h2>
    <?php if ($left === 0 && $reg['finished_at'] === null): ?><p class="alert alert--warning"><?= e(t('olympiad.time_up')) ?></p><?php endif; ?>
    <p><strong><?= e(t('olympiad.result_line', ['score' => (float) ($res['score'] ?? 0), 'max' => $max])) ?></strong>
      <?= $res && $res['rank_position'] ? ' ' . e(t('olympiad.rank', ['rank' => $res['rank_position'], 'n' => $res['participants']])) : '' ?>
      <?= $res && $res['award'] ? ' <span class="chip">' . e($awards[$res['award']] ?? $res['award']) . '</span>' : '' ?></p>
    <ol class="stack"><?php foreach ($problems as $p): $a = $res['answers'][$p['position']] ?? null; ?>
      <li class="ticket-msg"><p><strong><?= e($p['q']) ?></strong></p>
        <?php if ($p['kind'] === 'written'): ?>
        <p><span class="chip"><?= e($c['status'] === 'published' ? t('olympiad.written_marked', ['points' => (int) ($a['points'] ?? 0), 'max' => $p['points']]) : t('olympiad.written_waiting')) ?></span></p>
        <?php else: ?>
        <p><span class="chip"><?= e(t($a && $a['correct'] ? 'olympiad.right' : 'olympiad.wrong')) ?></span>
          <?= e(t('olympiad.correct_answer', ['answer' => $p['kind'] === 'mcq' ? (string) ($p['options'][(int) $p['answer']] ?? '') : (string) $p['answer']])) ?></p>
        <?php endif; ?>
        <?php if ($p['explain'] !== ''): ?><p class="muted"><?= e($p['explain']) ?></p><?php endif; ?></li>
    <?php endforeach; ?></ol>
  </section>
  <?php elseif ($left === null): ?>
  <section class="panel">
    <p><?= e(t('olympiad.minutes', ['n' => $c['minutes']])) ?> · <?= e(t('olympiad.problems', ['n' => count(ol_problems((string) $c['id']))])) ?></p>
    <form method="post" action="/handlers/olympiad-contest"><?= csrf_field() ?><input type="hidden" name="contest" value="<?= e($c['id']) ?>"><input type="hidden" name="action" value="start">
      <button class="btn btn--primary" type="submit"><?= e(t('olympiad.start')) ?></button></form>
  </section>
  <?php else: $saved = array_column(db_one_ol_answers($profile, (string) $c['id']), 'answer', 'position'); ?>
  <section class="panel">
    <p class="alert alert--warning" role="status"><?= e(t('olympiad.time_left', ['m' => (int) ceil($left / 60)])) ?> <strong data-contest-countdown="<?= e((string) $left) ?>"></strong></p>
    <form class="form" method="post" action="/handlers/olympiad-contest" data-contest-form><?= csrf_field() ?><input type="hidden" name="contest" value="<?= e($c['id']) ?>">
      <?php foreach (ol_problems((string) $c['id']) as $p): $pos = $p['position']; ?>
        <fieldset class="role-picker"><legend><?= e(t('olympiad.problem_n', ['n' => $pos])) ?> · <?= e(t('olympiad.points', ['n' => $p['points']])) ?>: <strong><?= e($p['q']) ?></strong></legend>
          <?php if ($p['kind'] === 'mcq'): foreach ($p['options'] as $i => $o): ?>
            <label class="role-option"><input type="radio" name="a[<?= $pos ?>]" value="<?= $i ?>"<?= (string) ($saved[$pos] ?? '') === (string) $i ? ' checked' : '' ?>><span><?= e((string) $o) ?></span></label>
          <?php endforeach; elseif ($p['kind'] === 'written'): ?>
            <div class="field"><label for="ol-<?= $pos ?>"><?= e(t('olympiad.your_working')) ?></label><textarea id="ol-<?= $pos ?>" name="a[<?= $pos ?>]" rows="6" maxlength="<?= e((string) OL_WRITTEN_MAX) ?>"><?= e((string) ($saved[$pos] ?? '')) ?></textarea>
              <p class="field__hint"><?= e(t('olympiad.written_hint')) ?></p></div>
          <?php else: ?>
            <div class="field"><label for="ol-<?= $pos ?>"><?= e(t('olympiad.your_answer')) ?></label><input id="ol-<?= $pos ?>" class="input-sm" name="a[<?= $pos ?>]" inputmode="decimal" value="<?= e((string) ($saved[$pos] ?? '')) ?>"></div>
          <?php endif; ?></fieldset>
      <?php endforeach; ?>
      <div class="form-actions"><button class="btn btn--secondary" type="submit" name="action" value="save"><?= e(t('olympiad.save')) ?></button>
        <button class="btn btn--primary" type="submit" name="action" value="finish"><?= e(t('olympiad.finish')) ?></button></div>
    </form>
  </section>
  <?php endif; ?>
<?php });
