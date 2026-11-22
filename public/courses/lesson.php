<?php
/** IQSkool — course lesson (/courses/lesson?slug=…&m=N): content, activity, reflection, practicum (what you did) and a three-question check. Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/courses/lesson', function (array $user): void {
    $c = cpd_course((string) ($_GET['slug'] ?? ''));
    $i = (int) ($_GET['m'] ?? 0);
    $e = $c ? cpd_enrollment($user['id'], $c['id']) : null;
    $m = $c['modules'][$i] ?? null;
    if ($c !== null && $e !== null && course_access_until($user['id'], $c['slug']) === null) {
        $e = null;   // access ended: show the course page with booking options
    }
    if ($c === null || $m === null || $e === null) {
        echo '<section class="panel"><p>' . e(t($c === null || $m === null ? 'cpd.not_found' : 'cpd.not_enrolled')) . '</p><a class="btn btn--secondary" href="/courses' . ($c ? '/course?slug=' . e($c['slug']) : '') . '">' . e(t('cpd.back_course')) . '</a></section>';
        return;
    }
    $result = $_SESSION['quiz_result'][$c['slug']][$i] ?? null;
    unset($_SESSION['quiz_result'][$c['slug']][$i]);
    $hasNext = isset($c['modules'][$i + 1]); ?>
  <section class="panel lesson">
    <p class="eyebrow"><a href="/courses/course?slug=<?= e($c['slug']) ?>"><?= e($c['title']) ?></a> · <?= e(t('cpd.lesson', ['n' => $i + 1])) ?> · <?= e(t('cpd.minutes', ['n' => $m['minutes']])) ?></p>
    <h2 class="panel__title"><?= e($m['title']) ?></h2>
    <p class="lead"><?= e($m['summary']) ?></p>
    <h3><?= e(t('cpd.key_points')) ?></h3>
    <ul class="feature-list"><?php foreach ($m['key_points'] as $p): ?><li class="feature-list__item"><?= icon('check') ?><span><?= e($p) ?></span></li><?php endforeach; ?></ul>
    <div class="callout"><h3><?= icon('edit') ?> <?= e(t('cpd.activity')) ?></h3><p><?= e($m['activity']) ?></p></div>
    <div class="callout callout--soft"><h3><?= icon('message') ?> <?= e(t('cpd.reflection')) ?></h3><p><?= e($m['reflection']) ?></p></div>
  </section>
  <section class="panel" id="practicum" aria-labelledby="pr-h"><h2 class="panel__title" id="pr-h"><?= e(t('teach.pr_title')) ?></h2><p class="muted"><?= e(t('teach.pr_lead')) ?></p>
    <?php $pr = ws_practicum($user['id'], (string) $c['id'], $i); [$prErrors, $prOld] = form_state('practicum'); ?>
    <?php if ($pr): ?><p class="alert alert--success" role="status"><?= e(t('teach.pr_saved_on', ['date' => format_date(substr((string) $pr['updated_at'], 0, 10))])) ?></p><?php endif; ?>
    <form class="form" method="post" action="/handlers/practicum-submit" novalidate><?= csrf_field() ?><input type="hidden" name="slug" value="<?= e($c['slug']) ?>"><input type="hidden" name="m" value="<?= e($i) ?>">
      <?php view('partials/field', ['name' => 'response', 'label' => t('teach.pr_response'), 'type' => 'textarea', 'errors' => $prErrors, 'old' => $prOld ?: ['response' => $pr['response'] ?? ''], 'hint' => t('teach.pr_hint')]); ?>
      <p class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t($pr ? 'teach.pr_update' : 'teach.pr_submit')) ?></button></p></form>
  </section>
  <section class="panel" id="check">
    <h2 class="panel__title"><?= e(t('cpd.check')) ?></h2>
    <?php if ($result): ?>
      <div class="alert alert--<?= $result['passed'] ? 'success' : 'warning' ?>" role="status"><?= e(t($result['passed'] ? 'cpd.passed' : 'cpd.failed', ['correct' => $result['correct'], 'total' => $result['total']])) ?></div>
      <?php if (!empty($result['certificate'])): ?><p class="alert alert--success"><?= e(t('cpd.course_done')) ?> <a class="btn btn--primary btn--sm" href="/certificate?code=<?= e($result['certificate']) ?>"><?= e(t('cpd.view_certificate')) ?></a></p><?php endif; ?>
    <?php else: ?><p class="muted"><?= e(t('cpd.check_lead')) ?></p><?php endif; ?>
    <form class="form" method="post" action="/handlers/cpd-quiz-submit"><?= csrf_field() ?>
      <input type="hidden" name="slug" value="<?= e($c['slug']) ?>"><input type="hidden" name="m" value="<?= e($i) ?>">
      <?php foreach ($m['quiz'] as $qi => $q): $r = $result['results'][$qi] ?? null; ?>
        <fieldset class="quiz-q<?= $r ? ($r['correct'] ? ' is-correct' : ' is-wrong') : '' ?>">
          <legend><?= e(($qi + 1) . '. ' . $q['q']) ?></legend>
          <?php foreach ($q['options'] as $oi => $opt): ?>
            <label class="check"><input type="radio" name="a[<?= e($qi) ?>]" value="<?= e($oi) ?>"<?= $r && $r['given'] === $oi ? ' checked' : '' ?>><span><?= e($opt) ?></span></label>
          <?php endforeach; ?>
          <?php if ($r): ?><p class="quiz-q__why"><strong><?= e(t($r['correct'] ? 'cpd.correct' : 'cpd.incorrect')) ?>.</strong> <?= e(t('cpd.why')) ?>: <?= e($q['why']) ?></p><?php endif; ?>
        </fieldset>
      <?php endforeach; ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('cpd.submit')) ?></button>
        <?php if ($hasNext): ?><a class="btn btn--secondary" href="/courses/lesson?slug=<?= e($c['slug']) ?>&amp;m=<?= e($i + 1) ?>"><?= e(t('cpd.next')) ?></a><?php endif; ?>
        <a class="btn btn--ghost" href="/courses/course?slug=<?= e($c['slug']) ?>"><?= e(t('cpd.back_course')) ?></a></div>
    </form>
  </section>
<?php });
