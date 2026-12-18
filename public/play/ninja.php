<?php
/**
 * IQSkool — IQ Ninja (/play/ninja, PL-076): the quick skill games in one place — Q-Maths Quest, Q-Code Quest, word tiles
 * and Word Grid. In the sidebar these games sit under IQ Ninja so the MindGames section stays short.
 * Roles: learner · Step 2.2 · Spec: docs/ARCHITECTURE.md §8.5
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/play/ninja', function (array $user): void {
    $profile = current_learner_profile();
    view('partials/mg-head', ['profile' => $profile, 'active' => 'ninja', 'title' => t('mindgames.ninja'), 'lead' => t('mindgames.ninja_page_lead')]);
    $needs = [];
    foreach (dashboards_config()['roles']['learner']['groups'] as $g) {
        foreach ($g['items'] as $i) {
            if (!empty($i['requires'])) {
                $needs[$i['path']] = (string) $i['requires'];
            }
        }
    } ?>
  <?php view('partials/mg-free-allowance', ['profile' => $profile, 'upgrade' => learner_upgrade_url($user, $profile, 'pro')]); ?>
  <section class="panel ninja-hub">
    <h2 class="visually-hidden"><?= e(t('mindgames.ninja')) ?></h2>
    <ul class="ninja-hub__grid">
      <?php foreach (mg_ninja_games($profile) as $g):
          $tier = $needs[$g['url']] ?? null;
          $locked = $tier !== null && !learner_has_tier($profile['id'] ?? null, $tier); ?>
        <li class="ninja-hub__card<?= $locked ? ' ninja-hub__card--locked' : '' ?>">
          <span class="ninja-hub__icon" aria-hidden="true"><?= icon($g['icon']) ?></span>
          <h3 class="ninja-hub__name"><?= e($g['name']) ?><?php if ($locked): ?> <span class="chip"><?= icon('lock') ?> <?= e(t('mindgames.ninja_needs', ['plan' => ucfirst($tier)])) ?></span><?php endif; ?></h3>
          <p class="ninja-hub__lead"><?= e($g['lead']) ?></p>
          <?php if ($g['meta'] !== ''): ?><p class="ninja-hub__meta"><?= e($g['meta']) ?></p><?php endif; ?>
          <a class="btn btn--sm <?= $locked ? 'btn--secondary' : 'btn--primary' ?>" href="<?= e($g['url']) ?>"><?= e(t('mindgames.play')) ?><span class="visually-hidden"> — <?= e($g['name']) ?></span></a>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php });
