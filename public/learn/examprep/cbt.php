<?php
/**
 * IQSkool — CBT simulator (/learn/examprep/cbt?session=&q=): one question at a time with a question navigator, flags and a
 * countdown to the server deadline. Every move saves the answer; time running out marks the mock with what was saved.
 * Works without JavaScript (the countdown is the only enhancement). Roles: learner (Pro) · Step 2.1
 * Spec: docs/ARCHITECTURE.md §8.3 · includes/examprep_functions.php ep_session(), ep_save_answer()
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/examprep/cbt', function (array $user): void {
    $profile = current_learner_profile();
    $s = $profile ? ep_session($profile, (string) ($_GET['session'] ?? '')) : null;
    if ($s === null) {
        echo '<section class="panel"><p class="alert alert--warning">' . e(t('examprep.not_found')) . '</p><a class="btn btn--secondary" href="/learn/examprep">' . e(t('examprep.hub_title')) . '</a></section>';
        return;
    }
    if ($s['status'] !== 'in_progress') {
        echo '<section class="panel"><p class="alert alert--success" role="status">' . e(t('examprep.closed')) . '</p><a class="btn btn--primary" href="/learn/examprep/report?session=' . e($s['id']) . '">' . e(t('examprep.view_report')) . '</a></section>';
        return;
    }
    $total = count($s['refs']);
    $pos = max(0, min($total - 1, (int) ($_GET['q'] ?? 0)));
    $item = ep_item($s['refs'][$pos]);
    $saved = $s['responses'][$pos] ?? null;
    $answered = count(array_filter($s['responses'], fn ($r) => $r['given'] !== null));
    $mins = intdiv($s['seconds_left'], 60);
    $secs = $s['seconds_left'] % 60; ?>
  <section class="panel cbt" id="cbt">
    <div class="cbt__bar"><p class="eyebrow"><?= e($s['exam']['name'] ?? $s['exam_code']) ?> · <?= e(t('examprep.answered', ['n' => $answered, 'total' => $total])) ?></p>
      <p class="cbt__timer" role="timer" aria-live="off"><?= e(t('examprep.time_left')) ?>: <strong data-countdown="<?= e($s['seconds_left']) ?>"><?= e(sprintf('%d:%02d', $mins, $secs)) ?></strong></p></div>
    <h2 class="panel__title"><?= e(t('examprep.cbt_title', ['exam' => $s['exam']['name'] ?? '', 'n' => $pos + 1, 'total' => $total])) ?></h2>
    <form class="form" method="post" action="/handlers/examprep-cbt-save" id="cbt-form"><?= csrf_field() ?>
      <input type="hidden" name="session" value="<?= e($s['id']) ?>"><input type="hidden" name="pos" value="<?= e($pos) ?>">
      <?php if ($item): ?>
      <fieldset class="quiz-q"><legend><?= e(($pos + 1) . '. ' . $item['q']['q']) ?> <small class="muted">(<?= e($item['subject']['title']) ?>)</small></legend>
        <?php foreach ($item['q']['options'] as $oi => $opt): ?>
          <label class="check"><input type="radio" name="a" value="<?= e($oi) ?>"<?= $saved !== null && $saved['given'] !== null && (int) $saved['given'] === $oi ? ' checked' : '' ?>><span><?= e($opt) ?></span></label>
        <?php endforeach; ?></fieldset>
      <?php endif; ?>
      <label class="check"><input type="checkbox" name="flag" value="1"<?= $saved && (int) $saved['flagged'] === 1 ? ' checked' : '' ?>><span><?= e(t('examprep.flag')) ?></span></label>
      <div class="form-actions">
        <?php if ($pos > 0): ?><button class="btn btn--secondary" type="submit" name="go" value="<?= e($pos - 1) ?>"><?= e(t('examprep.prev')) ?></button><?php endif; ?>
        <?php if ($pos < $total - 1): ?><button class="btn btn--primary" type="submit" name="go" value="<?= e($pos + 1) ?>"><?= e(t('examprep.next')) ?></button>
        <?php else: ?><button class="btn btn--primary" type="submit" name="go" value="<?= e($pos) ?>"><?= e(t('examprep.save')) ?></button><?php endif; ?>
      </div>
      <nav class="cbt__nav" aria-label="<?= e(t('examprep.navigator')) ?>"><p class="muted"><small><?= e(t('examprep.navigator')) ?></small></p>
        <?php for ($i = 0; $i < $total; $i++): $r = $s['responses'][$i] ?? null; $state = trim(($r && $r['given'] !== null ? t('examprep.nav_answered') : '') . ' ' . ($r && (int) $r['flagged'] === 1 ? t('examprep.nav_flagged') : '')); ?>
          <button class="cbt__num<?= $r && $r['given'] !== null ? ' is-answered' : '' ?><?= $r && (int) $r['flagged'] === 1 ? ' is-flagged' : '' ?>" type="submit" name="go" value="<?= e($i) ?>"<?= $i === $pos ? ' aria-current="step"' : '' ?>
            aria-label="<?= e(($i + 1) . ($state !== '' ? " ($state)" : '')) ?>"><?= e($i + 1) ?></button>
        <?php endfor; ?></nav>
      <div class="form-actions"><button class="btn btn--secondary" type="submit" name="submit" value="1" data-confirm="<?= e(t('examprep.submit_confirm')) ?>"><?= e(t('examprep.submit')) ?></button></div>
    </form>
  </section>
<?php });
