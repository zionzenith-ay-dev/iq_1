<?php
/**
 * IQSkool — MindGames Lab (/play/lab, PL-082): Elite and Genius. The Chess (7 professional + 5 extreme), word-board
 * and IQ Ninja curricula (content/mindgames/curriculum/*.json) level by level, each with a link to the game that
 * practises it. Below Elite the page explains the plan and links to upgrade.
 * Roles: learner · Step 2.2 · Copy: lang/en/play.php (lab_*), lang/en/curriculum.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

/** Where each curriculum is practised. */
const LAB_PRACTICE = ['chess' => '/play/chess/puzzles', 'scrabble' => '/play/wordduel', 'iq-ninja' => '/play/ninja'];

dashboard_page('/play/lab', function (array $user): void {
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $game = in_array($_GET['game'] ?? '', CUR_MG_GAMES, true) ? (string) $_GET['game'] : CUR_MG_GAMES[0]; ?>
  <section class="panel lab-hero"><p class="eyebrow"><a href="/play"><?= e(t('play.back_hub')) ?></a></p>
    <h2 class="panel__title"><?= icon('flask') ?> <?= e(t('play.lab_title')) ?></h2>
    <p class="muted"><?= e(t('play.lab_lead')) ?></p>
  </section>
<?php
    if (!learner_has_tier($profile['id'] ?? null, 'elite')) { ?>
  <section class="panel"><p class="alert alert--info"><?= e(t('play.lab_locked')) ?></p>
    <a class="btn btn--primary" href="<?= e(learner_upgrade_url($user, $profile, 'elite')) ?>"><?= e(t('learner.upgrade')) ?></a> <a class="btn btn--secondary" href="/curriculum?tab=mindgames"><?= e(t('play.lab_see_curriculum')) ?></a></section>
<?php
        return;
    }
    $mg = curriculum_mindgame($game); ?>
  <nav class="tabs-nav" aria-label="<?= e(t('play.lab_title')) ?>">
    <?php foreach (CUR_MG_GAMES as $g): ?><a href="/play/lab?game=<?= e($g) ?>"<?= $g === $game ? ' aria-current="page"' : '' ?>><?= e(t('curriculum.game_' . str_replace('-', '_', $g))) ?></a><?php endforeach; ?>
  </nav>
  <?php if ($mg === null): ?><section class="panel"><p><?= e(t('common.db_down')) ?></p></section><?php return; endif; ?>
  <?php foreach ($mg['tracks'] as $tr): ?>
  <section class="panel lab-track"><h2 class="panel__title"><?= e($tr['title']) ?></h2><p class="muted"><?= e($tr['summary']) ?></p>
    <ol class="lab-levels">
      <?php foreach ($tr['levels'] as $lv): ?>
      <li class="lab-level"><span class="lab-level__code"><?= e($lv['code']) ?></span>
        <div><strong><?= e($lv['title']) ?></strong> <small class="muted"><?= e($lv['band']) ?> · <?= e(t('curriculum.weeks', ['n' => $lv['weeks']])) ?></small>
          <p class="lab-level__topics"><?= e(implode(' · ', $lv['topics'])) ?></p>
          <p class="lab-level__out"><strong><?= e(t('curriculum.outcome')) ?>:</strong> <?= e($lv['outcome']) ?></p></div>
        <a class="btn btn--secondary btn--sm" href="<?= e(LAB_PRACTICE[$game]) ?>"><?= e(t('play.lab_practise')) ?></a></li>
      <?php endforeach; ?>
    </ol>
  </section>
  <?php endforeach; ?>
  <?php if ($game === 'scrabble'): ?><p class="muted"><?= e(t('curriculum.scrabble_tm')) ?></p><?php endif; ?>
<?php });
