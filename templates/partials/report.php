<?php
/**
 * IQSkool — a progress report (study, MindGames or Olympiad) with stat tiles, single-series SVG charts and table
 * views. Used on learner and parent dashboards and on the public read-only share page. Vars: $report, $public (bool)
 */
declare(strict_types=1);
$d = $report['data'];
$L = $report['learner'];
$type = $report['type'];
$tile = static function (string $label, mixed $value): void {
    echo '<div class="stat"><p class="stat__label">' . e($label) . '</p><p class="stat__value">' . e($value === null || $value === '' ? '—' : $value) . '</p></div>';
};
$hasData = match ($type) { 'mindgames' => $d['totals']['games'] > 0 || $d['ratings'] !== [], 'olympiad' => $d['results'] !== [], default => $d['totals']['minutes'] > 0 || $d['totals']['questions'] > 0 };
?>
<article class="report" aria-labelledby="report-h">
  <header class="report__head">
    <div>
      <p class="eyebrow"><?= e(t("report.types.$type")) ?></p>
      <h2 id="report-h" class="panel__title"><?= e(t('report.heading', ['type' => t("report.types.$type"), 'name' => $L['name']])) ?></h2>
      <p class="muted"><?= e(t('report.meta', ['band' => $L['band'], 'age' => $L['age'], 'period' => t('report.periods.' . $report['days'])])) ?> ·
        <?= e(t('report.generated', ['date' => format_date($report['generated_at'], 'j M Y')])) ?></p>
    </div>
    <?php if (empty($public)): ?><button class="btn btn--secondary btn--sm no-print" type="button" data-print><?= icon('file') ?> <?= e(t('report.print')) ?></button><?php endif; ?>
  </header>

  <?php if (!$hasData): ?>
    <p class="panel panel--empty"><?= e(t('report.empty', ['name' => $L['name']])) ?></p>
  <?php elseif ($type === 'study'): $tt = $d['totals']; ?>
    <section class="stats">
      <?php $tile(t('report.minutes'), $tt['minutes']); $tile(t('report.active_days'), $tt['active_days']);
            $tile(t('report.streak'), t('report.streak_days', ['n' => $tt['streak']])); $tile(t('report.accuracy'), $tt['accuracy'] !== null ? $tt['accuracy'] . '%' : null); ?>
    </section>
    <section class="stats stats--small">
      <?php $tile(t('report.questions'), $tt['questions']); $tile(t('report.lessons'), $tt['lessons']); $tile(t('report.mastered'), $tt['mastered']);
            $tile(t('report.projects'), $tt['projects']); $tile(t('report.mocks'), $tt['mocks']); ?>
    </section>
    <section class="report__block">
      <h3><?= e(t($report['days'] <= 31 ? 'report.minutes_chart' : 'report.minutes_chart_weekly')) ?></h3>
      <?= svg_bar_chart($d['series'], t($report['days'] <= 31 ? 'report.minutes_chart' : 'report.minutes_chart_weekly'), ' min') ?>
      <details class="report__table"><summary><?= e(t('report.table')) ?></summary>
        <table class="table"><thead><tr><th><?= e(t('report.day')) ?></th><th><?= e(t('report.minutes')) ?></th></tr></thead><tbody>
        <?php foreach ($d['series'] as [$day, $m]): ?><tr><td><?= e($day) ?></td><td><?= e($m) ?></td></tr><?php endforeach; ?></tbody></table></details>
    </section>
    <?php if ($d['subjects'] !== []): ?>
      <section class="report__block">
        <h3><?= e(t('report.by_subject')) ?></h3>
        <?= svg_hbar_chart(array_map(fn ($s) => [$s['subject'], $s['pct']], $d['subjects']), t('report.by_subject')) ?>
        <details class="report__table"><summary><?= e(t('report.table')) ?></summary>
          <table class="table"><thead><tr><th><?= e(t('report.subject')) ?></th><th><?= e(t('report.attempts')) ?></th><th><?= e(t('report.accuracy')) ?></th></tr></thead><tbody>
          <?php foreach ($d['subjects'] as $s): ?><tr><td><?= e($s['subject']) ?></td><td><?= e($s['attempts']) ?></td><td><?= e($s['pct']) ?>%</td></tr><?php endforeach; ?></tbody></table></details>
        <div class="report__notes">
          <p><?= icon('star') ?> <strong><?= e(t('report.strengths')) ?>:</strong> <?= e($d['strengths'] ? implode(', ', $d['strengths']) : t('report.none_yet')) ?></p>
          <p><?= icon('target') ?> <strong><?= e(t('report.focus')) ?>:</strong> <?= e($d['focus'] ? implode(', ', $d['focus']) : t('report.none_yet')) ?></p>
        </div>
      </section>
    <?php endif; ?>
    <?php if ($d['mocks'] !== []): ?>
      <section class="report__block"><h3><?= e(t('report.mocks')) ?></h3>
        <table class="table"><thead><tr><th><?= e(t('report.mock_exam')) ?></th><th><?= e(t('report.date')) ?></th><th><?= e(t('report.score')) ?></th></tr></thead><tbody>
        <?php foreach ($d['mocks'] as $m): ?><tr><td><?= e($m['exam']) ?></td><td><?= e(format_date($m['date'])) ?></td><td><?= e($m['score']) ?>%</td></tr><?php endforeach; ?></tbody></table></section>
    <?php endif; ?>
    <?php if ($d['techkids'] !== []): ?>
      <section class="report__block"><h3><?= e(t('report.techkids_done')) ?></h3>
        <ul class="feature-list"><?php foreach (array_slice($d['techkids'], 0, 8) as $k): ?><li class="feature-list__item"><?= icon('code') ?><span><?= e($k['title']) ?></span><span class="chip"><?= e(format_date($k['date'])) ?></span></li><?php endforeach; ?></ul></section>
    <?php endif; ?>

  <?php elseif ($type === 'mindgames'): $tt = $d['totals']; $names = mindgames_titles(); ?>
    <section class="stats">
      <?php $tile(t('report.games'), $tt['games']); $tile(t('report.win_rate'), $tt['win_rate'] !== null ? $tt['win_rate'] . '%' : null);
            $tile(t('report.puzzles'), $tt['puzzles']); $tile(t('report.best_rating'), $tt['best_rating']); ?>
    </section>
    <?php if ($d['trend'] !== []): ?>
      <section class="report__block"><h3><?= e(t('report.chess_trend')) ?></h3><?= svg_line_chart($d['trend'], t('report.chess_trend')) ?></section>
    <?php endif; ?>
    <section class="report__block"><h3><?= e(t('report.by_title')) ?></h3>
      <table class="table"><thead><tr><th><?= e(t('report.game')) ?></th><th><?= e(t('report.played')) ?></th><th><?= e(t('report.wins')) ?></th><th><?= e(t('report.draws')) ?></th><th><?= e(t('report.losses')) ?></th></tr></thead><tbody>
      <?php foreach ($d['titles'] as $code => $s): ?><tr><td><?= e($names[$code] ?? $code) ?></td><td><?= e($s['played']) ?></td><td><?= e($s['won']) ?></td><td><?= e($s['drawn']) ?></td><td><?= e($s['lost']) ?></td></tr><?php endforeach; ?></tbody></table></section>
    <?php if ($d['ratings'] !== []): ?>
      <section class="report__block"><h3><?= e(t('report.ratings')) ?></h3>
        <table class="table"><thead><tr><th><?= e(t('report.pool')) ?></th><th><?= e(t('report.rating')) ?></th><th><?= e(t('report.peak')) ?></th><th><?= e(t('report.played')) ?></th></tr></thead><tbody>
        <?php foreach ($d['ratings'] as $r): [$title, $pool] = array_pad(explode(':', $r['pool']), 2, ''); ?>
          <tr><td><?= e(($names[$title] ?? $title) . ($pool ? " ($pool)" : '')) ?></td><td><?= e(round((float) $r['rating'])) ?></td><td><?= e(round((float) $r['peak_rating'])) ?></td><td><?= e($r['games']) ?></td></tr>
        <?php endforeach; ?></tbody></table></section>
    <?php endif; ?>
    <?php if ($d['recent'] !== []): ?>
      <section class="report__block"><h3><?= e(t('report.recent')) ?></h3>
        <table class="table"><thead><tr><th><?= e(t('report.date')) ?></th><th><?= e(t('report.game')) ?></th><th><?= e(t('report.result')) ?></th></tr></thead><tbody>
        <?php foreach ($d['recent'] as $g): $res = (float) $g['score'] >= 1 ? 'win' : ((float) $g['score'] > 0 ? 'draw' : 'loss'); ?>
          <tr><td><?= e(format_date($g['started_at'])) ?></td><td><?= e($names[$g['title']] ?? $g['title']) ?> · <?= e((int) $g['opponent_ai'] >= 0 ? t('report.vs_ai', ['n' => $g['opponent_ai']]) : t('report.vs_player')) ?></td><td><span class="chip chip--<?= e($res) ?>"><?= e(t("report.r_$res")) ?></span></td></tr>
        <?php endforeach; ?></tbody></table></section>
    <?php endif; ?>

  <?php else: $tt = $d['totals']; $subjects = olympiad_subjects(); ?>
    <section class="stats">
      <?php $tile(t('report.contests'), $tt['contests']); $tile(t('report.best_award'), $tt['best_award'] ? t("report.awards.{$tt['best_award']}") : null);
            $tile(t('report.avg_percentile'), $tt['avg_percentile'] !== null ? t('report.percentile', ['n' => 100 - $tt['avg_percentile'] + 1]) : null);
            $tile(t('report.certificates'), $tt['certificates']); ?>
    </section>
    <?php if (count($d['trend']) >= 2): ?>
      <section class="report__block"><h3><?= e(t('report.score_trend')) ?></h3><?= svg_line_chart($d['trend'], t('report.score_trend')) ?></section>
    <?php endif; ?>
    <section class="report__block"><h3><?= e(t('report.contests')) ?></h3>
      <table class="table"><thead><tr><th><?= e(t('report.contest')) ?></th><th><?= e(t('report.date')) ?></th><th><?= e(t('report.score')) ?></th><th><?= e(t('report.rank')) ?></th><th><?= e(t('report.award')) ?></th><th><?= e(t('report.certificate')) ?></th></tr></thead><tbody>
      <?php foreach ($d['results'] as $r): ?>
        <tr><td><?= e($r['name']) ?><br><small class="muted"><?= e($subjects[$r['subject']] ?? $r['subject']) ?></small></td>
          <td><?= e(format_date($r['starts_at'])) ?></td><td><?= e(round((float) $r['score'], 1)) ?>/<?= e(round((float) $r['max_score'])) ?></td>
          <td><?= e($r['rank_position'] ? $r['rank_position'] . ' / ' . $r['participants'] : '—') ?><?= $r['percentile'] !== null ? '<br><small class="muted">' . e(t('report.percentile', ['n' => 100 - $r['percentile'] + 1])) . '</small>' : '' ?></td>
          <td><?= $r['award'] ? '<span class="chip chip--' . e($r['award']) . '">' . e(t("report.awards.{$r['award']}")) . '</span>' : '—' ?></td>
          <td><?= $r['certificate_code'] ? '<a href="/verify-certificate?code=' . e($r['certificate_code']) . '">' . e($r['certificate_code']) . '</a>' : '—' ?></td></tr>
      <?php endforeach; ?></tbody></table></section>
  <?php endif; ?>
</article>
