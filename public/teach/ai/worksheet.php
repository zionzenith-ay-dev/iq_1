<?php
/**
 * IQSkool — worksheet and quiz builder (/teach/ai/worksheet?level=&subject=&topics[]=&count=&shuffle=): pick topics and
 * a length; the paper is assembled from reviewed StudyMate practice questions with an answer page, ready to print. The
 * same choices give the same paper. Generated questions arrive with the self-hosted IQSkool AI platform (never a
 * third-party service). Roles: teacher · Step 2.4 · ws_worksheet_build()
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/teach/ai/worksheet', function (array $user): void {
    $subjects = [];
    $levels = array_column(curriculum_levels(), 'name', 'code');
    foreach (sm_live_subjects() as $lv => $list) {
        foreach ($list as $code => $title) {
            $subjects["$lv/$code"] = ($levels[$lv] ?? $lv) . ' — ' . $title;
        }
    }
    $pick = isset($_GET['level'], $_GET['subject']) ? $_GET['level'] . '/' . $_GET['subject'] : (string) ($_GET['ls'] ?? array_key_first($subjects));
    [$lv, $sj] = array_pad(explode('/', (string) $pick, 2), 2, '');
    $s = sm_subject($lv, $sj);
    $result = isset($_GET['build']) && $s !== null ? ws_worksheet_build($user, ['level' => $lv, 'subject' => $sj] + $_GET) : null;
    if ($result !== null && $result['ok']) {
        $sheet = $result['sheet']; ?>
  <section class="panel worksheet"><p class="eyebrow no-print"><a href="/teach/ai/worksheet?ls=<?= e(rawurlencode($pick)) ?>"><?= e(t('teach.aw_change')) ?></a></p>
    <p class="eyebrow"><?= e($sheet['subject']['title']) ?></p><h2 class="panel__title"><?= e($sheet['title']) ?></h2>
    <p><?= e(t('teach.ws_name')) ?></p>
    <ol><?php foreach ($sheet['questions'] as $q): ?><li><p><?= e($q['q']) ?></p><ol type="a"><?php foreach ($q['options'] as $o): ?><li><?= e($o) ?></li><?php endforeach; ?></ol></li><?php endforeach; ?></ol>
    <div class="page-break"><h3><?= e(t('teach.ws_answers')) ?></h3>
      <ol><?php foreach ($sheet['questions'] as $q): ?><li><?= e(chr(97 + (int) $q['answer']) . ') ' . $q['options'][$q['answer']]) ?> — <?= e($q['explain']) ?> <small class="muted">(<?= e($q['topic']) ?>)</small></li><?php endforeach; ?></ol></div>
    <p class="form-actions no-print"><button class="btn btn--primary" type="button" data-print><?= e(t('teach.lp_print')) ?></button></p>
    <p class="muted no-print"><small><?= e(t('teach.aw_used', ['n' => count($sheet['questions']), 'available' => $sheet['available']])) ?></small></p>
  </section>
<?php
        return;
    } ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('teach.aw_title')) ?></h2><p class="muted"><?= e(t('teach.aw_lead')) ?></p>
    <form class="form form--inline" method="get" action="/teach/ai/worksheet">
      <div class="field"><label for="aw-ls"><?= e(t('teach.aw_subject')) ?></label>
        <select id="aw-ls" name="ls"><?php foreach ($subjects as $k => $label): ?><option value="<?= e($k) ?>"<?= $k === $pick ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
      <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('teach.aw_choose')) ?></button></div></form>
  </section>
  <?php if ($s !== null): ?>
  <section class="panel" aria-labelledby="aw-build"><h2 class="panel__title" id="aw-build"><?= e($s['title']) ?></h2>
    <?php if ($result !== null): ?><p class="alert alert--warning" role="alert"><?= e($result['error']) ?></p><?php endif; ?>
    <form class="form" method="get" action="/teach/ai/worksheet"><input type="hidden" name="level" value="<?= e($lv) ?>"><input type="hidden" name="subject" value="<?= e($sj) ?>"><input type="hidden" name="build" value="1">
      <fieldset><legend><?= e(t('teach.aw_topics')) ?></legend>
        <?php foreach ($s['topics'] as $tp): if (!sm_topic_has_content($tp)) { continue; } ?>
          <label class="check"><input type="checkbox" name="topics[]" value="<?= e($tp['code']) ?>"<?= in_array($tp['code'], (array) ($_GET['topics'] ?? []), true) ? ' checked' : '' ?>><span><?= e($tp['title']) ?> <small class="muted"><?= e(t('teach.res_questions', ['n' => count($tp['practice'])])) ?></small></span></label>
        <?php endforeach; ?></fieldset>
      <div class="grid grid--3">
        <div class="field"><label for="aw-title"><?= e(t('teach.aw_paper_title')) ?></label><input id="aw-title" name="title" maxlength="120" value="<?= e((string) ($_GET['title'] ?? '')) ?>"></div>
        <div class="field"><label for="aw-count"><?= e(t('teach.aw_count')) ?></label><input id="aw-count" name="count" type="number" min="5" max="30" value="<?= e((string) ($_GET['count'] ?? 10)) ?>"></div>
        <label class="check"><input type="checkbox" name="shuffle" value="1"<?= !empty($_GET['shuffle']) ? ' checked' : '' ?>><span><?= e(t('teach.aw_shuffle')) ?></span></label>
      </div>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('teach.aw_build')) ?></button></p>
    </form>
    <p class="muted"><small><?= e(t('teach.lp_ai_note')) ?></small></p></section>
  <?php endif; ?>
<?php });
