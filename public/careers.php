<?php /** IQSkool — Careers (/careers). Open roles will come from the database once the jobs table exists. Roles: public · Step 0.6 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'careers', 'title' => t('marketing.careers.meta.title'), 'description' => t('marketing.careers.meta.description')], function (): void { ?>
<section class="section"><div class="container prose">
  <h1><?= e(t('marketing.careers.title')) ?></h1>
  <p class="lead"><?= e(t('marketing.careers.intro')) ?></p>
  <?php view('partials/empty-state', ['text' => t('marketing.careers.empty'), 'url' => '/contact?topic=support']); ?>
</div></section>
<?php });
