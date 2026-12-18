<?php
/**
 * IQSkool — Curriculum (/curriculum, PL-081): every StudyMate subject for a chosen class, term by term and topic by
 * topic (the subject diary, sm_diary(), with the admin Curriculum manager's settings applied), and the MindGames level
 * paths: Chess (7 professional + 5 extreme levels), Scrabble® (licensed) and IQ Ninja. The Olympiad is a competition
 * under its own rules, not a curriculum. Plain links (?tab, class, subject, game), so it works without JavaScript.
 * PL-084: a sidebar (Class, Subject, Game types; collapsible groups) replaces the tabs and filter bars, and topics are
 * numbered through the year (MindGames level topics too).
 * Roles: public · Step 1.1 · Data: cur_subjects, cur_topic_settings, content/studymate, content/mindgames/curriculum
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$tab = ($_GET['tab'] ?? '') === 'mindgames' ? 'mindgames' : 'studymate';
$classes = curriculum_classes();
$classKey = isset($classes[$_GET['class'] ?? '']) ? (string) $_GET['class'] : array_key_first($classes);
$class = $classes[$classKey];
$subjects = $tab === 'studymate' ? site_safe(fn () => sm_subjects($class['level']), []) : [];
$codes = array_column($subjects, 'code');
$subjectCode = in_array($_GET['subject'] ?? '', $codes, true) ? (string) $_GET['subject'] : ($codes[0] ?? '');
$view = $subjectCode !== '' ? curriculum_subject_terms($class['level'], $subjectCode, $class['stage']) : null;
$game = in_array($_GET['game'] ?? '', CUR_MG_GAMES, true) ? (string) $_GET['game'] : CUR_MG_GAMES[0];
$mg = $tab === 'mindgames' ? curriculum_mindgame($game) : null;
$url = fn (array $q): string => '/curriculum?' . http_build_query($q);

public_page(['key' => 'curriculum', 'title' => t('curriculum.meta.title'), 'description' => t('curriculum.meta.description')],
    function () use ($tab, $classes, $classKey, $class, $subjects, $subjectCode, $view, $game, $mg, $url): void { $c = 'curriculum'; ?>
<section class="section cur"><div class="container container--wide">
  <header class="cur-head">
    <h1><?= e(t("$c.eyebrow")) ?></h1>
    <?php $q = $tab === 'mindgames' ? ['tab' => 'mindgames', 'game' => $game] : array_filter(['class' => $classKey, 'subject' => $subjectCode]); ?>
    <div class="cur-share"><?php view('partials/share', ['url' => url($url($q)), 'title' => t("$c.share_title")]); ?></div>
  </header>

  <div class="cur-layout">
  <aside class="cur-side" aria-label="<?= e(t("$c.side_label")) ?>">
    <details class="cur-bar cur-bar--class"<?= $tab === 'studymate' ? ' open' : '' ?>>
      <summary class="cur-pick__label"><?= icon('users') ?> <?= e(t("$c.class")) ?></summary>
      <ul class="cur-side__list">
        <?php foreach ($classes as $k => $cl): ?><li><a class="cur-pill" href="<?= e($url(['class' => $k])) ?>"<?= $tab === 'studymate' && $k === $classKey ? ' aria-current="true"' : '' ?>><?= e($cl['label']) ?></a></li><?php endforeach; ?>
      </ul>
    </details>
    <?php if ($subjects !== []): ?>
    <details class="cur-bar cur-bar--subject" open>
      <summary class="cur-pick__label"><?= icon('book') ?> <?= e(t("$c.subject")) ?> <small><?= e($class['label']) ?></small></summary>
      <ul class="cur-side__list">
        <?php foreach ($subjects as $s): ?><li><a class="cur-pill cur-pill--subject" href="<?= e($url(['class' => $classKey, 'subject' => $s['code']])) ?>"<?= $s['code'] === $subjectCode ? ' aria-current="true"' : '' ?>><?= e($s['name']) ?></a></li><?php endforeach; ?>
      </ul>
    </details>
    <?php endif; ?>
    <details class="cur-bar cur-bar--game"<?= $tab === 'mindgames' ? ' open' : '' ?>>
      <summary class="cur-pick__label"><?= icon('puzzle') ?> <?= e(t("$c.game_types")) ?></summary>
      <ul class="cur-side__list">
        <?php foreach (CUR_MG_GAMES as $g): ?><li><a class="cur-pill" href="<?= e($url(['tab' => 'mindgames', 'game' => $g])) ?>"<?= $tab === 'mindgames' && $g === $game ? ' aria-current="true"' : '' ?>><?= e(t("$c.game_" . str_replace('-', '_', $g))) ?></a></li><?php endforeach; ?>
      </ul>
    </details>
  </aside>

  <div class="cur-main">
  <?php if ($tab === 'studymate'): ?>
  <?php if ($view === null): view('partials/empty-state', ['text' => t($subjects === [] && !db_available() ? 'common.db_down' : "$c.no_subjects")]); else: $s = $view['subject']; ?>
  <article class="cur-subject">
    <header class="cur-subject__head">
      <div>
        <p class="cur-subject__class"><?= e($class['label']) ?></p>
        <h2><?= e($s['title']) ?></h2>
        <?php if (!empty($s['summary'])): ?><p class="muted"><?= e($s['summary']) ?></p><?php endif; ?>
      </div>
      <ul class="cur-facts">
        <li><?= icon('list') ?> <?= e(t("$c.topics_n", ['n' => $view['count']])) ?></li>
        <li><?= icon('calendar') ?> <?= e(t("$c.terms_n")) ?></li>
        <?php if (!empty($s['exams'])): ?><li><?= icon('target') ?> <?= e(t("$c.exams")) ?>: <?= e(implode(', ', (array) $s['exams'])) ?></li><?php endif; ?>
      </ul>
    </header>
    <div class="cur-terms">
      <?php $num = 0;   // PL-084: topics are numbered through the year ?>
      <?php foreach ($view['terms'] as $term => $topics): ?>
      <section class="cur-term cur-term--<?= (int) $term ?>" aria-labelledby="cur-t<?= (int) $term ?>">
        <h3 id="cur-t<?= (int) $term ?>"><?= e(t("$c.term", ['n' => $term])) ?> <small><?= e(t("$c.topics_n", ['n' => count($topics)])) ?></small></h3>
        <?php if ($topics === []): ?><p class="muted"><?= e(t("$c.no_topics")) ?></p><?php else: ?>
        <ol class="cur-topics" start="<?= $num + 1 ?>">
          <?php foreach ($topics as $tp): $num++; ?><li><span class="cur-num" aria-hidden="true"><?= $num ?></span><span class="cur-week"><?= e(t("$c.week", ['n' => $tp['week']])) ?></span><span><strong><?= e($tp['title']) ?></strong><?php if (!empty($tp['summary'])): ?><small><?= e($tp['summary']) ?></small><?php endif; ?></span></li><?php endforeach; ?>
        </ol>
        <p class="cur-term__end"><?= icon('check') ?> <?= e(t("$c.revision")) ?></p>
        <?php endif; ?>
      </section>
      <?php endforeach; ?>
    </div>
    <?php if ($class['stage'] === null): ?><p class="muted cur-note"><?= e(t("$c.scope_note")) ?></p><?php endif; ?>
  </article>
  <?php endif; ?>

  <?php else: ?>
  <p class="cur-mg-lead"><?= e(t("$c.mg_lead")) ?></p>
  <?php if ($mg === null): view('partials/empty-state', ['text' => t('common.db_down')]); else: ?>
  <article class="cur-subject cur-mg cur-mg--<?= e($game) ?>">
    <header class="cur-subject__head">
      <div>
        <h2><?= e(t("$c.game_" . str_replace('-', '_', $game))) ?></h2>
        <p class="muted"><?= e($mg['summary']) ?></p>
      </div>
      <ul class="cur-facts"><li><?= icon('layers') ?> <?= e(t("$c.levels_n", ['n' => array_sum(array_map(fn ($tr) => count($tr['levels']), $mg['tracks']))])) ?></li></ul>
    </header>
    <?php foreach ($mg['tracks'] as $tr): ?>
    <section class="cur-track cur-track--<?= e($tr['code']) ?>" aria-labelledby="cur-tr-<?= e($tr['code']) ?>">
      <h3 id="cur-tr-<?= e($tr['code']) ?>"><?= e($tr['title']) ?> <small><?= e(t("$c.levels_n", ['n' => count($tr['levels'])])) ?></small></h3>
      <p class="muted"><?= e($tr['summary']) ?></p>
      <ol class="cur-levels">
        <?php foreach ($tr['levels'] as $lv): ?>
        <li class="cur-level">
          <p class="cur-level__head"><span class="cur-level__code"><?= e($lv['code']) ?></span><span><strong><?= e($lv['title']) ?></strong><small><?= e($lv['band']) ?> · <?= e(t("$c.weeks", ['n' => $lv['weeks']])) ?></small></span></p>
          <ol class="cur-level__topics"><?php foreach ($lv['topics'] as $tp): ?><li><?= e($tp) ?></li><?php endforeach; ?></ol>
          <p class="cur-level__out"><strong><?= e(t("$c.outcome")) ?>:</strong> <?= e($lv['outcome']) ?></p>
        </li>
        <?php endforeach; ?>
      </ol>
    </section>
    <?php endforeach; ?>
    <p class="cur-assess"><?= icon('award') ?> <span><strong><?= e(t("$c.assessment")) ?>:</strong> <?= e($mg['assessment']) ?></span></p>
    <?php if ($game === 'scrabble'): ?><p class="muted cur-note"><?= e(t("$c.scrabble_tm")) ?></p><?php endif; ?>
  </article>
  <?php endif; ?>
  <p class="cur-olympiad"><?= icon('medal') ?> <span><?= e(t("$c.olympiad_note")) ?> <a href="/olympiad"><?= e(t("$c.olympiad_link")) ?></a></span></p>
  <?php endif; ?>
  </div>
  </div>

  <p class="cur-cta"><a class="btn btn--primary" href="/start"><?= e(t("$c.start")) ?></a> <a class="btn btn--secondary" href="/pricing-v2"><?= e(t("$c.see_prices")) ?></a></p>
</div></section>
<?php });
