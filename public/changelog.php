<?php /** IQSkool — What's new (/changelog). Roles: public · Step 0.6 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'changelog', 'title' => t('marketing.changelog.meta.title') . ' | IQSkool', 'description' => t('marketing.changelog.meta.description')], function (): void { ?>
<section class="section"><div class="container prose">
  <h1><?= e(t('marketing.changelog.title')) ?></h1>
  <?php foreach (t_list('marketing.changelog.entries') as $entry): ?><h2><?= e($entry['date']) ?></h2><?php view('partials/checklist', ['items' => $entry['items']]); ?><?php endforeach; ?>
</div></section>
<?php });
