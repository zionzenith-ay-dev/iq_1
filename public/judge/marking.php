<?php
/**
 * IQSkool — marking (/judge/marking?contest=&paper=): one paper by code: auto-marked answers for reference, each
 * written answer with its rubric, other judges' marks and your mark (halves allowed) with a comment; integrity flags
 * with clear / warn / disqualify. Roles: judge · Step 3.1 · ol_paper(), ol_mark_save()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/judge/marking', function (array $user): void {
    $contestId = (string) ($_GET['contest'] ?? '');
    $paper = ol_paper($user, $contestId, (string) ($_GET['paper'] ?? ''));
    if ($paper === null) {
        echo '<section class="panel"><p class="alert alert--warning">' . e(t('olympiad.jd_err_paper')) . '</p><a class="btn btn--secondary" href="/judge">' . e(t('olympiad.jd_title')) . '</a></section>';
        return;
    }
    $open = !in_array($paper['contest']['status'], ['published', 'cancelled'], true);
    $base = '/judge/marking?contest=' . e($contestId) . '&amp;paper=' . e($paper['code']); ?>
  <section class="panel"><p class="eyebrow"><a href="/judge/papers?contest=<?= e($contestId) ?>"><?= e($paper['contest']['name']) ?></a></p>
    <h2 class="panel__title"><?= e(t('olympiad.jd_paper', ['code' => $paper['code']])) ?></h2><p class="muted"><?= e(t('olympiad.jd_anon')) ?></p></section>
  <?php foreach ($paper['flags'] as $f): ?>
  <section class="panel" aria-labelledby="fl-<?= e($f['id']) ?>"><h3 class="panel__title" id="fl-<?= e($f['id']) ?>"><?= e(t('olympiad.jd_flag_' . $f['signal'])) ?> <?= $f['outcome'] ? '<span class="chip">' . e(t('olympiad.jd_outcome_' . $f['outcome'])) . '</span>' : '' ?></h3>
    <?php $d = json_decode((string) $f['details'], true) ?: []; if (isset($d['seconds'])): ?><p class="muted"><?= e(t('olympiad.jd_flag_timing_detail', ['used' => (int) ceil($d['seconds'] / 60), 'allowed' => (int) ($d['allowed'] / 60), 'pct' => $d['pct'] ?? 0])) ?></p><?php endif; ?>
    <?php if ($f['outcome'] === null): ?><form class="chips" method="post" action="/handlers/judge-mark"><?= csrf_field() ?><input type="hidden" name="action" value="flag"><input type="hidden" name="flag" value="<?= e($f['id']) ?>"><input type="hidden" name="contest" value="<?= e($contestId) ?>"><input type="hidden" name="paper" value="<?= e($paper['code']) ?>">
      <?php foreach (['cleared', 'warning', 'disqualified'] as $o): ?><button class="btn btn--<?= $o === 'disqualified' ? 'ghost' : 'secondary' ?> btn--sm" type="submit" name="outcome" value="<?= e($o) ?>"<?= $o === 'disqualified' ? ' data-confirm="' . e(t('olympiad.jd_dq_confirm')) . '"' : '' ?>><?= e(t('olympiad.jd_do_' . $o)) ?></button><?php endforeach; ?></form><?php endif; ?></section>
  <?php endforeach; ?>
  <?php foreach ($paper['problems'] as $p): $g = $p['given']; ?>
  <section class="panel" aria-labelledby="pr-<?= e((string) $p['position']) ?>"><h3 class="panel__title" id="pr-<?= e((string) $p['position']) ?>"><?= e(t('olympiad.jd_problem', ['n' => $p['position'], 'points' => $p['points']])) ?></h3>
    <p><?= e($p['q']) ?></p>
    <?php if ($p['kind'] !== 'written'): ?>
      <p class="muted"><?= $g === null ? e(t('olympiad.jd_no_answer')) : e(t('olympiad.jd_auto', ['given' => $p['kind'] === 'mcq' && isset($p['options'][(int) $g['answer']]) ? $p['options'][(int) $g['answer']] : $g['answer'], 'result' => t((int) $g['correct'] ? 'olympiad.jd_right' : 'olympiad.jd_wrong')])) ?></p>
    <?php else: ?>
      <div class="callout"><h4><?= e(t('olympiad.jd_answer')) ?></h4><p><?= $g === null ? e(t('olympiad.jd_no_answer')) : nl2br(e((string) $g['answer'])) ?></p></div>
      <?php if ($p['rubric'] !== ''): ?><div class="callout callout--soft"><h4><?= e(t('olympiad.jd_rubric')) ?></h4><p><?= e($p['rubric']) ?></p></div><?php endif; ?>
      <?php $mine = null; foreach ($p['marks'] as $m) { if ($m['judge_id'] === $user['id']) { $mine = $m; } } ?>
      <?php if ($p['marks'] !== []): ?><ul class="list-plain"><?php foreach ($p['marks'] as $m): ?><li><small><?= e(t('olympiad.jd_mark_by', ['name' => $m['judge_id'] === $user['id'] ? t('olympiad.jd_you') : $m['display_name'], 'points' => rtrim(rtrim((string) $m['points'], '0'), '.')])) ?><?= $m['comment'] ? ' — ' . e($m['comment']) : '' ?></small></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if ($g !== null && $open): ?>
      <form class="form form--inline" method="post" action="/handlers/judge-mark"><?= csrf_field() ?><input type="hidden" name="action" value="mark"><input type="hidden" name="contest" value="<?= e($contestId) ?>"><input type="hidden" name="paper" value="<?= e($paper['code']) ?>"><input type="hidden" name="position" value="<?= e((string) $p['position']) ?>">
        <div class="field"><label for="pts-<?= e((string) $p['position']) ?>"><?= e(t('olympiad.jd_points', ['max' => $p['points']])) ?></label><input id="pts-<?= e((string) $p['position']) ?>" name="points" type="number" min="0" max="<?= e((string) $p['points']) ?>" step="0.5" value="<?= e((string) ($mine ? rtrim(rtrim((string) $mine['points'], '0'), '.') : '')) ?>" required></div>
        <div class="field"><label for="cm-<?= e((string) $p['position']) ?>"><?= e(t('olympiad.jd_comment')) ?></label><input id="cm-<?= e((string) $p['position']) ?>" name="comment" maxlength="500" value="<?= e((string) ($mine['comment'] ?? '')) ?>"></div>
        <div class="form-actions"><button class="btn btn--primary btn--sm" type="submit"><?= e(t('olympiad.jd_save_mark')) ?></button></div></form>
      <?php endif; ?>
    <?php endif; ?></section>
  <?php endforeach; ?>
<?php });
