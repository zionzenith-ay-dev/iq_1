<?php
/**
 * IQSkool — item bank (/exam-manager/item-bank?exam=): the reviewed questions behind an exam's mocks, by subject and
 * topic, with attempts and share correct from mock sittings (too hard or too easy are marked). New questions are
 * written and reviewed in the authoring studio. Roles: exam-manager · Step 2.1 · em_item_bank()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/exam-manager/item-bank', function (array $user): void {
    $exams = array_values(array_filter(em_exams(), fn ($e) => $e['subjects'] !== []));
    $code = (string) ($_GET['exam'] ?? ($exams[0]['code'] ?? ''));
    $exam = null;
    foreach ($exams as $e) {
        if ($e['code'] === $code) {
            $exam = $e;
        }
    } ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('examprep.em_bank')) ?></h2><p class="muted"><?= e(t('examprep.em_bank_lead')) ?></p>
    <?php if ($exams === []): ?><p class="muted"><?= e(t('examprep.em_bank_none')) ?></p><?php else: ?>
    <form class="form form--inline" method="get" action="/exam-manager/item-bank"><div class="field"><label for="ib-exam"><?= e(t('examprep.em_exam')) ?></label>
      <select id="ib-exam" name="exam"><?php foreach ($exams as $e): ?><option value="<?= e($e['code']) ?>"<?= $e['code'] === $code ? ' selected' : '' ?>><?= e($e['name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('teach.gb_show')) ?></button><a class="btn btn--ghost" href="/author"><?= e(t('examprep.em_author')) ?></a></div></form>
    <?php endif; ?></section>
  <?php if ($exam): foreach (em_item_bank($exam) as $s): ?>
  <section class="panel" aria-labelledby="ib-<?= e($s['subject']) ?>"><h2 class="panel__title" id="ib-<?= e($s['subject']) ?>"><?= e($s['title']) ?></h2>
    <?php foreach ($s['topics'] as $tp): ?>
      <details><summary><strong><?= e($tp['title']) ?></strong> · <?= e(t('teach.res_questions', ['n' => count($tp['items'])])) ?></summary>
        <ol><?php foreach ($tp['items'] as $it): $st = $it['stat']; ?>
          <li><?= e($it['q']) ?> <small class="muted"><?= $st === null ? e(t('examprep.em_no_attempts')) : e(t('examprep.em_facility', ['n' => $st['attempts'], 'pct' => (int) round(($st['facility'] ?? 0) * 100)])) ?></small>
            <?php if ($st && $st['flag']): ?><span class="chip chip--danger"><?= e(t('examprep.em_flag_' . $st['flag'])) ?></span><?php endif; ?></li>
        <?php endforeach; ?></ol></details>
    <?php endforeach; ?></section>
  <?php endforeach; endif; ?>
<?php });
