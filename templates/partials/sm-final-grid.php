<?php
/**
 * IQSkool — the Final Round picker (PL-080): every subject of the learner's class category with its three terms and
 * where the learner stands on each (lessons read, attempts left, passed). Used on Practice and on /learn/studymate/final-round.
 * Vars: $profile (array), $level (string).
 */
declare(strict_types=1);

$rows = [];
foreach (sm_subjects($level) as $sub) {
    $s = sm_subject($level, $sub['code']);
    if ($s === null || array_filter($s['topics'], 'sm_topic_has_content') === []) {
        continue;
    }
    $rows[] = [$s, array_map(fn ($n) => sm_final_status($profile, $level, $s, $n), range(1, SM_DIARY_TERMS))];
} ?>
<section class="panel fr-pick" aria-labelledby="fr-pick-h">
  <p class="fr-tag"><?= icon('trophy') ?> <?= e(t('learner.final_tag')) ?></p>
  <h2 class="panel__title" id="fr-pick-h"><?= e(t('learner.final_title')) ?></h2>
  <p class="muted"><?= e(t('learner.final_lead', ['n' => SM_FINAL_ATTEMPTS])) ?></p>
  <?php if ($rows === []): ?><p class="muted"><?= e(t('learner.final_none_subjects')) ?></p><?php endif; ?>
  <ul class="fr-subjects">
    <?php foreach ($rows as [$s, $terms]): ?>
      <li class="fr-subject"><strong class="fr-subject__name"><?= e($s['title']) ?></strong>
        <span class="fr-terms">
          <?php foreach ($terms as $i => $st): $n = $i + 1;
            $state = $st['passed'] ? 'passed' : ($st['left'] <= 0 ? 'failed' : ($st['open'] ? 'open' : 'locked'));
            $label = match ($state) {
                'passed' => t('learner.final_state_passed', ['pct' => $st['best']]),
                'failed' => t('learner.final_state_failed', ['pct' => $st['best']]),
                'open' => t('learner.final_state_open', ['n' => $st['left']]),
                default => t('learner.final_state_locked', ['read' => $st['read'], 'total' => $st['total']]),
            }; ?>
            <a class="fr-term fr-term--<?= e($state) ?>" href="/learn/studymate/final-round?level=<?= e(rawurlencode($level)) ?>&amp;subject=<?= e(rawurlencode($s['subject'])) ?>&amp;term=<?= $n ?>">
              <span class="fr-term__n"><?= $state === 'passed' ? icon('check') : ($state === 'locked' ? icon('lock') : '') ?> <?= e(t('learner.final_term', ['n' => $n])) ?></span>
              <small><?= e($label) ?></small></a>
          <?php endforeach; ?>
        </span></li>
    <?php endforeach; ?>
  </ul>
</section>
