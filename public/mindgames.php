<?php
/**
 * IQSkool — MindGames landing page (/mindgames): the games, what each builds, the IQSkool Olympiad as part of
 * MindGames, how it works, safety and questions.
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (mindgames)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'mindgames', 'title' => t('marketing.mindgames.meta.title'), 'description' => t('marketing.mindgames.meta.description')], function (): void {
    view('sections/module-landing', ['code' => 'mindgames', 'copyKey' => 'mindgames', 'extra' => function (): void { ?>
  <section class="section" id="skills" aria-labelledby="h-skills"><div class="container">
    <div class="section-head section-head--center"><h2 id="h-skills"><?= e(t('marketing.mindgames.skills_title')) ?></h2></div>
    <?php view('partials/feature-grid', ['items' => t_list('marketing.mindgames.skills')]); ?>
  </div></section>
  <section class="section section--alt" aria-labelledby="mg-olympiad"><div class="container">
    <h2 id="mg-olympiad"><span aria-hidden="true">🏆</span> <?= e(t('marketing.mindgames.olympiad_title')) ?></h2>
    <p class="lead"><?= e(t('marketing.mindgames.olympiad_text')) ?></p>
    <p class="hero__actions"><a class="btn btn--primary" href="/olympiad"><?= e(t('marketing.mindgames.olympiad_cta')) ?></a> <a class="btn btn--secondary" href="/leaderboard"><?= e(t('marketing.mindgames.olympiad_board')) ?></a></p>
  </div></section>
<?php }]);
});
