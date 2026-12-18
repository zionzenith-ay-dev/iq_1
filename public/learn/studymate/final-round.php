<?php
/**
 * IQSkool — StudyMate Final Round (/learn/studymate/final-round?level=&subject=&term=, PL-080): the serious end-of-term
 * test in Practice. Two questions from every topic of one term of the subject diary, no hints, at most two attempts,
 * pass mark 70%. Opens once every lesson of the term has been read. Without a subject: the picker of subjects and terms.
 * Answers post to /handlers/studymate-final-submit. Roles: learner (Pro) · Step 1.2
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate/final-round', function (array $user): void {
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel"><p class="muted">' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $level = sm_learner_level($profile);
    dashboard_rail(sm_learner_rail($profile, $level));
    $s = sm_subject((string) ($_GET['level'] ?? ''), (string) ($_GET['subject'] ?? ''));
    $term = (int) ($_GET['term'] ?? 0);
    if ($s === null || $s['level'] !== $level || $term < 1 || $term > SM_DIARY_TERMS) {
        view('partials/sm-final-grid', ['profile' => $profile, 'level' => $level]);
        return;
    }
    $key = "$level/{$s['subject']}/$term";
    $result = $_SESSION['sm_final'][$key] ?? null;
    unset($_SESSION['sm_final'][$key]);
    $st = sm_final_status($profile, $level, $s, $term);
    $pro = learner_has_tier($profile['id'], 'pro');
    $attemptNo = $result ? (int) $result['attempt'] : count($st['attempts']) + 1;
    $items = $st['topics'] !== [] ? sm_final_items($st['topics'], max(1, min(SM_FINAL_ATTEMPTS, $attemptNo))) : [];
    $back = '/learn/studymate/final-round'; ?>
  <section class="fr-hero" aria-labelledby="fr-h">
    <p class="fr-tag"><?= icon('trophy') ?> <?= e(t('learner.final_tag')) ?></p>
    <h2 id="fr-h"><?= e(t('learner.final_title')) ?> · <?= e($s['title']) ?> · <?= e(t('learner.final_term', ['n' => $term])) ?></h2>
    <ul class="fr-rules">
      <?php foreach (array_keys(t_list('learner.final_rules')) as $ri): ?><li><?= icon('check') ?> <?= e(t("learner.final_rules.$ri", ['topics' => $st['total'], 'questions' => count($items), 'attempts' => SM_FINAL_ATTEMPTS, 'pass' => SM_FINAL_PASS])) ?></li><?php endforeach; ?>
    </ul>
    <?php if ($st['attempts'] !== []): ?>
      <p class="fr-hist"><strong><?= e(t('learner.final_attempts')) ?>:</strong>
        <?php foreach ($st['attempts'] as $a): ?><span class="fr-chip fr-chip--<?= (int) $a['passed'] ? 'pass' : 'fail' ?>"><?= e(t('learner.final_attempt_row', ['n' => $a['attempt_no'], 'pct' => $a['pct'], 'correct' => $a['correct'], 'total' => $a['total']])) ?></span><?php endforeach; ?></p>
    <?php endif; ?>
  </section>

  <?php if ($result): ?>
    <div class="alert alert--<?= $result['passed'] ? 'success' : 'warning' ?>" role="status"><strong><?= e(t($result['passed'] ? 'learner.final_result_pass' : 'learner.final_result_fail', ['correct' => $result['correct'], 'total' => $result['total'], 'pct' => $result['pct'], 'pass' => SM_FINAL_PASS])) ?></strong></div>
    <section class="panel" aria-labelledby="fr-topics-h"><h2 class="panel__title" id="fr-topics-h"><?= e(t('learner.final_by_topic')) ?></h2>
      <ul class="rail-track">
        <?php $byTopic = [];
        foreach ($result['results'] as $r) {
            $byTopic[$r['topic']] = [($byTopic[$r['topic']][0] ?? 0) + ($r['correct'] ? 1 : 0), ($byTopic[$r['topic']][1] ?? 0) + 1];
        }
        foreach ($st['topics'] as $tp): [$c, $n] = $byTopic[$tp['code']] ?? [0, 0]; $pct = $n ? (int) round(100 * $c / $n) : 0; ?>
          <li><span><a href="<?= e(sm_url('lesson', $level, $s['subject'], $tp['code'])) ?>"><?= e($tp['title']) ?></a><strong><?= $c ?>/<?= $n ?></strong></span><?= svg_meter($pct, $pct >= SM_FINAL_PASS ? 'mastery' : 'basic') ?></li>
        <?php endforeach; ?>
      </ul></section>
    <section class="panel"><?php foreach ($items as $n => $it): $res = $result['results'][$n] ?? null; ?>
      <fieldset class="quiz-q<?= $res ? ($res['correct'] ? ' is-correct' : ' is-wrong') : '' ?>" disabled><legend><?= e(($n + 1) . '. ' . $it['q']['q']) ?></legend>
        <?php foreach ($it['q']['options'] as $oi => $opt): ?><label class="check"><input type="radio" name="r<?= $n ?>"<?= $res && $res['given'] === $oi ? ' checked' : '' ?>><span><?= e($opt) ?></span></label><?php endforeach; ?>
        <p class="quiz-q__why"><strong><?= e(t($res && $res['correct'] ? 'learner.correct' : 'learner.not_quite')) ?>.</strong> <?= e(t('learner.explanation')) ?>: <?= e($it['q']['explain'] ?? '') ?></p></fieldset>
    <?php endforeach; ?><a class="btn btn--secondary" href="<?= e($back) ?>"><?= e(t('learner.final_back')) ?></a></section>

  <?php elseif (!$pro): ?>
    <section class="panel"><p class="alert alert--info"><?= e(t('learner.final_locked')) ?></p><a class="btn btn--secondary" href="<?= e($back) ?>"><?= e(t('learner.final_back')) ?></a></section>

  <?php elseif (!$st['open']): ?>
    <section class="panel"><p class="alert alert--info"><?= icon('lock') ?> <?= e(t('learner.final_not_open', ['read' => $st['read'], 'total' => $st['total']])) ?></p>
      <?= svg_meter($st['total'] ? (int) round(100 * $st['read'] / $st['total']) : 0, 'basic', t('learner.final_state_locked', ['read' => $st['read'], 'total' => $st['total']])) ?>
      <?php $next = null; $prog = sm_progress($profile['id'], $level, $s['subject']); foreach ($st['topics'] as $tp) { if (($prog[$tp['code']]['lesson_done_at'] ?? null) === null) { $next = $tp; break; } } ?>
      <div class="form-actions"><?php if ($next): ?><a class="btn btn--primary" href="<?= e(sm_url('lesson', $level, $s['subject'], $next['code'])) ?>"><?= e(t('learner.final_read_next')) ?>: <?= e($next['title']) ?></a><?php endif; ?>
        <a class="btn btn--ghost" href="<?= e($back) ?>"><?= e(t('learner.final_back')) ?></a></div></section>

  <?php elseif ($st['left'] <= 0): ?>
    <section class="panel"><p class="alert alert--<?= $st['passed'] ? 'success' : 'warning' ?>"><?= e(t($st['passed'] ? 'learner.final_already_passed' : 'learner.final_no_attempts')) ?></p><a class="btn btn--secondary" href="<?= e($back) ?>"><?= e(t('learner.final_back')) ?></a></section>

  <?php else: ?>
    <section class="panel" id="final">
      <form class="form" method="post" action="/handlers/studymate-final-submit"><?= csrf_field() ?>
        <input type="hidden" name="level" value="<?= e($level) ?>"><input type="hidden" name="subject" value="<?= e($s['subject']) ?>"><input type="hidden" name="term" value="<?= $term ?>">
        <?php foreach ($items as $n => $it): ?>
          <fieldset class="quiz-q"><legend><?= e(($n + 1) . '. ' . $it['q']['q']) ?> <small class="muted">· <?= e($it['topic']['title']) ?></small></legend>
            <?php foreach ($it['q']['options'] as $oi => $opt): ?><label class="check"><input type="radio" name="a[<?= $n ?>]" value="<?= $oi ?>" required><span><?= e($opt) ?></span></label><?php endforeach; ?>
          </fieldset>
        <?php endforeach; ?>
        <p class="alert alert--warning"><?= e(t('learner.final_warn', ['n' => $attemptNo, 'max' => SM_FINAL_ATTEMPTS])) ?></p>
        <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('learner.final_submit')) ?></button><a class="btn btn--ghost" href="<?= e($back) ?>"><?= e(t('learner.final_back')) ?></a></div>
      </form>
    </section>
  <?php endif; ?>
<?php });
