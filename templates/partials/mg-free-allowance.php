<?php
/**
 * Free onboarding plan allowance (PL-079): how many of this week's 5 MindGames plays are left, and which of the 2 games
 * are used. Renders nothing for Pro and above. Vars: $profile (learner profile or null), $upgrade (checkout URL or null)
 */
declare(strict_types=1);
$fs = mg_free_status($profile ?? null);
if ($fs === null) {
    return;
} ?>
<aside class="mg-free" aria-label="<?= e(t('mindgames.free_title', ['left' => $fs['left'], 'max' => $fs['max']])) ?>">
  <p class="mg-free__meter" aria-hidden="true"><?php for ($i = 0; $i < $fs['max']; $i++): ?><span class="mg-free__dot<?= $i < $fs['plays'] ? ' is-used' : '' ?>"></span><?php endfor; ?></p>
  <div class="mg-free__body"><strong><?= e(t('mindgames.free_title', ['left' => $fs['left'], 'max' => $fs['max']])) ?></strong>
    <small class="muted"><?= e(t('mindgames.free_lead')) ?><?php if ($fs['games'] !== []): ?> <?= e(t('mindgames.free_games_used', ['list' => implode(', ', array_map(fn ($g) => t('mindgames.free_game_' . $g), $fs['games']))])) ?><?php endif; ?></small></div>
  <?php if (!empty($upgrade)): ?><a class="btn btn--primary btn--sm" href="<?= e($upgrade) ?>"><?= e(t('mindgames.free_upgrade')) ?></a><?php endif; ?>
</aside>
